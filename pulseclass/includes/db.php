<?php
/**
 * Data access: the single shared PDO connection (SEC-1).
 */

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        // XAMPP's MariaDB has no named-timezone tables, so use the offset from config.
        $stmt = $pdo->prepare('SET time_zone = ?');
        $stmt->execute([DB_TIME_ZONE]);
    }

    return $pdo;
}
