<?php

declare(strict_types=1);

/*
 * Front controller : toutes les requêtes passent ici.
 *
 * Emplacement du code de l'application (src/, config/, storage/…) :
 * - en local : le dossier parent de public/ ;
 * - sur Hostinger : un dossier « jttends_app » placé HORS de la racine web,
 *   dans le dossier personnel (/home/uXXX/jttends_app, trois niveaux au-dessus de
 *   domains/<site>/public_html), ou à côté de public_html, ou deux niveaux au-dessus.
 */
$basePath = null;
$candidates = [
    dirname(__DIR__),
    dirname(__DIR__) . '/jttends_app',
    dirname(__DIR__, 2) . '/jttends_app',
    dirname(__DIR__, 3) . '/jttends_app',
];
foreach ($candidates as $candidate) {
    if (is_file($candidate . '/src/bootstrap.php')) {
        $basePath = $candidate;
        break;
    }
}
if ($basePath === null) {
    http_response_code(500);
    exit('Dossier de l\'application introuvable : place « jttends_app » à côté de la racine web.');
}

// Racine web réelle (photos de profil dans uploads/avatars).
define('PUBLIC_PATH', __DIR__);

// Serveur PHP intégré (php -S) : servir directement les fichiers statiques.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (is_string($path) && $path !== '/' && is_file(__DIR__ . $path)) {
        return false;
    }
}

require $basePath . '/src/bootstrap.php';
$router = require $basePath . '/src/routes.php';

\App\Core\Kernel::handle($router);
