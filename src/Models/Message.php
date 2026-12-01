<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Message
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM table_messages WHERE id = ?', [$id]);
    }

    public static function create(int $tableId, int $senderId, string $content): int
    {
        return Database::insert('table_messages', ['table_id' => $tableId, 'sender_id' => $senderId, 'content' => $content]);
    }

    /** Messages après $afterId (polling), les plus anciens d'abord. */
    public static function after(int $tableId, int $afterId, int $limit = 100): array
    {
        return Database::all(
            'SELECT m.id, m.sender_id, m.content, m.created_at, u.first_name, (t.host_id = m.sender_id) AS is_host
             FROM table_messages m
             JOIN users u ON u.id = m.sender_id
             JOIN shared_tables t ON t.id = m.table_id
             WHERE m.table_id = ? AND m.id > ? ORDER BY m.id LIMIT ?',
            [$tableId, $afterId, $limit]
        );
    }
}
