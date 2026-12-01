<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Jeton CSRF par session, exigé sur toute requête qui n'est pas GET
 * (en-tête X-CSRF-Token pour fetch, champ _csrf pour les formulaires classiques).
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function verify(Request $request): void
    {
        $sent = $request->header('X-CSRF-Token') ?? $request->input('_csrf', '');
        if (!is_string($sent) || $sent === '' || !hash_equals(self::token(), $sent)) {
            throw new HttpException(403, 'Jeton de sécurité expiré. Recharge la page et réessaie.');
        }
    }
}
