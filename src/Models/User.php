<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::one('SELECT * FROM users WHERE email = ?', [mb_strtolower(trim($email))]);
    }

    public static function create(array $data): int
    {
        return Database::insert('users', $data);
    }

    public static function update(int $id, array $data): void
    {
        Database::update('users', $id, $data);
    }

    public static function touchLogin(int $id): void
    {
        Database::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public static function increment(int $id, string $column, int $by = 1): void
    {
        $allowed = ['host_points', 'hosted_count', 'attended_count', 'late_cancel_count', 'no_show_count'];
        if (!in_array($column, $allowed, true)) {
            throw new \InvalidArgumentException($column);
        }
        Database::run("UPDATE users SET $column = $column + ? WHERE id = ?", [$by, $id]);
    }

    /** @return array{spoken: array, learning: array} */
    public static function languages(int $userId): array
    {
        $rows = Database::all(
            "SELECT ul.language_code, ul.kind, ul.level, l.label
             FROM user_languages ul JOIN languages l ON l.code = ul.language_code
             WHERE ul.user_id = ? ORDER BY FIELD(ul.level, 'native', 'fluent', 'intermediate', 'beginner'), l.label",
            [$userId]
        );
        $out = ['spoken' => [], 'learning' => []];
        foreach ($rows as $row) {
            $out[$row['kind']][] = $row;
        }
        return $out;
    }

    public static function setLanguages(int $userId, array $spoken, array $learning): void
    {
        Database::run('DELETE FROM user_languages WHERE user_id = ?', [$userId]);
        foreach ($spoken as $code => $level) {
            Database::insert('user_languages', ['user_id' => $userId, 'language_code' => $code, 'kind' => 'spoken', 'level' => $level]);
        }
        foreach ($learning as $code) {
            Database::insert('user_languages', ['user_id' => $userId, 'language_code' => $code, 'kind' => 'learning', 'level' => 'beginner']);
        }
    }

    public static function speaks(int $userId, string $languageCode): bool
    {
        return (bool) Database::value(
            "SELECT 1 FROM user_languages WHERE user_id = ? AND language_code = ? AND kind = 'spoken'",
            [$userId, $languageCode]
        );
    }

    /** « Parle français et arabe · apprend l'allemand » */
    public static function languagesSummary(int $userId): string
    {
        $langs = self::languages($userId);
        $join = static function (array $items): string {
            $labels = array_map(static fn (array $l): string => mb_strtolower($l['label']), $items);
            if (count($labels) <= 1) {
                return implode('', $labels);
            }
            $last = array_pop($labels);
            return implode(', ', $labels) . ' et ' . $last;
        };
        $parts = [];
        if ($langs['spoken'] !== []) {
            $parts[] = 'Parle ' . $join($langs['spoken']);
        }
        if ($langs['learning'] !== []) {
            $parts[] = 'apprend ' . $join($langs['learning']);
        }
        return implode(' · ', $parts);
    }

    /** Profil visible par les autres membres : jamais l'e-mail, la date de naissance ni les compteurs internes. */
    public static function publicProfile(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'first_name' => $user['first_name'],
            'age' => age_from($user['birth_date']),
            'city' => $user['city'],
            'bio' => $user['bio'],
            'photo_url' => $user['photo_path'] ? '/uploads/avatars/' . basename($user['photo_path']) : null,
            'origin_label' => $user['origin_consent_at'] ? $user['origin_label'] : null,
            'verified' => $user['identity_status'] === 'verified',
            'hosted_count' => (int) $user['hosted_count'],
            'languages' => self::languages((int) $user['id']),
        ];
    }

    public static function delete(int $id): void
    {
        Database::run('DELETE FROM users WHERE id = ?', [$id]);
    }

    public static function activeAdminCount(): int
    {
        return (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'");
    }
}
