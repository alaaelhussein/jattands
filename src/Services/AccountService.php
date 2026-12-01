<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Models\IdentityVerification;
use App\Models\SharedTable;
use App\Models\User;

/**
 * Cycle de vie d'un compte : suspension, bannissement, réactivation, suppression (RGPD).
 */
final class AccountService
{
    /** Suspendre ou bannir : sessions invalidées (statut relu à chaque requête), tables ouvertes annulées. */
    public static function setStatus(array $target, string $status, array $admin): void
    {
        if (!in_array($status, ['active', 'suspended', 'banned'], true)) {
            throw new HttpException(422, 'Statut inconnu.');
        }
        self::protectAdmins($target, $admin, $status !== 'active');

        User::update((int) $target['id'], ['status' => $status]);
        if ($status !== 'active') {
            self::leaveEverything((int) $target['id']);
            if ($status === 'suspended') {
                NotificationService::notify((int) $target['id'], 'account_suspended');
            }
        }
    }

    /** Suppression du compte : profil, photo, messages, candidatures, pièces d'identité. */
    public static function delete(array $target, ?array $admin = null): void
    {
        if ($admin !== null) {
            self::protectAdmins($target, $admin, true);
        } elseif ($target['role'] === 'admin' && User::activeAdminCount() <= 1) {
            throw new HttpException(409, 'Le dernier administrateur ne peut pas supprimer son compte.');
        }

        $userId = (int) $target['id'];
        self::leaveEverything($userId);

        foreach (IdentityVerification::forUserFiles($userId) as $verification) {
            IdentityService::purgeFiles($verification);
        }
        ImageService::deleteAvatar($target['photo_path']);

        // Les tables passées de l'hôte disparaissent avec lui (cascade) ; les signalements restent, anonymisés.
        User::delete($userId);
    }

    /** Annule les tables à venir de l'hôte et le retire des tables où il était accepté ou en attente. */
    private static function leaveEverything(int $userId): void
    {
        TableService::cancelAllForHost($userId);

        $apps = Database::all(
            "SELECT a.id, a.status, a.table_id FROM applications a JOIN shared_tables t ON t.id = a.table_id
             WHERE a.applicant_id = ? AND a.status IN ('pending', 'accepted') AND t.starts_at > NOW()",
            [$userId]
        );
        foreach ($apps as $app) {
            Database::transaction(static function () use ($app, $userId): void {
                Database::run("UPDATE applications SET status = 'removed', decided_at = NOW() WHERE id = ?", [(int) $app['id']]);
                Database::run('DELETE FROM attendance WHERE table_id = ? AND user_id = ?', [(int) $app['table_id'], $userId]);
                TableService::refreshStatus((int) $app['table_id']);
            });
            if ($app['status'] === 'accepted') {
                $table = SharedTable::find((int) $app['table_id']);
                NotificationService::notify((int) $table['host_id'], 'application_withdrawn', TableService::payload($table));
            }
        }
    }

    /** Un admin ne peut pas se supprimer, se suspendre ni se rétrograder ; au moins un admin actif. */
    private static function protectAdmins(array $target, array $admin, bool $removesAccess): void
    {
        if (!$removesAccess) {
            return;
        }
        if ((int) $target['id'] === (int) $admin['id']) {
            throw new HttpException(409, 'Tu ne peux pas appliquer cette action à ton propre compte.');
        }
        if ($target['role'] === 'admin' && User::activeAdminCount() <= 1) {
            throw new HttpException(409, 'Il faut toujours au moins un administrateur actif.');
        }
    }
}
