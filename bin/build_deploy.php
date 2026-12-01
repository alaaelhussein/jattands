<?php

declare(strict_types=1);

/*
 * Prépare le paquet de déploiement Hostinger dans dist/jttends-deploy/ :
 *   public_html/   contenu de la racine web du sous-domaine (public/)
 *   jttends_app/   le reste de l'application, à placer HORS de la racine web
 * Exclus : Docker, tests, seed de test, config locale, photos et pièces d'identité, journaux.
 *
 * Usage : php bin/build_deploy.php
 */

if (PHP_SAPI !== 'cli') {
    exit;
}

$root = dirname(__DIR__);
$dist = $root . '/dist/jttends-deploy';

function remove_tree(string $path): void
{
    if (!file_exists($path)) {
        return;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($path);
}

/** Copie récursive ; $skip(chemin relatif) renvoie true pour exclure un fichier. */
function copy_tree(string $from, string $to, ?callable $skip = null): int
{
    $count = 0;
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($items as $item) {
        $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($from) + 1));
        if ($skip !== null && $skip($relative)) {
            continue;
        }
        $target = $to . '/' . $relative;
        if ($item->isDir()) {
            is_dir($target) || mkdir($target, 0755, true);
        } else {
            is_dir(dirname($target)) || mkdir(dirname($target), 0755, true);
            copy($item->getPathname(), $target);
            $count++;
        }
    }
    return $count;
}

if (str_starts_with(realpath($dist) ?: $dist, realpath($root) ?: $root)) {
    remove_tree($dist);
}
mkdir($dist . '/public_html', 0755, true);
mkdir($dist . '/jttends_app', 0755, true);

// Racine web : sans les photos des membres
$files = copy_tree($root . '/public', $dist . '/public_html', static fn (string $p): bool =>
    str_starts_with($p, 'uploads/avatars/') && !in_array(basename($p), ['.htaccess', '.gitkeep'], true));

// Application
$app = $dist . '/jttends_app';
foreach (['src', 'cron'] as $dir) {
    $files += copy_tree($root . '/' . $dir, $app . '/' . $dir);
}
mkdir($app . '/bin', 0755, true);
copy($root . '/bin/create_admin.php', $app . '/bin/create_admin.php');
copy($root . '/bin/set_secret.php', $app . '/bin/set_secret.php');
mkdir($app . '/config', 0755, true);
copy($root . '/config/database.php', $app . '/config/database.php');
copy($root . '/config/config.prod.example.php', $app . '/config/config.php');

// storage/ vide, protégé
foreach (['identity', 'logs'] as $dir) {
    mkdir($app . '/storage/' . $dir, 0755, true);
}
copy($root . '/storage/.htaccess', $app . '/storage/.htaccess');

// Sécurité supplémentaire si jttends_app se retrouvait par erreur sous une racine web
file_put_contents($app . '/.htaccess', "# Ce dossier ne doit jamais être servi par le web.\nRequire all denied\n");

// SQL pour phpMyAdmin : la base existe déjà sur Hostinger (pas de CREATE DATABASE / USE)
mkdir($app . '/database', 0755, true);
$schema = (string) file_get_contents($root . '/database/schema.sql');
$schema = preg_replace('/^(CREATE DATABASE|USE) [^;]+;\R/m', '', $schema);
$schema = preg_replace('/^-- Sur Hostinger : .*\R/m', "-- Version Hostinger : à importer dans phpMyAdmin, base sélectionnée.\n", $schema);
if (preg_match('/^\s*(CREATE DATABASE|USE)\b/mi', $schema)) {
    fwrite(STDERR, "schema_hostinger.sql contient encore CREATE DATABASE ou USE.\n");
    exit(1);
}
file_put_contents($app . '/database/schema_hostinger.sql', $schema);
copy($root . '/database/seed_prod.sql', $app . '/database/seed_prod.sql');

// Contrôles : rien de confidentiel ni de test dans le paquet
$forbidden = [];
$items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dist, FilesystemIterator::SKIP_DOTS));
foreach ($items as $item) {
    $name = str_replace('\\', '/', substr($item->getPathname(), strlen($dist) + 1));
    if (preg_match('#(seed\.sql|docker|tests/|\.jpe?g$|mail\.log|php-error\.log|\.md$)#i', $name)) {
        $forbidden[] = $name;
    }
}
if (str_contains((string) file_get_contents($app . '/config/config.php'), 'jttends-dev')) {
    $forbidden[] = 'config/config.php (identifiants de développement)';
}
if ($forbidden !== []) {
    fwrite(STDERR, "Fichiers interdits dans le paquet :\n - " . implode("\n - ", $forbidden) . "\n");
    exit(1);
}

$total = iterator_count(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dist, FilesystemIterator::SKIP_DOTS)));
echo "Paquet prêt : dist/jttends-deploy ($total fichiers)\n";

// Archive .zip si l'extension zip est disponible (sinon compresser le dossier à la main)
if (class_exists(ZipArchive::class)) {
    $zipPath = $root . '/dist/jttends-deploy.zip';
    is_file($zipPath) && unlink($zipPath);
    $zip = new ZipArchive();
    $zip->open($zipPath, ZipArchive::CREATE);
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dist, FilesystemIterator::SKIP_DOTS));
    foreach ($items as $item) {
        $zip->addFile($item->getPathname(), str_replace('\\', '/', substr($item->getPathname(), strlen($dist) + 1)));
    }
    $zip->close();
    echo "Archive : dist/jttends-deploy.zip\n";
} else {
    echo "Extension zip absente : compresse le dossier dist/jttends-deploy toi-même.\n";
}
