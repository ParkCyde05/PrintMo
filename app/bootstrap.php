<?php

declare(strict_types=1);

// Shared start-up for the web front controller and the CLI scripts.

use App\Core\Config;
use App\Core\ErrorHandler;

define('BASE_PATH', dirname(__DIR__));

if (!is_file(BASE_PATH . '/vendor/autoload.php')) {
    http_response_code(500);
    exit("Setup is not finished: run \"composer install\" in " . BASE_PATH . "\n");
}
require BASE_PATH . '/vendor/autoload.php';

// EPRINTING_CONFIG lets a tester point at another config file (e.g. a test database).
Config::load(getenv('EPRINTING_CONFIG') ?: BASE_PATH . '/app/Config/config.php');
date_default_timezone_set('Asia/Manila');   // same offset as the database session (+08:00)
ErrorHandler::register((bool) Config::get('app.debug', false));
