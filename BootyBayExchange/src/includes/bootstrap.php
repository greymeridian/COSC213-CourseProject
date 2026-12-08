<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/session.php';

date_default_timezone_set('UTC');

ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_exception_handler(
    static function (Throwable $error): void {
        error_log($error->__toString());

        http_response_code(500);

        echo 'An unexpected application error occurred.';
    }
);

startSession();
