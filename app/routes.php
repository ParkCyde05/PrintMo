<?php

declare(strict_types=1);

// Every route of the app (design section 4). $router comes from public/index.php.
// Middleware lists: who may open the route. POST routes are CSRF-checked in index.php.

use App\Controllers\Admin;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\Merchant;
use App\Controllers\ProfileController;
use App\Controllers\ShopRegistrationController;
use App\Controllers\VerificationFileController;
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
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/reset-password', [AuthController::class, 'showReset']);
$router->post('/reset-password', [AuthController::class, 'reset']);

// Every logged-in role: profile, password, verification photos
$router->get('/profile', [ProfileController::class, 'show'], $loggedIn);
$router->post('/profile', [ProfileController::class, 'update'], $loggedIn);
$router->post('/profile/password', [ProfileController::class, 'password'], $loggedIn);
$router->get('/files/verification/{id}', [VerificationFileController::class, 'show'], $loggedIn);

// Customer: account (Module 1)
$router->post('/profile/school-id', [ProfileController::class, 'schoolId'], $customer);
$router->get('/profile/history', [ProfileController::class, 'history'], $loggedIn);

// Shops (Module 4)
$router->get('/shop-register', [ShopRegistrationController::class, 'show']);
$router->post('/shop-register', [ShopRegistrationController::class, 'store']);
$shopAccount = [new RequireLogin(), new RequireRole('merchant', 'shop_staff')];
$router->get('/shop/status', [Merchant\ShopController::class, 'status'], $shopAccount);
$router->post('/shop/resubmit', [Merchant\ShopController::class, 'resubmit'], $shopAccount);
$router->get('/shop/details', [Merchant\ShopController::class, 'details'], $merchant);
$router->post('/shop/details', [Merchant\ShopController::class, 'updateDetails'], $merchant);
$router->get('/shop/hours', [Merchant\ShopController::class, 'hours'], $merchant);
$router->post('/shop/hours', [Merchant\ShopController::class, 'saveHours'], $merchant);
$router->get('/shop/staff', [Merchant\StaffController::class, 'index'], $merchant);
$router->post('/shop/staff', [Merchant\StaffController::class, 'store'], $merchant);
$router->post('/shop/staff/{id}/toggle', [Merchant\StaffController::class, 'toggle'], $merchant);

// Admin (Modules 1 and 4 need an approver)
$router->get('/admin/shops', [Admin\ShopController::class, 'index'], $admin);
$router->post('/admin/shops/{id}/verify', [Admin\ShopController::class, 'verify'], $admin);
$router->post('/admin/shops/{id}/reject', [Admin\ShopController::class, 'reject'], $admin);
$router->post('/admin/shops/{id}/toggle', [Admin\ShopController::class, 'toggle'], $admin);
$router->get('/admin/customers', [Admin\CustomerController::class, 'index'], $admin);
$router->post('/admin/customers/{id}/verify', [Admin\CustomerController::class, 'verify'], $admin);
$router->post('/admin/customers/{id}/reject', [Admin\CustomerController::class, 'reject'], $admin);
$router->get('/admin/users', [Admin\UserController::class, 'index'], $admin);
$router->post('/admin/users/{id}/toggle', [Admin\UserController::class, 'toggle'], $admin);
$router->post('/admin/users/{id}/reset-link', [Admin\UserController::class, 'resetLink'], $admin);
