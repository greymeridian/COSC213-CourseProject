<?php

declare(strict_types=1);

/**
 * Loads and validates the application environment configuration.
 */
function appConfig(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $path = dirname(__DIR__, 2) . '/.env';

    if (!is_readable($path)) {
        throw new RuntimeException(
            'Application configuration is unavailable.'
        );
    }

    $values = parse_ini_file($path, false, INI_SCANNER_RAW);

    if ($values === false) {
        throw new RuntimeException(
            'Application configuration is invalid.'
        );
    }

    $required = [
        'BNET_CLIENT_ID',
        'BNET_CLIENT_SECRET',
        'BNET_REGION',
        'BNET_LOCALE',
        'DB_HOST',
        'DB_SOCKET',
        'DB_NAME',
        'DB_USER',
        'DB_PASS'
    ];

    foreach ($required as $key) {
        if (!isset($values[$key]) || $values[$key] === '') {
            throw new RuntimeException(
                "Missing configuration key: $key"
            );
        }
    }

    $config = $values;

    return $config;
}
