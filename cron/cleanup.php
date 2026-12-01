<?php

declare(strict_types=1);

/*
 * Nettoyage quotidien :
 *   php cron/cleanup.php
 * - supprime les pièces d'identité et selfies après décision, et au plus tard 7 jours après l'envoi ;
 * - efface les messages de table de plus de 6 mois et les notifications anciennes ;
 * - purge les compteurs de tentatives et les jetons de confirmation expirés.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Database;
use App\Services\IdentityService;

$identity = IdentityService::cleanup();

// Fichiers orphelins dans storage/identity (aucune ligne ne les référence) : supprimés aussi.
$known = array_filter(array_merge(
    array_column(Database::all('SELECT document_path FROM identity_verifications WHERE document_path IS NOT NULL'), 'document_path'),
    array_column(Database::all('SELECT selfie_path FROM identity_verifications WHERE selfie_path IS NOT NULL'), 'selfie_path')
));
$orphans = 0;
foreach (glob(BASE_PATH . '/storage/identity/*.jpg') ?: [] as $file) {
    if (!in_array(basename($file), $known, true) && filemtime($file) < time() - 3600) {
        unlink($file);
        $orphans++;
    }
}

$sixMonths = now()->modify('-6 months')->format('Y-m-d H:i:s');
$messages = Database::run(
    'DELETE m FROM table_messages m JOIN shared_tables t ON t.id = m.table_id WHERE t.starts_at < ?',
    [$sixMonths]
)->rowCount();
$notifications = Database::run('DELETE FROM notifications WHERE created_at < ?', [$sixMonths])->rowCount();
$rate = Database::run('DELETE FROM rate_limits WHERE created_at < ?', [now()->modify('-2 days')->format('Y-m-d H:i:s')])->rowCount();
Database::run(
    'UPDATE users SET email_token_hash = NULL, email_token_expires_at = NULL WHERE email_token_expires_at < NOW()'
);

printf("[%s] Identité : %d demande(s) nettoyée(s), %d fichier(s) orphelin(s) ; messages effacés : %d ; notifications : %d ; tentatives : %d\n",
    date('c'), $identity, $orphans, $messages, $notifications, $rate);
