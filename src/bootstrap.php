<?php

declare(strict_types=1);

/*
 * Amorçage commun : site web (public/index.php) et scripts CLI (cron/, bin/).
 */

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $file = BASE_PATH . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/src/helpers.php';

$configFile = BASE_PATH . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit("config/config.php manquant : copie config/config.example.php et renseigne-le.\n");
}

\App\Core\Config::load(require $configFile);

// Racine web : définie par public/index.php ; pour les scripts CLI, config app.public_path ou public/ par défaut.
if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', rtrim((string) \App\Core\Config::get('app.public_path', BASE_PATH . '/public'), '/'));
}

date_default_timezone_set((string) \App\Core\Config::get('app.timezone', 'Europe/Paris'));
mb_internal_encoding('UTF-8');

$isDev = \App\Core\Config::get('app.env') === 'dev';
error_reporting(E_ALL);
ini_set('display_errors', $isDev ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
