<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Application
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM applications WHERE id = ?', [$id]);
    }

    public static function forUserAndTable(int $tableId, int $userId): ?array
    {
        return Database::one('SELECT * FROM applications WHERE table_id = ? AND applicant_id = ?', [$tableId, $userId]);
    }

    public static function create(array $data): int
    {
        return Database::insert('applications', $data);
    }

    public static function update(int $id, array $data): void
    {
        Database::update('applications', $id, $data);
    }

    /** Candidatures d'une table avec le profil utile à l'hôte (aucun critère d'origine). */
    public static function forTable(int $tableId): array
    {
        return Database::all(
            "SELECT a.*, u.first_name, u.birth_date, u.photo_path, u.identity_status, u.hosted_count
             FROM applications a JOIN users u ON u.id = a.applicant_id
             WHERE a.table_id = ? AND a.status IN ('pending', 'accepted', 'refused')
             ORDER BY FIELD(a.status, 'pending', 'accepted', 'refused'), a.created_at",
            [$tableId]
        );
    }

    public static function pendingCountForUser(int $userId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM applications a JOIN shared_tables t ON t.id = a.table_id
             WHERE a.applicant_id = ? AND a.status = 'pending' AND t.starts_at > NOW() AND t.status IN ('open', 'full')",
            [$userId]
        );
    }

    /** Le membre a-t-il déjà une table (hôte, acceptée ou en attente) qui chevauche ce créneau (± 3 h) ? */
    public static function hasOverlap(int $userId, string $startsAt, int $excludeTableId, bool $acceptedOnly = false): bool
    {
        $statuses = $acceptedOnly ? "('accepted')" : "('pending', 'accepted')";
        $start = new \DateTimeImmutable($startsAt);
        return (bool) Database::value(
            "SELECT 1 FROM shared_tables t
             LEFT JOIN applications a ON a.table_id = t.id AND a.applicant_id = :uid1 AND a.status IN $statuses
             WHERE t.id <> :exclude AND t.status IN ('open', 'full') AND t.starts_at BETWEEN :from AND :to
               AND (t.host_id = :uid2 OR a.id IS NOT NULL)
             LIMIT 1",
            [
                'uid1' => $userId,
                'uid2' => $userId,
                'exclude' => $excludeTableId,
                'from' => $start->modify('-3 hours')->format('Y-m-d H:i:s'),
                'to' => $start->modify('+3 hours')->format('Y-m-d H:i:s'),
            ]
        );
    }

    /** Mes candidatures, pour « Mes tables ». */
    public static function forApplicant(int $userId): array
    {
        return Database::all(
            "SELECT a.*, t.starts_at, t.status AS table_status, t.intention, t.host_id,
                    r.name AS restaurant_name, r.city AS restaurant_city, u.first_name AS host_first_name
             FROM applications a
             JOIN shared_tables t ON t.id = a.table_id
             JOIN restaurants r ON r.id = t.restaurant_id
             JOIN users u ON u.id = t.host_id
             WHERE a.applicant_id = ? ORDER BY t.starts_at DESC",
            [$userId]
        );
    }

    public static function pendingForTable(int $tableId): array
    {
        return Database::all("SELECT * FROM applications WHERE table_id = ? AND status = 'pending'", [$tableId]);
    }
}
