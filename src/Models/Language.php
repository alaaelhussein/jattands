<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Language
{
    public static function all(): array
    {
        return Database::all('SELECT code, label FROM languages ORDER BY label');
    }

    public static function exists(string $code): bool
    {
        return (bool) Database::value('SELECT 1 FROM languages WHERE code = ?', [$code]);
    }

    /** Garde uniquement les codes de langue connus. */
    public static function filterValid(array $codes): array
    {
        $codes = array_values(array_unique(array_filter(array_map('strval', $codes))));
        if ($codes === []) {
            return [];
        }
        return array_column(
            Database::all('SELECT code FROM languages WHERE code IN (' . Database::placeholders($codes) . ')', $codes),
            'code'
        );
    }
}
