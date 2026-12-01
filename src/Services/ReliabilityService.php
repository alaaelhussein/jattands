<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Models\Report;
use App\Models\SharedTable;
use App\Models\User;

/**
 * Fiabilité (annulations tardives, absences), présence après la table, points et badges d'hôte.
 */
final class ReliabilityService
{
    public const POINTS_PER_TABLE = 10;
    public const WARN_LATE_CANCELS = 3;
    public const WARN_NO_SHOWS = 2;

    /** Paliers de badge : nombre de tables tenues => libellé. */
    public const BADGES = [1 => 'Première table', 5 => 'Hôte confirmé', 15 => 'Hôte fidèle'];

    public static function badge(int $hostedCount): ?string
    {
        $label = null;
        foreach (self::BADGES as $threshold => $name) {
            if ($hostedCount >= $threshold) {
                $label = $name;
            }
        }
        return $label;
    }

    public static function nextBadge(int $hostedCount): ?array
    {
        foreach (self::BADGES as $threshold => $name) {
            if ($hostedCount < $threshold) {
                return ['threshold' => $threshold, 'name' => $name, 'left' => $threshold - $hostedCount];
            }
        }
        return null;
    }

    public static function lateCancel(int $userId): void
    {
        User::increment($userId, 'late_cancel_count');
        self::checkThresholds($userId);
    }

    public static function noShow(int $userId): void
    {
        User::increment($userId, 'no_show_count');
        self::checkThresholds($userId);
    }

    /** 3 annulations tardives ou 2 absences : avertissement. Au-delà : signalement à examiner par l'admin. */
    private static function checkThresholds(int $userId): void
    {
        $user = User::find($userId);
        if ($user === null) {
            return;
        }
        $late = (int) $user['late_cancel_count'];
        $noShow = (int) $user['no_show_count'];

        if ($late > self::WARN_LATE_CANCELS || $noShow > self::WARN_NO_SHOWS) {
            $alreadyOpen = Database::value(
                "SELECT 1 FROM reports WHERE reported_user_id = ? AND reporter_id IS NULL AND status IN ('open', 'reviewing')",
                [$userId]
            );
            if (!$alreadyOpen) {
                Report::create([
                    'reporter_id' => null,
                    'reported_user_id' => $userId,
                    'reason' => 'other',
                    'details' => "Seuil de fiabilité dépassé : $late annulation(s) tardive(s), $noShow absence(s). Suspension à examiner.",
                ]);
            }
        } elseif (($late >= self::WARN_LATE_CANCELS || $noShow >= self::WARN_NO_SHOWS) && $user['warned_at'] === null) {
            User::update($userId, ['warned_at' => db_now()]);
            NotificationService::notify($userId, 'warning');
        }
    }

    /**
     * Confirmation après le repas.
     * Hôte : confirme la tenue et la présence de chaque invité. Invité : confirme sa propre présence.
     */
    public static function confirmAttendance(array $table, array $user, array $input): array
    {
        $tableId = (int) $table['id'];
        $userId = (int) $user['id'];
        $start = new \DateTimeImmutable($table['starts_at']);

        if ($start > now()) {
            throw new HttpException(409, 'La présence se confirme après le repas.');
        }
        if ($start < now()->modify('-14 days')) {
            throw new HttpException(409, 'Le délai de confirmation (14 jours) est dépassé.');
        }
        if (in_array($table['status'], ['cancelled'], true)) {
            throw new HttpException(409, 'Cette table a été annulée.');
        }

        $isHost = (int) $table['host_id'] === $userId;
        $acceptedIds = SharedTable::acceptedIds($tableId);
        if (!$isHost && !in_array($userId, $acceptedIds, true)) {
            throw new HttpException(403, 'Tu ne faisais pas partie de cette table.');
        }

        Database::transaction(static function () use ($isHost, $tableId, $userId, $input, $acceptedIds): void {
            if ($isHost) {
                self::upsertAttendance($tableId, $userId, 'host_confirmed', 'present');
                self::upsertAttendance($tableId, $userId, 'self_confirmed', 'present');
                $guests = is_array($input['guests'] ?? null) ? $input['guests'] : [];
                foreach ($guests as $guestId => $value) {
                    if (in_array((int) $guestId, $acceptedIds, true) && in_array($value, ['present', 'absent'], true)) {
                        self::upsertAttendance($tableId, (int) $guestId, 'host_confirmed', $value);
                    }
                }
            } else {
                $value = ($input['present'] ?? '') === 'absent' ? 'absent' : 'present';
                self::upsertAttendance($tableId, $userId, 'self_confirmed', $value);
            }
        });

        $completed = self::tryComplete($tableId);
        return ['completed' => $completed];
    }

    private static function upsertAttendance(int $tableId, int $userId, string $column, string $value): void
    {
        if (!in_array($column, ['host_confirmed', 'self_confirmed'], true)) {
            throw new \InvalidArgumentException($column);
        }
        Database::run(
            "INSERT INTO attendance (table_id, user_id, $column) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE $column = VALUES($column)",
            [$tableId, $userId, $value]
        );
    }

    /**
     * Une table est tenue quand l'hôte la confirme ET qu'au moins un invité confirme sa présence (anti-triche).
     * Points, compteurs et absences ne sont appliqués qu'une seule fois.
     */
    public static function tryComplete(int $tableId): bool
    {
        return Database::transaction(static function () use ($tableId): bool {
            $table = SharedTable::lock($tableId);
            if ($table === null || in_array($table['status'], ['completed', 'cancelled'], true)) {
                return false;
            }
            $hostId = (int) $table['host_id'];
            $hostConfirmed = Database::value(
                "SELECT 1 FROM attendance WHERE table_id = ? AND user_id = ? AND host_confirmed = 'present'",
                [$tableId, $hostId]
            );
            $guestConfirmed = Database::value(
                "SELECT 1 FROM attendance at JOIN applications a ON a.table_id = at.table_id AND a.applicant_id = at.user_id
                 WHERE at.table_id = ? AND a.status = 'accepted' AND at.self_confirmed = 'present'",
                [$tableId]
            );
            if (!$hostConfirmed || !$guestConfirmed) {
                return false;
            }

            SharedTable::update($tableId, ['status' => 'completed', 'completed_at' => db_now()]);
            User::increment($hostId, 'host_points', self::POINTS_PER_TABLE);
            User::increment($hostId, 'hosted_count');

            $rows = Database::all(
                "SELECT at.user_id, at.host_confirmed, at.self_confirmed FROM attendance at
                 JOIN applications a ON a.table_id = at.table_id AND a.applicant_id = at.user_id AND a.status = 'accepted'
                 WHERE at.table_id = ?",
                [$tableId]
            );
            foreach ($rows as $row) {
                $guestId = (int) $row['user_id'];
                if ($row['self_confirmed'] === 'present' || $row['host_confirmed'] === 'present') {
                    User::increment($guestId, 'attended_count');
                } elseif ($row['host_confirmed'] === 'absent') {
                    // Absence signalée par l'hôte et non contredite par la personne.
                    self::noShow($guestId);
                }
            }
            return true;
        });
    }
}
