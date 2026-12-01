<?php

declare(strict_types=1);

/*
 * Crée (ou promeut) un compte administrateur. Jamais via l'inscription publique.
 *   php bin/create_admin.php email@exemple.fr Prénom
 * Le mot de passe est demandé au clavier (non affiché dans l'historique du shell).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Models\User;

[$script, $email, $firstName] = $argv + [null, null, 'Admin'];
if ($email === null || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage : php bin/create_admin.php email@exemple.fr Prénom\n");
    exit(1);
}

fwrite(STDOUT, 'Mot de passe (12 caractères au minimum) : ');
$password = trim((string) fgets(STDIN));
if (mb_strlen($password) < 12) {
    fwrite(STDERR, "Mot de passe trop court.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$existing = User::findByEmail($email);

if ($existing !== null) {
    User::update((int) $existing['id'], ['role' => 'admin', 'status' => 'active', 'password_hash' => $hash]);
    echo "Compte existant promu administrateur : {$email}\n";
    exit(0);
}

User::create([
    'email' => mb_strtolower($email),
    'password_hash' => $hash,
    'role' => 'admin',
    'first_name' => $firstName,
    'birth_date' => '1990-01-01',
    'identity_status' => 'verified',
    'identity_verified_at' => db_now(),
    'email_verified_at' => db_now(),
]);
echo "Administrateur créé : {$email}\n";
