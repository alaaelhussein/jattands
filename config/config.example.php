<?php

declare(strict_types=1);

/*
 * Copier ce fichier en config/config.php et renseigner les valeurs.
 * config/config.php ne doit JAMAIS être commité (voir .gitignore).
 */

return [
    'app' => [
        'name' => 'jttends',
        'url' => 'http://localhost:8000',      // URL publique, sans slash final (https:// en production)
        'env' => 'dev',                         // 'dev' affiche les erreurs, 'prod' les journalise seulement
        'timezone' => 'Europe/Paris',
        'secure_cookies' => false,              // true en production (HTTPS obligatoire)
    ],

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'jttends',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],

    'mail' => [
        'driver' => 'log',                      // 'log' (écrit dans storage/logs/mail.log) ou 'smtp'
        'host' => 'smtp.hostinger.com',
        'port' => 465,
        'encryption' => 'ssl',                  // 'ssl' (port 465), 'tls' (port 587, STARTTLS) ou ''
        'user' => '',
        'pass' => '',
        'from' => 'no-reply@example.com',
        'from_name' => 'jttends',
    ],

    'moderation' => [
        // Masque liens, e-mails et numéros dans le message de candidature (à activer si abus constaté).
        'mask_contacts_in_first_message' => false,
    ],
];
