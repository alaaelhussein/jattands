<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class IdentityVerification
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM identity_verifications WHERE id = ?', [$id]);
    }

    public static function create(array $data): int
    {
        return Database::insert('identity_verifications', $data);
    }

    public static function update(int $id, array $data): void
    {
        Database::update('identity_verifications', $id, $data);
    }

    public static function pending(): array
    {
        return Database::all(
            "SELECT iv.*, u.first_name, u.birth_date, u.email, u.photo_path
             FROM identity_verifications iv JOIN users u ON u.id = iv.user_id
             WHERE iv.status = 'pending' ORDER BY iv.created_at"
        );
    }

    public static function latestForUser(int $userId): ?array
    {
        return Database::one('SELECT * FROM identity_verifications WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$userId]);
    }

    /** Demandes dont les fichiers doivent disparaître : décision prise, ou plus de 7 jours. */
    public static function withFilesToDelete(): array
    {
        $limit = now()->modify('-7 days')->format('Y-m-d H:i:s');
        return Database::all(
            "SELECT * FROM identity_verifications
             WHERE files_deleted_at IS NULL AND (status <> 'pending' OR created_at < ?)",
            [$limit]
        );
    }

    public static function forUserFiles(int $userId): array
    {
        return Database::all('SELECT * FROM identity_verifications WHERE user_id = ? AND files_deleted_at IS NULL', [$userId]);
    }
}
