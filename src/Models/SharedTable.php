<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class SharedTable
{
    public const PER_PAGE = 12;

    private const SELECT = "SELECT t.*,
            r.name AS restaurant_name, r.address AS restaurant_address, r.postal_code AS restaurant_postal_code,
            r.city AS restaurant_city, r.is_partner, r.partner_offer,
            u.first_name AS host_first_name, u.photo_path AS host_photo_path, u.hosted_count AS host_hosted_count,
            u.identity_status AS host_identity_status,
            (SELECT COUNT(*) FROM applications a WHERE a.table_id = t.id AND a.status = 'accepted') AS accepted_count
        FROM shared_tables t
        JOIN restaurants r ON r.id = t.restaurant_id
        JOIN users u ON u.id = t.host_id";

    public static function find(int $id): ?array
    {
        return Database::one(self::SELECT . ' WHERE t.id = ?', [$id]);
    }

    /** Verrouille la ligne pour la transaction en cours (deux acceptations simultanées sur la dernière place). */
    public static function lock(int $id): ?array
    {
        return Database::one('SELECT * FROM shared_tables WHERE id = ? FOR UPDATE', [$id]);
    }

    public static function create(array $data): int
    {
        return Database::insert('shared_tables', $data);
    }

    public static function update(int $id, array $data): void
    {
        Database::update('shared_tables', $id, $data);
    }

    public static function languages(int $tableId): array
    {
        return Database::all(
            'SELECT l.code, l.label FROM table_languages tl JOIN languages l ON l.code = tl.language_code
             WHERE tl.table_id = ? ORDER BY l.label',
            [$tableId]
        );
    }

    public static function setLanguages(int $tableId, array $codes): void
    {
        Database::run('DELETE FROM table_languages WHERE table_id = ?', [$tableId]);
        foreach ($codes as $code) {
            Database::insert('table_languages', ['table_id' => $tableId, 'language_code' => $code]);
        }
    }

    public static function acceptedCount(int $tableId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM applications WHERE table_id = ? AND status = 'accepted'",
            [$tableId]
        );
    }

    /** Tables ouvertes ou complètes à venir d'un hôte (limite de 3). */
    public static function activeCountForHost(int $hostId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM shared_tables WHERE host_id = ? AND status IN ('open', 'full') AND starts_at > NOW()",
            [$hostId]
        );
    }

    /** Hôte + personnes acceptées (usage interne : notifications). */
    public static function participants(int $tableId): array
    {
        return Database::all(
            "SELECT u.id, u.first_name, u.photo_path, 1 AS is_host
             FROM shared_tables t JOIN users u ON u.id = t.host_id WHERE t.id = ?
             UNION ALL
             SELECT u.id, u.first_name, u.photo_path, 0 AS is_host
             FROM applications a JOIN users u ON u.id = a.applicant_id
             WHERE a.table_id = ? AND a.status = 'accepted'",
            [$tableId, $tableId]
        );
    }

    public static function acceptedIds(int $tableId): array
    {
        return array_map('intval', array_column(Database::all(
            "SELECT applicant_id FROM applications WHERE table_id = ? AND status = 'accepted'",
            [$tableId]
        ), 'applicant_id'));
    }

    public static function isParticipant(array $table, int $userId): bool
    {
        if ((int) $table['host_id'] === $userId) {
            return true;
        }
        return (bool) Database::value(
            "SELECT 1 FROM applications WHERE table_id = ? AND applicant_id = ? AND status = 'accepted'",
            [(int) $table['id'], $userId]
        );
    }

    /**
     * Tables à venir visibles par $viewerId (blocages exclus dans les deux sens).
     * Filtres autorisés : ville, date, intention, langue. Jamais d'origine.
     */
    public static function search(int $viewerId, array $filters, int $page = 1): array
    {
        $where = [
            "t.status IN ('open', 'full')",
            't.starts_at > NOW()',
            "u.status = 'active'",
            'NOT EXISTS (SELECT 1 FROM blocks b WHERE (b.blocker_id = :viewer1 AND b.blocked_id = t.host_id)
                OR (b.blocker_id = t.host_id AND b.blocked_id = :viewer2))',
        ];
        $params = ['viewer1' => $viewerId, 'viewer2' => $viewerId];

        if (!empty($filters['city'])) {
            $where[] = 'r.city = :city';
            $params['city'] = $filters['city'];
        }
        if (!empty($filters['date'])) {
            $where[] = 'DATE(t.starts_at) = :date';
            $params['date'] = $filters['date'];
        }
        if (!empty($filters['intention'])) {
            $where[] = 't.intention = :intention';
            $params['intention'] = $filters['intention'];
        }
        if (!empty($filters['language'])) {
            $where[] = '(t.required_language = :lang1
                OR EXISTS (SELECT 1 FROM table_languages tl WHERE tl.table_id = t.id AND tl.language_code = :lang2))';
            $params['lang1'] = $filters['language'];
            $params['lang2'] = $filters['language'];
        }

        $whereSql = ' WHERE ' . implode(' AND ', $where);
        $total = (int) Database::value(
            'SELECT COUNT(*) FROM shared_tables t JOIN restaurants r ON r.id = t.restaurant_id JOIN users u ON u.id = t.host_id' . $whereSql,
            $params
        );

        $page = max(1, $page);
        $params['limit'] = self::PER_PAGE;
        $params['offset'] = ($page - 1) * self::PER_PAGE;
        $rows = Database::all(
            self::SELECT . $whereSql . " ORDER BY t.status = 'full', t.starts_at LIMIT :limit OFFSET :offset",
            $params
        );

        return ['items' => $rows, 'total' => $total, 'page' => $page, 'pages' => (int) ceil($total / self::PER_PAGE)];
    }

    public static function hostedBy(int $hostId): array
    {
        return Database::all(self::SELECT . ' WHERE t.host_id = ? ORDER BY t.starts_at DESC', [$hostId]);
    }

    /** Données exposées par l'API pour une carte de table. */
    public static function toPublic(array $t): array
    {
        $accepted = (int) $t['accepted_count'];
        return [
            'id' => (int) $t['id'],
            'starts_at' => $t['starts_at'],
            'starts_at_label' => format_table_date($t['starts_at']),
            'total_seats' => (int) $t['total_seats'],
            'open_seats' => (int) $t['open_seats'],
            'accepted_count' => $accepted,
            'seats_left' => max(0, (int) $t['open_seats'] - $accepted),
            'intention' => $t['intention'],
            'min_age' => $t['min_age'] !== null ? (int) $t['min_age'] : null,
            'max_age' => $t['max_age'] !== null ? (int) $t['max_age'] : null,
            'required_language' => $t['required_language'],
            'description' => $t['description'],
            'status' => $t['status'],
            'restaurant' => [
                'id' => (int) $t['restaurant_id'],
                'name' => $t['restaurant_name'],
                'address' => $t['restaurant_address'],
                'city' => $t['restaurant_city'],
            ],
            'host' => [
                'id' => (int) $t['host_id'],
                'first_name' => $t['host_first_name'],
                'photo_url' => $t['host_photo_path'] ? '/uploads/avatars/' . basename($t['host_photo_path']) : null,
                'hosted_count' => (int) $t['host_hosted_count'],
                'verified' => $t['host_identity_status'] === 'verified',
            ],
        ];
    }
}
