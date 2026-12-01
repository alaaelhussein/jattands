<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\HttpException;
use App\Models\Application;
use App\Models\Block;
use App\Models\SharedTable;
use App\Models\User;

/**
 * Candidater, retirer, accepter, refuser. L'hôte garde toujours le dernier mot.
 */
final class ApplicationService
{
    public const MAX_PENDING = 3;

    /** Raisons pour lesquelles $user ne peut pas candidater (vide = possible). Sert aussi à l'interface. */
    public static function eligibilityError(array $table, array $user): ?string
    {
        $userId = (int) $user['id'];
        if ($user['identity_status'] !== 'verified' || $user['email_verified_at'] === null) {
            return 'Fais vérifier ton identité pour demander une place.';
        }
        if ((int) $table['host_id'] === $userId) {
            return 'C\'est ta table.';
        }
        if ($table['status'] !== 'open' || new \DateTimeImmutable($table['starts_at']) <= now()) {
            return $table['status'] === 'full' ? 'Table complète' : 'Cette table n\'accepte plus de candidatures.';
        }
        // Filtres de l'hôte : âge et langue uniquement.
        $age = age_from($user['birth_date']);
        if ($table['min_age'] !== null && $age < (int) $table['min_age']) {
            return 'Cette table est ouverte aux ' . (int) $table['min_age'] . ' ans et plus.';
        }
        if ($table['max_age'] !== null && $age > (int) $table['max_age']) {
            return 'Cette table est ouverte jusqu\'à ' . (int) $table['max_age'] . ' ans.';
        }
        if ($table['required_language'] !== null && !User::speaks($userId, $table['required_language'])) {
            return 'L\'hôte demande de parler une langue que tu n\'as pas indiquée dans ton profil.';
        }
        return null;
    }

    public static function apply(array $table, array $user, string $message): int
    {
        $userId = (int) $user['id'];
        if (Block::between($userId, (int) $table['host_id'])) {
            throw new HttpException(404, 'Table introuvable.');
        }
        $error = self::eligibilityError($table, $user);
        if ($error !== null) {
            throw new HttpException(403, $error);
        }

        $message = trim($message);
        if ($message === '' || mb_strlen($message) > 500) {
            throw new HttpException(422, 'Ton message doit faire entre 1 et 500 caractères.', ['message' => 'Écris un court message à l\'hôte (500 caractères au plus).']);
        }
        if (Config::get('moderation.mask_contacts_in_first_message')) {
            $message = self::maskContacts($message);
        }

        if (Application::forUserAndTable((int) $table['id'], $userId) !== null) {
            throw new HttpException(409, 'Tu as déjà candidaté à cette table.');
        }
        if (Application::pendingCountForUser($userId) >= self::MAX_PENDING) {
            throw new HttpException(409, 'Tu as déjà ' . self::MAX_PENDING . ' candidatures en attente. Attends une réponse ou retire-en une.');
        }
        if (Application::hasOverlap($userId, $table['starts_at'], (int) $table['id'])) {
            throw new HttpException(409, 'Tu as déjà une table prévue à ce moment-là.');
        }

        $id = Application::create(['table_id' => (int) $table['id'], 'applicant_id' => $userId, 'message' => $message]);
        NotificationService::notify((int) $table['host_id'], 'application_new', TableService::payload($table));
        return $id;
    }

    /** Retrait : gratuit jusqu'à 24 h avant (ou après une modification de la table), sinon annulation tardive. */
    public static function withdraw(array $table, array $user): void
    {
        $app = Application::forUserAndTable((int) $table['id'], (int) $user['id']);
        if ($app === null || !in_array($app['status'], ['pending', 'accepted'], true)) {
            throw new HttpException(404, 'Aucune candidature active pour cette table.');
        }
        if (new \DateTimeImmutable($table['starts_at']) <= now()) {
            throw new HttpException(409, 'La table a déjà commencé.');
        }

        $wasAccepted = $app['status'] === 'accepted';
        Database::transaction(static function () use ($app, $table): void {
            Application::update((int) $app['id'], ['status' => 'withdrawn', 'decided_at' => db_now()]);
            Database::run('DELETE FROM attendance WHERE table_id = ? AND user_id = ?', [(int) $table['id'], (int) $app['applicant_id']]);
            TableService::refreshStatus((int) $table['id']);
        });

        if ($wasAccepted) {
            $late = new \DateTimeImmutable($table['starts_at']) < now()->modify('+' . TableService::LATE_CANCEL_HOURS . ' hours');
            if ($late && !(int) $app['penalty_free']) {
                ReliabilityService::lateCancel((int) $user['id']);
            }
            NotificationService::notify((int) $table['host_id'], 'application_withdrawn', TableService::payload($table));
        }
    }

    public static function accept(array $app, array $host): array
    {
        $result = Database::transaction(static function () use ($app, $host): array {
            $table = SharedTable::lock((int) $app['table_id']);
            if ($table === null) {
                throw new HttpException(404, 'Table introuvable.');
            }
            TableService::assertHost($table, $host);

            $app = Application::find((int) $app['id']);
            if ($app['status'] !== 'pending') {
                throw new HttpException(409, 'Cette candidature a déjà reçu une réponse.');
            }
            if ($table['status'] !== 'open' || new \DateTimeImmutable($table['starts_at']) <= now()) {
                throw new HttpException(409, $table['status'] === 'full' ? 'Ta table est déjà complète.' : 'Cette table n\'accepte plus de convives.');
            }
            if (SharedTable::acceptedCount((int) $table['id']) >= (int) $table['open_seats']) {
                throw new HttpException(409, 'Ta table est déjà complète.');
            }
            if (Application::hasOverlap((int) $app['applicant_id'], $table['starts_at'], (int) $table['id'], true)) {
                throw new HttpException(409, 'Cette personne a entre-temps rejoint une autre table au même moment.');
            }

            Application::update((int) $app['id'], ['status' => 'accepted', 'decided_at' => db_now()]);
            Database::run('INSERT IGNORE INTO attendance (table_id, user_id) VALUES (?, ?)', [(int) $table['id'], (int) $app['applicant_id']]);

            $status = TableService::refreshStatus((int) $table['id']);
            $autoRefused = [];
            if ($status === 'full') {
                // Table complète : les autres candidatures en attente sont déclinées avec un message neutre.
                foreach (Application::pendingForTable((int) $table['id']) as $other) {
                    Application::update((int) $other['id'], ['status' => 'refused', 'decided_at' => db_now()]);
                    $autoRefused[] = (int) $other['applicant_id'];
                }
            }
            return ['table_id' => (int) $table['id'], 'applicant_id' => (int) $app['applicant_id'], 'status' => $status, 'auto_refused' => $autoRefused];
        });

        $payload = TableService::payload(SharedTable::find($result['table_id']));
        NotificationService::notify($result['applicant_id'], 'application_accepted', $payload);
        NotificationService::notifyMany($result['auto_refused'], 'application_refused', $payload);

        return ['table_status' => $result['status'], 'seats_left' => self::seatsLeft($result['table_id'])];
    }

    /** Refus sans justification ; le candidat reçoit un message neutre. */
    public static function refuse(array $app, array $host): void
    {
        $table = SharedTable::find((int) $app['table_id']);
        if ($table === null) {
            throw new HttpException(404, 'Table introuvable.');
        }
        TableService::assertHost($table, $host);
        if ($app['status'] !== 'pending') {
            throw new HttpException(409, 'Cette candidature a déjà reçu une réponse.');
        }
        Application::update((int) $app['id'], ['status' => 'refused', 'decided_at' => db_now()]);
        NotificationService::notify((int) $app['applicant_id'], 'application_refused', TableService::payload($table));
    }

    public static function seatsLeft(int $tableId): int
    {
        $table = SharedTable::find($tableId);
        return max(0, (int) $table['open_seats'] - (int) $table['accepted_count']);
    }

    /** Masque liens, e-mails et numéros de téléphone (activable si abus constaté). */
    public static function maskContacts(string $text): string
    {
        $patterns = [
            '~\b(?:https?://|www\.)\S+~i',
            '~[\w.+-]+@[\w-]+\.[\w.-]+~',
            '~(?:\+|00)?\d[\d .\-]{7,}\d~',
        ];
        return (string) preg_replace($patterns, '[masqué]', $text);
    }
}
