<?php

declare(strict_types=1);

// Front controller: every request to the app starts here.

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;

// PHP's built-in server (used for testing only): serve real files such as CSS directly.
if (PHP_SAPI === 'cli-server') {
    $file = realpath(__DIR__ . urldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)));
    if ($file !== false && is_file($file) && str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
Session::start();

if (Request::method() === 'POST') {
    // Checked before CSRF: when the body is too large PHP empties $_POST,
    // so the token would be missing and the error would mislead (Q7).
    if (Request::postTooLarge()) {
        Session::message('danger', 'Upload too large: at most 5 files of 20 MB each.');
        redirect(Request::backPath());
    }
    Csrf::check();
}

$router = new Router();
require dirname(__DIR__) . '/app/routes.php';
$router->dispatch(Request::method(), Request::path());
