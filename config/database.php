<?php

declare(strict_types=1);

/*
 * Fabrique de connexion PDO. Requêtes préparées natives uniquement.
 */

return static function (array $db): PDO {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'],
        (int) $db['port'],
        $db['name'],
        $db['charset'] ?? 'utf8mb4'
    );

    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Aligne le fuseau de MySQL sur celui de PHP (Europe/Paris, heure d'été comprise).
    $pdo->exec("SET time_zone = '" . date('P') . "'");

    return $pdo;
};
