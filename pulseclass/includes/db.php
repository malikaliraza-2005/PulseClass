<?php
/**
 * Data access: the single shared PDO connection (SEC-1).
 */

const DB_SQL_MODE = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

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
        // Strict mode for this app's connection only (SEC-1-7, Phase 7 D5): an over-long
        // string or a bad enum value is an error instead of being silently changed. PHP
        // validates both first, so this is a backstop.
        $stmt = $pdo->prepare('SET time_zone = ?, sql_mode = ?');
        $stmt->execute([DB_TIME_ZONE, DB_SQL_MODE]);
    }

    return $pdo;
}
