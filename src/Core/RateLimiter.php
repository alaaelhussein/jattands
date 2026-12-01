<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Limitation des tentatives en base (fonctionne sur un hébergement mutualisé, sans Redis).
 * Les clés (IP, e-mail) sont hachées : aucune donnée personnelle en clair dans cette table.
 */
final class RateLimiter
{
    public static function tooMany(string $action, string $key, int $max, int $minutes): bool
    {
        $since = (new \DateTimeImmutable("-{$minutes} minutes"))->format('Y-m-d H:i:s');
        $count = (int) Database::value(
            'SELECT COUNT(*) FROM rate_limits WHERE action = ? AND key_hash = ? AND created_at > ?',
            [$action, self::hash($key), $since]
        );
        return $count >= $max;
    }

    public static function hit(string $action, string $key): void
    {
        Database::insert('rate_limits', ['action' => $action, 'key_hash' => self::hash($key)]);
    }

    public static function clear(string $action, string $key): void
    {
        Database::run('DELETE FROM rate_limits WHERE action = ? AND key_hash = ?', [$action, self::hash($key)]);
    }

    /** Lève une 429 si la limite est atteinte, sinon compte la tentative. */
    public static function guard(string $action, string $key, int $max, int $minutes, string $message): void
    {
        if (self::tooMany($action, $key, $max, $minutes)) {
            throw new HttpException(429, $message);
        }
        self::hit($action, $key);
    }

    private static function hash(string $key): string
    {
        return hash('sha256', mb_strtolower($key));
    }
}
