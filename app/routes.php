<?php

declare(strict_types=1);

// Every route of the app (design section 4). $router comes from public/index.php.
// Middleware lists: who may open the route. POST routes are CSRF-checked in index.php.

use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Middleware\RequireActiveShop;
use App\Middleware\RequireLogin;
use App\Middleware\RequireRole;

$loggedIn = [new RequireLogin()];
$customer = [new RequireLogin(), new RequireRole('customer')];
$shop     = [new RequireLogin(), new RequireRole('merchant', 'shop_staff'), new RequireActiveShop()];
$merchant = [new RequireLogin(), new RequireRole('merchant'), new RequireActiveShop()];
$admin    = [new RequireLogin(), new RequireRole('admin')];

// Public
$router->get('/', [HomeController::class, 'index']);
$router->get('/login', [AuthController::class, 'showLogin']);
