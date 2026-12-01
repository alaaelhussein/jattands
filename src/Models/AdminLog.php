<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class AdminLog
{
    public static function record(int $adminId, string $action, string $targetType, ?int $targetId, string $ip, ?string $details = null): void
    {
        Database::insert('admin_logs', [
            'admin_id' => $adminId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'details' => $details !== null ? mb_substr($details, 0, 1000) : null,
            'ip_address' => $ip,
        ]);
    }

    public static function latest(int $limit = 100, int $offset = 0): array
    {
        return Database::all(
            'SELECT l.*, u.first_name AS admin_name FROM admin_logs l LEFT JOIN users u ON u.id = l.admin_id
             ORDER BY l.id DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
    }

    public static function count(): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM admin_logs');
    }
}
