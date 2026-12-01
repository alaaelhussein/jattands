<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Validator;
use App\Models\Application;
use App\Models\Block;
use App\Models\Language;
use App\Models\Restaurant;
use App\Models\SharedTable;

/**
 * Règles de création, modification, annulation et statut des tables (docs/CAHIER-DES-CHARGES.md, section 8).
 */
final class TableService
{
    /** Intentions ouvertes. 'meet' et 'dating' existent dans l'ENUM mais restent refusées. */
    public const ENABLED_INTENTIONS = ['eat', 'language_exchange'];

    public const MIN_HOURS_BEFORE = 2;
    public const MAX_DAYS_AHEAD = 60;
    public const EDIT_LOCK_HOURS = 3;
    public const LATE_CANCEL_HOURS = 24;
    public const MAX_ACTIVE_TABLES = 3;

    public static function payload(array $table): array
    {
        return [
            'table_id' => (int) $table['id'],
            'restaurant' => $table['restaurant_name'] ?? (Restaurant::find((int) $table['restaurant_id'])['name'] ?? ''),
            'starts_at' => $table['starts_at'],
        ];
    }

    public static function create(array $host, array $input): int
    {
        self::assertCanHost($host);
        if (SharedTable::activeCountForHost((int) $host['id']) >= self::MAX_ACTIVE_TABLES) {
            throw new HttpException(409, 'Tu as déjà ' . self::MAX_ACTIVE_TABLES . ' tables ouvertes. Attends qu\'une soit passée pour en publier une autre.');
        }

        $data = self::validate($input, true);

        if (Application::hasOverlap((int) $host['id'], $data['starts_at'], 0, true)) {
            throw new HttpException(409, 'Tu as déjà une table prévue à ce moment-là.');
        }

        return Database::transaction(static function () use ($host, $data): int {
            $languages = $data['languages'];
            unset($data['languages']);
            $id = SharedTable::create($data + ['host_id' => (int) $host['id'], 'status' => 'open']);
            SharedTable::setLanguages($id, $languages);
            Database::run('INSERT INTO attendance (table_id, user_id) VALUES (?, ?)', [$id, (int) $host['id']]);
            return $id;
        });
    }

    /** Modification du restaurant, de la date, de l'heure ou du petit mot : jusqu'à 3 h avant. */
    public static function update(array $table, array $host, array $input): void
    {
        self::assertHost($table, $host);
        if (!in_array($table['status'], ['open', 'full'], true)) {
            throw new HttpException(409, 'Cette table ne peut plus être modifiée.');
        }
        if (new \DateTimeImmutable($table['starts_at']) <= now()->modify('+' . self::EDIT_LOCK_HOURS . ' hours')) {
            throw new HttpException(409, 'Moins de 3 h avant la table : tu peux seulement l\'annuler.');
        }

        $v = new Validator();
        $restaurantId = (int) ($input['restaurant_id'] ?? $table['restaurant_id']);
        $restaurant = Restaurant::find($restaurantId);
        $v->check($restaurant !== null && $restaurant['status'] === 'approved', 'restaurant_id', 'Choisis un restaurant de la liste.');
        $startsAt = self::parseStart($input, $v) ?? $table['starts_at'];
        $description = trim((string) ($input['description'] ?? $table['description']));
        $v->maxLength('description', $description, 500);
        $v->throwIfFails();

        $changed = $restaurantId !== (int) $table['restaurant_id'] || $startsAt !== $table['starts_at'];

        Database::transaction(static function () use ($table, $restaurantId, $startsAt, $description, $changed): void {
            SharedTable::update((int) $table['id'], [
                'restaurant_id' => $restaurantId,
                'starts_at' => $startsAt,
                'description' => $description,
            ]);
            if ($changed) {
                // Les acceptés peuvent se retirer sans pénalité ; les rappels déjà envoyés repartent de zéro.
                Database::run(
                    "UPDATE applications SET penalty_free = 1 WHERE table_id = ? AND status = 'accepted'",
                    [(int) $table['id']]
                );
                Database::run('DELETE FROM reminders_sent WHERE table_id = ?', [(int) $table['id']]);
            }
        });

        if ($changed) {
            $fresh = SharedTable::find((int) $table['id']);
            NotificationService::notifyMany(SharedTable::acceptedIds((int) $table['id']), 'table_updated', self::payload($fresh));
        }
    }

    /**
     * Annulation : tous les acceptés sont prévenus immédiatement.
     * Par l'hôte à moins de 24 h (avec au moins un accepté) : comptée en annulation tardive.
     */
    public static function cancel(array $table, array $actor, bool $byAdmin = false): void
    {
        if (!$byAdmin) {
            self::assertHost($table, $actor);
        }
        if (!in_array($table['status'], ['open', 'full'], true)) {
            throw new HttpException(409, 'Cette table ne peut plus être annulée.');
        }
        if (!$byAdmin && new \DateTimeImmutable($table['starts_at']) <= now()) {
            throw new HttpException(409, 'La table a déjà commencé.');
        }

        $tableId = (int) $table['id'];
        $acceptedIds = SharedTable::acceptedIds($tableId);
        $pending = array_map(static fn (array $a): int => (int) $a['applicant_id'], Application::pendingForTable($tableId));

        Database::transaction(static function () use ($tableId): void {
            SharedTable::update($tableId, ['status' => 'cancelled', 'cancelled_at' => db_now()]);
            Database::run(
                "UPDATE applications SET status = 'refused', decided_at = NOW() WHERE table_id = ? AND status = 'pending'",
                [$tableId]
            );
        });

        $late = new \DateTimeImmutable($table['starts_at']) < now()->modify('+' . self::LATE_CANCEL_HOURS . ' hours');
        if (!$byAdmin && $late && $acceptedIds !== []) {
            ReliabilityService::lateCancel((int) $table['host_id']);
        }

        NotificationService::notifyMany(array_merge($acceptedIds, $pending), 'table_cancelled', self::payload($table));
    }

    /** Suspension, bannissement ou suppression : les tables ouvertes de l'hôte sont annulées avec prévenance. */
    public static function cancelAllForHost(int $hostId): void
    {
        $tables = Database::all(
            "SELECT t.*, r.name AS restaurant_name FROM shared_tables t JOIN restaurants r ON r.id = t.restaurant_id
             WHERE t.host_id = ? AND t.status IN ('open', 'full') AND t.starts_at > NOW()",
            [$hostId]
        );
        foreach ($tables as $table) {
            self::cancel($table, ['id' => $hostId], true);
        }
    }

    /** open <-> full selon le nombre d'acceptés. */
    public static function refreshStatus(int $tableId): string
    {
        $table = SharedTable::lock($tableId);
        if ($table === null || !in_array($table['status'], ['open', 'full'], true)) {
            return $table['status'] ?? '';
        }
        $status = SharedTable::acceptedCount($tableId) >= (int) $table['open_seats'] ? 'full' : 'open';
        if ($status !== $table['status']) {
            SharedTable::update($tableId, ['status' => $status]);
        }
        return $status;
    }

    /** Une table est visible si aucun blocage n'existe entre le membre et l'hôte. */
    public static function assertVisible(array $table, array $viewer): void
    {
        if ((int) $table['host_id'] !== (int) $viewer['id'] && Block::between((int) $viewer['id'], (int) $table['host_id'])) {
            throw new HttpException(404, 'Table introuvable.');
        }
    }

    public static function assertHost(array $table, array $user): void
    {
        if ((int) $table['host_id'] !== (int) $user['id']) {
            throw new HttpException(403, 'Seul l\'hôte peut gérer cette table.');
        }
    }

    private static function assertCanHost(array $host): void
    {
        if ($host['status'] !== 'active' || $host['identity_status'] !== 'verified' || $host['email_verified_at'] === null) {
            throw new HttpException(403, 'Publier une table est réservé aux membres vérifiés.');
        }
    }

    private static function parseStart(array $input, Validator $v): ?string
    {
        $date = trim((string) ($input['date'] ?? ''));
        $time = trim((string) ($input['time'] ?? ''));
        if ($date === '' && $time === '') {
            return null;
        }
        $start = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', "$date $time");
        if ($start === false) {
            $v->add('date', 'Indique une date et une heure valides.');
            return null;
        }
        if ($start < now()->modify('+' . self::MIN_HOURS_BEFORE . ' hours')) {
            $v->add('date', 'La table doit commencer au moins 2 h après sa publication.');
        } elseif ($start > now()->modify('+' . self::MAX_DAYS_AHEAD . ' days')) {
            $v->add('date', 'Tu peux publier une table jusqu\'à 60 jours à l\'avance.');
        }
        return $start->format('Y-m-d H:i:s');
    }

    private static function validate(array $input, bool $creating): array
    {
        $v = new Validator();

        $restaurant = Restaurant::find((int) ($input['restaurant_id'] ?? 0));
        $v->check($restaurant !== null && $restaurant['status'] === 'approved', 'restaurant_id', 'Choisis un restaurant de la liste.');

        $startsAt = self::parseStart($input, $v);
        if ($startsAt === null && !$v->has('date')) {
            $v->add('date', 'Indique une date et une heure.');
        }

        $total = (int) ($input['total_seats'] ?? 0);
        $open = (int) ($input['open_seats'] ?? 0);
        $v->check($total >= 2 && $total <= 8, 'total_seats', 'Une table compte de 2 à 8 personnes, toi compris.');
        $v->check($open >= 1 && $open <= 5, 'open_seats', 'Ouvre de 1 à 5 places.');
        if (!$v->has('total_seats') && !$v->has('open_seats')) {
            $v->check($open <= $total - 1, 'open_seats', 'Les places ouvertes ne peuvent pas dépasser la taille de la table, toi compris.');
        }

        $intention = (string) ($input['intention'] ?? '');
        if (in_array($intention, ['meet', 'dating'], true)) {
            $v->add('intention', 'Cette intention n\'est pas encore ouverte.');
        } else {
            $v->check(in_array($intention, self::ENABLED_INTENTIONS, true), 'intention', 'Choisis une intention.');
        }

        $languages = Language::filterValid(is_array($input['languages'] ?? null) ? $input['languages'] : []);
        if ($intention === 'language_exchange') {
            $v->check($languages !== [], 'languages', 'Choisis au moins une langue à échanger.');
        } else {
            $languages = [];
        }

        // Seuls filtres autorisés : tranche d'âge et langue.
        $minAge = ($input['min_age'] ?? '') === '' ? null : (int) $input['min_age'];
        $maxAge = ($input['max_age'] ?? '') === '' ? null : (int) $input['max_age'];
        $v->check($minAge === null || ($minAge >= 18 && $minAge <= 99), 'min_age', 'Âge minimum entre 18 et 99 ans.');
        $v->check($maxAge === null || ($maxAge >= 18 && $maxAge <= 99), 'max_age', 'Âge maximum entre 18 et 99 ans.');
        if ($minAge !== null && $maxAge !== null) {
            $v->check($minAge <= $maxAge, 'max_age', 'L\'âge maximum doit être supérieur à l\'âge minimum.');
        }

        $requiredLanguage = trim((string) ($input['required_language'] ?? ''));
        if ($requiredLanguage !== '' && !Language::exists($requiredLanguage)) {
            $v->add('required_language', 'Langue inconnue.');
        }

        $description = trim((string) ($input['description'] ?? ''));
        $v->maxLength('description', $description, 500);

        if ($creating) {
            $v->check(filter_var($input['reservation_confirmed'] ?? false, FILTER_VALIDATE_BOOLEAN), 'reservation_confirmed', 'Réserve d\'abord ta table au restaurant, puis coche cette case.');
        }

        $v->throwIfFails();

        return [
            'restaurant_id' => (int) $restaurant['id'],
            'starts_at' => $startsAt,
            'total_seats' => $total,
            'open_seats' => $open,
            'intention' => $intention,
            'min_age' => $minAge,
            'max_age' => $maxAge,
            'required_language' => $requiredLanguage !== '' ? $requiredLanguage : null,
            'description' => $description,
            'reservation_confirmed' => 1,
            'languages' => $languages,
        ];
    }
}
