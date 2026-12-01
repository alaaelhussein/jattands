<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Utilisateur connecté. Rechargé depuis la base à chaque requête :
 * un compte suspendu, banni ou supprimé perd immédiatement sa session.
 */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION['user_id'] ?? null;
            if (is_int($id)) {
                $user = User::find($id);
                if ($user !== null && $user['status'] === 'active') {
                    self::$user = $user;
                } else {
                    self::logout();
                }
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user === null ? null : (int) $user['id'];
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        $_SESSION['user_id'] = (int) $user['id'];
        unset($_SESSION['csrf']);
        self::$user = $user;
        self::$loaded = true;
        User::touchLogin((int) $user['id']);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        self::$user = null;
        self::$loaded = true;
    }

    /** Recharge l'utilisateur après une modification de son compte. */
    public static function refresh(): void
    {
        self::$loaded = false;
        self::$user = null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? null) === 'admin';
    }

    public static function emailVerified(): bool
    {
        return (self::user()['email_verified_at'] ?? null) !== null;
    }

    /** Membre vérifié : e-mail confirmé et identité validée. */
    public static function isVerified(): bool
    {
        $user = self::user();
        return $user !== null && $user['email_verified_at'] !== null && $user['identity_status'] === 'verified';
    }

    public static function requireUser(): array
    {
        return self::user() ?? throw new HttpException(401, 'Connecte-toi pour continuer.');
    }
}
