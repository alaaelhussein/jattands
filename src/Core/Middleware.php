<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Contrôles d'accès appliqués avant le contrôleur. Toujours côté serveur.
 */
final class Middleware
{
    public static function run(string $name, Request $request): void
    {
        match ($name) {
            'guest' => self::guest($request),
            'auth' => Auth::requireUser(),
            'email' => self::email(),
            'verified' => self::verified(),
            'admin' => self::admin(),
            default => throw new \LogicException("Middleware inconnu : $name"),
        };
    }

    private static function guest(Request $request): void
    {
        if (Auth::user() !== null && !$request->isApi()) {
            Response::redirect('/tables');
        }
    }

    private static function email(): void
    {
        Auth::requireUser();
        if (!Auth::emailVerified()) {
            throw new HttpException(403, 'Confirme d\'abord ton adresse e-mail (lien reçu à l\'inscription).');
        }
    }

    private static function verified(): void
    {
        self::email();
        if (!Auth::isVerified()) {
            throw new HttpException(403, 'Cette action est réservée aux membres dont l\'identité est vérifiée.');
        }
    }

    private static function admin(): void
    {
        Auth::requireUser();
        if (!Auth::isAdmin()) {
            throw new HttpException(403, 'Accès réservé à l\'administration.');
        }
    }
}
