<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Report
{
    public const REASONS = [
        'harassment' => 'Harcèlement',
        'inappropriate_behavior' => 'Comportement inapproprié',
        'fake_profile' => 'Faux profil',
        'no_show' => 'Absence sans prévenir',
        'unsafe' => 'Je ne me suis pas senti·e en sécurité',
        'spam' => 'Spam ou démarchage',
        'other' => 'Autre',
    ];

    public const STATUSES = ['open' => 'Ouvert', 'reviewing' => 'En cours', 'resolved' => 'Résolu', 'dismissed' => 'Classé'];

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM reports WHERE id = ?', [$id]);
    }

    public static function create(array $data): int
    {
        return Database::insert('reports', $data);
    }

    public static function update(int $id, array $data): void
    {
        Database::update('reports', $id, $data);
    }

    public static function list(string $status = ''): array
    {
        $sql = "SELECT rp.*, ru.first_name AS reporter_name, tu.first_name AS reported_name,
                       m.content AS message_content, ad.first_name AS admin_name
                FROM reports rp
                LEFT JOIN users ru ON ru.id = rp.reporter_id
                LEFT JOIN users tu ON tu.id = rp.reported_user_id
                LEFT JOIN table_messages m ON m.id = rp.message_id
                LEFT JOIN users ad ON ad.id = rp.handled_by";
        $params = [];
        if (isset(self::STATUSES[$status])) {
            $sql .= ' WHERE rp.status = ?';
            $params[] = $status;
        }
        return Database::all($sql . " ORDER BY FIELD(rp.status, 'open', 'reviewing', 'resolved', 'dismissed'), rp.created_at DESC LIMIT 200", $params);
    }

    public static function forUser(int $userId): array
    {
        return Database::all('SELECT * FROM reports WHERE reported_user_id = ? ORDER BY created_at DESC', [$userId]);
    }
}
