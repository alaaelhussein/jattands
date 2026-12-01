<?php

declare(strict_types=1);

/*
 * Modèle de configuration de PRODUCTION (Hostinger).
 * Le paquet de déploiement le copie en config/config.php : remplacer chaque « A_REMPLIR »
 * directement sur le serveur (Gestionnaire de fichiers de hPanel). Ne jamais commiter les vraies valeurs.
 */

return [
    'app' => [
        'name' => 'jttends',
        'url' => 'https://jttand.alaaelhussein.fr',   // sans slash final
        'env' => 'prod',                                // erreurs journalisées, jamais affichées
        'timezone' => 'Europe/Paris',
        'secure_cookies' => true,                       // HTTPS obligatoire
        // Chemin absolu de la racine web du sous-domaine, utilisé par les scripts cron.
        // Exemple : /home/u123456789/domains/alaaelhussein.fr/public_html/jttand
        'public_path' => 'A_REMPLIR',
    ],

    // hPanel > Bases de données > Gestion : nom, utilisateur et mot de passe créés pour jttends
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'A_REMPLIR',      // ex. u123456789_jttends
        'user' => 'A_REMPLIR',      // ex. u123456789_jttends
        'pass' => 'A_REMPLIR',
        'charset' => 'utf8mb4',
    ],

    // Brevo (envoi des e-mails) : Brevo > SMTP & API > onglet SMTP
    'mail' => [
        'driver' => 'smtp',
        'host' => 'smtp-relay.brevo.com',
        'port' => 587,
        'encryption' => 'tls',      // STARTTLS
        'user' => 'A_REMPLIR',      // identifiant SMTP Brevo (ex. xxxxxx@smtp-brevo.com)
        'pass' => 'A_REMPLIR',      // clé SMTP générée dans Brevo (pas le mot de passe du compte)
        'from' => 'no-reply@alaaelhussein.fr',  // expéditeur validé dans Brevo (domaine authentifié)
        'from_name' => 'jttends',
    ],

    'moderation' => [
        'mask_contacts_in_first_message' => false,
    ],
];
