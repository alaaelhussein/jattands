<?php

declare(strict_types=1);

/*
 * Rappels 24 h et 2 h avant chaque table, à lancer toutes les 10 minutes :
 *   php cron/send_reminders.php
 * Chaque rappel n'est envoyé qu'une seule fois (table reminders_sent).
 * Passe aussi en "closed" les tables commencées, et demande la confirmation de présence le lendemain.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Database;
use App\Models\SharedTable;
use App\Services\NotificationService;
use App\Services\TableService;

$sent = ['24h' => 0, '2h' => 0];

foreach (['24h' => 24, '2h' => 2] as $kind => $hours) {
    $tables = Database::all(
        "SELECT t.*, r.name AS restaurant_name FROM shared_tables t JOIN restaurants r ON r.id = t.restaurant_id
         WHERE t.status IN ('open', 'full') AND t.starts_at > NOW() AND t.starts_at <= ?",
        [now()->modify("+$hours hours")->format('Y-m-d H:i:s')]
    );

    foreach ($tables as $table) {
        $tableId = (int) $table['id'];
        $people = array_merge([(int) $table['host_id']], SharedTable::acceptedIds($tableId));
        if (count($people) < 2) {
            continue; // personne n'a encore rejoint la table
        }
        foreach ($people as $userId) {
            // INSERT IGNORE : si la ligne existe déjà, le rappel est déjà parti.
            $inserted = Database::run(
                'INSERT IGNORE INTO reminders_sent (table_id, user_id, kind) VALUES (?, ?, ?)',
                [$tableId, $userId, $kind]
            )->rowCount();
            if ($inserted === 1) {
                // Le rappel 24 h n'a plus de sens si la table est dans moins de 2 h.
                if ($kind === '24h' && new DateTimeImmutable($table['starts_at']) <= now()->modify('+2 hours')) {
                    continue;
                }
                NotificationService::notify($userId, 'reminder_' . $kind, TableService::payload($table));
                $sent[$kind]++;
            }
        }
    }
}

// Tables commencées : plus de candidatures possibles.
$closed = Database::run(
    "UPDATE shared_tables SET status = 'closed' WHERE status IN ('open', 'full') AND starts_at <= NOW()"
)->rowCount();
Database::run(
    "UPDATE applications a JOIN shared_tables t ON t.id = a.table_id SET a.status = 'refused', a.decided_at = NOW()
     WHERE a.status = 'pending' AND t.status = 'closed'"
);

// Demande de confirmation de présence, 3 h après le début (une seule fois par table).
$toAsk = Database::all(
    "SELECT t.*, r.name AS restaurant_name FROM shared_tables t JOIN restaurants r ON r.id = t.restaurant_id
     WHERE t.status = 'closed' AND t.starts_at BETWEEN ? AND ?
       AND NOT EXISTS (SELECT 1 FROM notifications n WHERE n.type = 'attendance_request'
                       AND JSON_UNQUOTE(JSON_EXTRACT(n.payload, '$.table_id')) = CAST(t.id AS CHAR))",
    [now()->modify('-2 days')->format('Y-m-d H:i:s'), now()->modify('-3 hours')->format('Y-m-d H:i:s')]
);
$asked = 0;
foreach ($toAsk as $table) {
    $people = array_merge([(int) $table['host_id']], SharedTable::acceptedIds((int) $table['id']));
    if (count($people) < 2) {
        continue;
    }
    NotificationService::notifyMany($people, 'attendance_request', TableService::payload($table));
    $asked++;
}

printf("[%s] Rappels 24 h : %d, rappels 2 h : %d, tables fermées : %d, demandes de présence : %d\n",
    date('c'), $sent['24h'], $sent['2h'], $closed, $asked);
