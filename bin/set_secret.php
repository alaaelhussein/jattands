<?php

declare(strict_types=1);

/*
 * Écrit un secret dans config/config.php sans jamais l'afficher, correctement échappé.
 * La valeur est lue sur l'entrée standard (jamais en argument : elle resterait dans l'historique).
 *
 *   php bin/set_secret.php db.pass      < saisie
 *   php bin/set_secret.php mail.user    (identifiant SMTP Brevo)
 *   php bin/set_secret.php mail.pass    (clé SMTP Brevo)
 *
 * Pour db.pass, la connexion à la base est testée après l'écriture.
 */

if (PHP_SAPI !== 'cli') {
    exit;
}

// Toujours afficher les erreurs (Hostinger les masque par défaut) et créer les fichiers en 600.
ini_set('display_errors', 'stderr');
error_reporting(E_ALL);
umask(0077);

$allowed = ['db.pass', 'mail.user', 'mail.pass'];
$key = $argv[1] ?? '';
if (!in_array($key, $allowed, true)) {
    fwrite(STDERR, 'Usage : php bin/set_secret.php ' . implode('|', $allowed) . " (valeur sur l'entrée standard)\n");
    exit(1);
}
[$section, $field] = explode('.', $key);

$value = rtrim((string) fgets(STDIN), "\r\n");
if ($value === '') {
    fwrite(STDERR, "Valeur vide : rien n'a été modifié.\n");
    exit(1);
}

$file = dirname(__DIR__) . '/config/config.php';
$source = (string) file_get_contents($file);

// Ne modifier que la ligne « 'champ' => ... » à l'intérieur du bloc 'section' => [ ... ].
$pattern = '/(\'' . $section . '\'\s*=>\s*\[.*?\'' . $field . '\'\s*=>\s*)(\'(?:[^\'\\\\]|\\\\.)*\')/s';
$count = 0;
$updated = preg_replace_callback($pattern, static fn (array $m): string => $m[1] . var_export($value, true), $source, 1, $count);
if ($count !== 1 || $updated === null) {
    fwrite(STDERR, "Champ $key introuvable dans config.php : rien n'a été modifié.\n");
    exit(1);
}

// Le nouveau contenu est écrit dans un fichier temporaire (600) et vérifié AVANT de remplacer config.php :
// en cas de problème, config.php n'est jamais touché. (Pas de shell_exec : désactivé chez Hostinger.)
$tmp = $file . '.tmp';
file_put_contents($tmp, $updated);
chmod($tmp, 0600);
try {
    $config = (static fn (string $path) => require $path)($tmp);
} catch (Throwable $e) {
    $config = null;
}
if (!is_array($config) || ($config[$section][$field] ?? null) !== $value) {
    unlink($tmp);
    fwrite(STDERR, "Vérification échouée : config.php n'a pas été modifié.\n");
    exit(1);
}
rename($tmp, $file);
chmod($file, 0600);
echo "OK : $key enregistré (" . strlen($value) . " octets, valeur non affichée).\n";

if ($key === 'db.pass') {
    $db = $config['db'];
    try {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], (int) $db['port'], $db['name']),
            $db['user'],
            $db['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        echo 'Connexion à la base « ' . $db['name'] . ' » : OK (MySQL ' . $pdo->query('SELECT VERSION()')->fetchColumn() . ")\n";
    } catch (PDOException $e) {
        echo 'Connexion à la base : ÉCHEC (' . $e->getCode() . "). Vérifie le mot de passe dans hPanel et recommence.\n";
        exit(2);
    }
}
