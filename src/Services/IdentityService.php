<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Models\AdminLog;
use App\Models\IdentityVerification;
use App\Models\User;

/**
 * Vérification d'identité manuelle (MVP).
 * Pièce et selfie stockés dans storage/identity (hors racine web), supprimés dès la décision
 * et au plus tard 7 jours après l'envoi (cron/cleanup.php). On ne garde que le statut et la date.
 */
final class IdentityService
{
    public static function submit(array $user, ?array $document, ?array $selfie): int
    {
        if ($user['email_verified_at'] === null) {
            throw new HttpException(403, 'Confirme d\'abord ton adresse e-mail.');
        }
        if (in_array($user['identity_status'], ['pending', 'verified'], true)) {
            throw new HttpException(409, $user['identity_status'] === 'verified' ? 'Ton identité est déjà vérifiée.' : 'Ta demande est en cours de relecture.');
        }
        if ($document === null || $selfie === null) {
            throw new HttpException(422, 'Envoie ta pièce d\'identité et ton selfie.', array_filter([
                'document' => $document === null ? 'Ajoute une photo de ta pièce d\'identité.' : null,
                'selfie' => $selfie === null ? 'Ajoute un selfie.' : null,
            ]));
        }

        $documentName = ImageService::identityFile($document);
        try {
            $selfieName = ImageService::identityFile($selfie);
        } catch (\Throwable $e) {
            self::deleteFile($documentName);
            throw $e;
        }

        return Database::transaction(static function () use ($user, $documentName, $selfieName): int {
            $id = IdentityVerification::create([
                'user_id' => (int) $user['id'],
                'document_path' => $documentName,
                'selfie_path' => $selfieName,
            ]);
            User::update((int) $user['id'], ['identity_status' => 'pending']);
            return $id;
        });
    }

    public static function approve(array $verification, array $admin, string $ip): void
    {
        self::assertPending($verification);
        Database::transaction(static function () use ($verification, $admin): void {
            IdentityVerification::update((int) $verification['id'], [
                'status' => 'approved',
                'reviewed_by' => (int) $admin['id'],
                'reviewed_at' => db_now(),
            ]);
            User::update((int) $verification['user_id'], ['identity_status' => 'verified', 'identity_verified_at' => db_now()]);
        });
        self::purgeFiles($verification);
        AdminLog::record((int) $admin['id'], 'identity_approve', 'user', (int) $verification['user_id'], $ip);
        NotificationService::notify((int) $verification['user_id'], 'identity_approved');
    }

    public static function reject(array $verification, array $admin, string $reason, string $ip): void
    {
        self::assertPending($verification);
        $reason = mb_substr(trim($reason), 0, 255);
        if ($reason === '') {
            throw new HttpException(422, 'Indique un motif.', ['reason' => 'Indique un motif (il sera envoyé au membre).']);
        }
        Database::transaction(static function () use ($verification, $admin, $reason): void {
            IdentityVerification::update((int) $verification['id'], [
                'status' => 'rejected',
                'reviewed_by' => (int) $admin['id'],
                'reviewed_at' => db_now(),
                'rejection_reason' => $reason,
            ]);
            User::update((int) $verification['user_id'], ['identity_status' => 'rejected']);
        });
        self::purgeFiles($verification);
        AdminLog::record((int) $admin['id'], 'identity_reject', 'user', (int) $verification['user_id'], $ip, $reason);
        NotificationService::notify((int) $verification['user_id'], 'identity_rejected', ['reason' => $reason]);
    }

    /** Chemin absolu d'un fichier de vérification, pour le script admin qui contrôle les droits. */
    public static function filePath(array $verification, string $kind): ?string
    {
        $name = $kind === 'document' ? $verification['document_path'] : $verification['selfie_path'];
        if ($name === null || $verification['files_deleted_at'] !== null) {
            return null;
        }
        $path = BASE_PATH . '/storage/identity/' . basename($name);
        return is_file($path) ? $path : null;
    }

    /** Supprime les fichiers d'une demande et enregistre la date de suppression. */
    public static function purgeFiles(array $verification): void
    {
        self::deleteFile($verification['document_path']);
        self::deleteFile($verification['selfie_path']);
        IdentityVerification::update((int) $verification['id'], [
            'document_path' => null,
            'selfie_path' => null,
            'files_deleted_at' => db_now(),
        ]);
    }

    /** Nettoyage : décisions prises, ou demandes de plus de 7 jours (expirées, à renvoyer). */
    public static function cleanup(): int
    {
        $count = 0;
        foreach (IdentityVerification::withFilesToDelete() as $verification) {
            if ($verification['status'] === 'pending') {
                IdentityVerification::update((int) $verification['id'], ['status' => 'rejected', 'rejection_reason' => 'Demande expirée après 7 jours', 'reviewed_at' => db_now()]);
                User::update((int) $verification['user_id'], ['identity_status' => 'unverified']);
                NotificationService::notify((int) $verification['user_id'], 'identity_rejected', ['reason' => 'demande expirée après 7 jours sans relecture']);
            }
            self::purgeFiles($verification);
            $count++;
        }
        return $count;
    }

    private static function assertPending(array $verification): void
    {
        if ($verification['status'] !== 'pending') {
            throw new HttpException(409, 'Cette demande a déjà été traitée.');
        }
    }

    private static function deleteFile(?string $name): void
    {
        if ($name !== null && $name !== '') {
            $path = BASE_PATH . '/storage/identity/' . basename($name);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
