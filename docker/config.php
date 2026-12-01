<?php

declare(strict_types=1);

/*
 * Configuration utilisée DANS les conteneurs Docker (montée sur config/config.php).
 * Valeurs de développement uniquement : aucun secret réel ici.
 */

return [
    'app' => [
        'name' => 'jttends',
        'url' => 'http://localhost:8080',
        'env' => 'dev',
        'timezone' => 'Europe/Paris',
        'secure_cookies' => false,
    ],

    'db' => [
        'host' => 'db',
        'port' => 3306,
        'name' => 'jttends',
        'user' => 'jttends',
        'pass' => 'jttends-dev',
        'charset' => 'utf8mb4',
    ],

    // Mailpit capture tous les e-mails : http://localhost:8025
    'mail' => [
        'driver' => 'smtp',
        'host' => 'mailpit',
        'port' => 1025,
        'encryption' => '',
        'user' => '',
        'pass' => '',
        'from' => 'no-reply@jttends.local',
        'from_name' => 'jttends',
    ],

    'moderation' => [
        'mask_contacts_in_first_message' => false,
    ],
];
