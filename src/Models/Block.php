<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Block
{
    /** Vrai si l'un des deux a bloqué l'autre : le blocage masque réciproquement. */
    public static function between(int $a, int $b): bool
    {
        return (bool) Database::value(
            'SELECT 1 FROM blocks WHERE (blocker_id = ? AND blocked_id = ?) OR (blocker_id = ? AND blocked_id = ?)',
            [$a, $b, $b, $a]
        );
    }

    public static function exists(int $blocker, int $blocked): bool
    {
        return (bool) Database::value('SELECT 1 FROM blocks WHERE blocker_id = ? AND blocked_id = ?', [$blocker, $blocked]);
    }

    public static function add(int $blocker, int $blocked): void
    {
        Database::run('INSERT IGNORE INTO blocks (blocker_id, blocked_id) VALUES (?, ?)', [$blocker, $blocked]);
    }

    public static function remove(int $blocker, int $blocked): void
    {
        Database::run('DELETE FROM blocks WHERE blocker_id = ? AND blocked_id = ?', [$blocker, $blocked]);
    }

    public static function listFor(int $blocker): array
    {
        return Database::all(
            'SELECT u.id, u.first_name, u.photo_path, b.created_at FROM blocks b JOIN users u ON u.id = b.blocked_id
             WHERE b.blocker_id = ? ORDER BY b.created_at DESC',
            [$blocker]
        );
    }
}
