<?php

declare(strict_types=1);

// Every route of the app (design section 4). $router comes from public/index.php.
// Middleware lists: who may open the route. POST routes are CSRF-checked in index.php.

use App\Controllers\ActivityController;
use App\Controllers\Admin;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\CatalogController;
use App\Controllers\CheckoutController;
use App\Controllers\DocumentController;
use App\Controllers\FavoriteController;
use App\Controllers\HomeController;
use App\Controllers\MessageController;
use App\Controllers\Merchant;
use App\Controllers\NotificationController;
use App\Controllers\OrderController;
use App\Controllers\PaymentProofController;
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
$router->get('/terms', [HomeController::class, 'terms']);
$router->get('/privacy', [HomeController::class, 'privacy']);
$router->get('/login', [AuthController::class, 'showLogin']);$router->post('/login', [AuthController::class, 'login']);
$router->get('/login/customer', [AuthController::class, 'showCustomerLogin']);
$router->get('/login/merchant', [AuthController::class, 'showMerchantLogin']);
$router->get('/admin/login', [AuthController::class, 'showAdminLogin']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/forgot-password', [AuthController::class, 'showForgot']);
$router->post('/forgot-password', [AuthController::class, 'forgot']);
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

// Notifications (Module 3), every role
$router->get('/notifications', [NotificationController::class, 'index'], $loggedIn);
$router->post('/notifications/read-all', [NotificationController::class, 'readAll'], $loggedIn);
$router->post('/notifications/{id}/read', [NotificationController::class, 'read'], $loggedIn);

// Messages with the admins: customers and merchants (even before the shop is verified)
$writesToAdmin = [new RequireLogin(), new RequireRole('customer', 'merchant')];
$router->get('/messages', [MessageController::class, 'index'], $writesToAdmin);
$router->post('/messages', [MessageController::class, 'send'], $writesToAdmin);

// Activity and history (Module 2)
$router->get('/activity', [ActivityController::class, 'index'], $customer);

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

// Catalog (Module 5): merchant side
$router->get('/shop/services', [Merchant\ServiceController::class, 'index'], $merchant);
$router->post('/shop/services', [Merchant\ServiceController::class, 'store'], $merchant);
$router->get('/shop/services/{id}', [Merchant\ServiceController::class, 'show'], $merchant);
$router->post('/shop/services/{id}', [Merchant\ServiceController::class, 'update'], $merchant);
$router->post('/shop/services/{id}/prices', [Merchant\ServiceController::class, 'addPrice'], $merchant);
$router->post('/shop/prices/{id}', [Merchant\ServiceController::class, 'updatePrice'], $merchant);
$router->get('/shop/finishing', [Merchant\FinishingController::class, 'index'], $merchant);
$router->post('/shop/finishing', [Merchant\FinishingController::class, 'store'], $merchant);
$router->post('/shop/finishing/{id}', [Merchant\FinishingController::class, 'update'], $merchant);
$router->get('/shop/stock', [Merchant\StockController::class, 'index'], $shop);
$router->post('/shop/stock/adjust', [Merchant\StockController::class, 'adjust'], $merchant);
$router->post('/shop/stock/threshold', [Merchant\StockController::class, 'threshold'], $merchant);

// Merchant money (M4-11)
$router->get('/shop/transactions', [Merchant\EarningsController::class, 'transactions'], $merchant);
$router->get('/shop/earnings', [Merchant\EarningsController::class, 'index'], $merchant);
$router->post('/shop/payouts', [Merchant\EarningsController::class, 'requestPayout'], $merchant);

// Catalog: customer side (guests may browse too)
$router->get('/shops', [CatalogController::class, 'shops']);
$router->get('/shops/{id}', [CatalogController::class, 'shop']);
$router->get('/favorites', [FavoriteController::class, 'index'], $customer);
$router->post('/favorites/{id}', [FavoriteController::class, 'toggle'], $customer);

// Files (Module 7)
$router->get('/documents', [DocumentController::class, 'index'], $customer);
$router->post('/documents', [DocumentController::class, 'upload'], $customer);
$router->get('/documents/{id}', [DocumentController::class, 'show'], $customer);
$router->post('/documents/{id}/pages', [DocumentController::class, 'pages'], $customer);
$router->post('/documents/{id}/replace', [DocumentController::class, 'replace'], $customer);
$router->post('/documents/{id}/delete', [DocumentController::class, 'delete'], $customer);
$router->get('/files/documents/{id}', [DocumentController::class, 'file'], $loggedIn);

// Cart (Module 8)
$router->get('/services/{id}', [CartController::class, 'configure'], $customer);
$router->get('/cart', [CartController::class, 'index'], $customer);
$router->post('/cart/items', [CartController::class, 'add'], $customer);
$router->post('/cart/items/{id}', [CartController::class, 'update'], $customer);
$router->post('/cart/items/{id}/file', [CartController::class, 'file'], $customer);
$router->post('/cart/items/{id}/delete', [CartController::class, 'delete'], $customer);
$router->post('/cart/clear', [CartController::class, 'clear'], $customer);

// Checkout and orders (Module 10): customer side
$router->get('/checkout', [CheckoutController::class, 'show'], $customer);
$router->post('/checkout', [CheckoutController::class, 'place'], $customer);
$router->get('/orders', [OrderController::class, 'index'], $customer);
$router->get('/orders/{id}', [OrderController::class, 'show'], $customer);
$router->post('/orders/{id}/cancel', [OrderController::class, 'cancel'], $customer);
$router->post('/orders/{id}/reorder', [OrderController::class, 'reorder'], $customer);
$router->post('/orders/{id}/rating', [OrderController::class, 'rate'], $customer);
$router->post('/orders/{id}/messages', [OrderController::class, 'message'], $customer);
$router->post('/orders/{id}/payment-proof', [PaymentProofController::class, 'upload'], $customer);
$router->get('/files/payment-proof/{id}', [PaymentProofController::class, 'show'], $loggedIn);

// Orders: shop side (merchant and staff)
$router->get('/shop/dashboard', [Merchant\OrderController::class, 'dashboard'], $shop);
$router->get('/shop/orders', [Merchant\OrderController::class, 'index'], $shop);
$router->get('/shop/orders/{id}', [Merchant\OrderController::class, 'show'], $shop);
$router->post('/shop/orders/{id}/status', [Merchant\OrderController::class, 'status'], $shop);
$router->post('/shop/orders/{id}/cancel', [Merchant\OrderController::class, 'cancel'], $shop);
$router->post('/shop/orders/{id}/payment', [Merchant\OrderController::class, 'payment'], $shop);
$router->post('/shop/orders/{id}/messages', [Merchant\OrderController::class, 'message'], $shop);
$router->post('/shop/order-items/{id}/pages', [Merchant\OrderController::class, 'pages'], $shop);

// Admin (Modules 1 and 4 need an approver)
$router->get('/admin/overview', [Admin\ReportController::class, 'overview'], $admin);
$router->get('/admin/reports', [Admin\ReportController::class, 'index'], $admin);
$router->get('/admin/shops', [Admin\ShopController::class, 'index'], $admin);
$router->post('/admin/shops/{id}/verify', [Admin\ShopController::class, 'verify'], $admin);
$router->post('/admin/shops/{id}/reject', [Admin\ShopController::class, 'reject'], $admin);
$router->post('/admin/shops/{id}/toggle', [Admin\ShopController::class, 'toggle'], $admin);
$router->get('/admin/customers', [Admin\CustomerController::class, 'index'], $admin);
$router->post('/admin/customers/{id}/verify', [Admin\CustomerController::class, 'verify'], $admin);
$router->post('/admin/customers/{id}/reject', [Admin\CustomerController::class, 'reject'], $admin);
$router->get('/admin/users', [Admin\UserController::class, 'index'], $admin);
$router->post('/admin/users/{id}/toggle', [Admin\UserController::class, 'toggle'], $admin);
$router->post('/admin/users/{id}/reset-code', [Admin\UserController::class, 'resetCode'], $admin);
$router->get('/admin/payouts', [Admin\PayoutController::class, 'index'], $admin);
$router->post('/admin/payouts/{id}/paid', [Admin\PayoutController::class, 'paid'], $admin);
$router->get('/admin/messages', [Admin\MessageController::class, 'index'], $admin);
$router->get('/admin/messages/{id}', [Admin\MessageController::class, 'show'], $admin);
$router->post('/admin/messages/{id}', [Admin\MessageController::class, 'reply'], $admin);
