<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Restaurant
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM restaurants WHERE id = ?', [$id]);
    }

    public static function approved(?string $city = null): array
    {
        if ($city !== null && $city !== '') {
            return Database::all(
                "SELECT * FROM restaurants WHERE status = 'approved' AND city = ? ORDER BY name",
                [$city]
            );
        }
        return Database::all("SELECT * FROM restaurants WHERE status = 'approved' ORDER BY city, name");
    }

    public static function cities(): array
    {
        return array_column(
            Database::all("SELECT DISTINCT city FROM restaurants WHERE status = 'approved' ORDER BY city"),
            'city'
        );
    }

    public static function create(array $data): int
    {
        return Database::insert('restaurants', $data);
    }

    public static function update(int $id, array $data): void
    {
        Database::update('restaurants', $id, $data);
    }

    public static function allForAdmin(string $status = ''): array
    {
        $sql = 'SELECT r.*, u.first_name AS creator_name,
                (SELECT COUNT(*) FROM shared_tables t WHERE t.restaurant_id = r.id) AS tables_count
                FROM restaurants r LEFT JOIN users u ON u.id = r.created_by';
        $params = [];
        if (in_array($status, ['pending', 'approved', 'hidden'], true)) {
            $sql .= ' WHERE r.status = ?';
            $params[] = $status;
        }
        return Database::all($sql . " ORDER BY FIELD(r.status, 'pending', 'approved', 'hidden'), r.name", $params);
    }
}
