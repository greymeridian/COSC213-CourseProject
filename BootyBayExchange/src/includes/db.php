<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Returns the shared MySQL connection.
 */
function db(): mysqli
{
    static $connection = null;

    if ($connection !== null) {
        return $connection;
    }

    $config = appConfig();

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $connection = new mysqli(
        $config['DB_HOST'],
        $config['DB_USER'],
        $config['DB_PASS'],
        $config['DB_NAME'],
        0,
        $config['DB_SOCKET']
    );

    $connection->set_charset('utf8mb4');
    $connection->query("SET time_zone = '+00:00'");

    return $connection;
}
