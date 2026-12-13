<?php
/** @var string|null $title */
/** @var array $nav */
/** @var string $content */

use App\Core\Auth;
use App\Core\Config;
use App\Core\Request;

$user = Auth::user();
$role = $user['role'] ?? null;
$path = Request::path();
$isActive = static fn (string $prefix): bool => $path === $prefix || str_starts_with($path, $prefix . '/');
$active = static fn (string $prefix): string => $isActive($prefix) ? ' active' : '';
$current = static fn (string $prefix): string => $isActive($prefix) ? ' aria-current="page"' : '';
$pageTitle = $title ?? '';

// Sidebar links per role (Figma "Style 2 · Pro" app shell): [path, label, icon, badge count].
$bell = ['/notifications', 'Notifications', 'bell', $nav['unread']];
$links = match ($role) {
    'merchant'   => [['/shop/dashboard', 'Dashboard', 'home', 0], ['/shop/orders', 'Order queue', 'list', 0], ['/shop/services', 'Services & pricing', 'store', 0],
                     ['/shop/finishing', 'Finishing', 'layers', 0], ['/shop/stock', 'Inventory', 'package', 0], ['/shop/staff', 'Staff', 'users', 0],
                     ['/shop/earnings', 'Earnings', 'chart', 0], ['/shop/details', 'Shop settings', 'settings', 0], ['/messages', 'Message the admin', 'chat', 0], $bell],
    'shop_staff' => [['/shop/dashboard', 'Dashboard', 'home', 0], ['/shop/orders', 'Order queue', 'list', 0], ['/shop/stock', 'Inventory', 'package', 0], $bell],
    'admin'      => [['/admin/overview', 'Overview', 'home', 0], ['/admin/customers', 'Verifications', 'shield', 0], ['/admin/users', 'Users', 'users', 0],
                     ['/admin/shops', 'Shops', 'store', 0], ['/admin/reports', 'Reports', 'chart', 0], ['/admin/payouts', 'Payouts', 'package', 0],
                     ['/admin/messages', 'Messages', 'chat', 0], $bell],
    default      => [],
};
$section = match ($role) {
    'merchant', 'shop_staff' => 'Merchant workspace',
    'admin' => 'Admin',
    default => '',
};
$roleName = match ($role) {
    'merchant' => 'Shop owner',
    'shop_staff' => 'Shop staff',
    default => label((string) $role),
};
// First breadcrumb: the shop name on shop pages, otherwise the app or "Admin".
$crumbRoot = in_array($role, ['merchant', 'shop_staff'], true) ? (Auth::shop()['shop_name'] ?? 'Shop') : ($role === 'admin' ? 'Admin' : 'PrintMo');
$initials = $user === null ? '' : mb_strtoupper(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1));
// Dark mode switch; app.js shows it and keeps aria-pressed in step (hidden without JavaScript, where it could do nothing).
$themeButton = '<button type="button" class="ep-theme-btn" data-ep-theme aria-pressed="false" title="Dark mode" hidden>'
    . '<span class="ep-ico i-moon" aria-hidden="true"></span><span class="visually-hidden">Dark mode</span></button>';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle !== '' ? $pageTitle . ' · ' : '') ?><?= e(Config::get('app.name', 'PrintMo')) ?></title>
  <link rel="icon" type="image/png" href="<?= e(url('/assets/icons/logo.png')) ?>">
  <link rel="stylesheet" href="<?= e(url('/assets/vendor/bootstrap/bootstrap.min.css')) ?>">
  <?php /* ?v= changes with the file, so browsers fetch our CSS and JS again after every change. */ ?>
  <link rel="stylesheet" href="<?= e(url('/assets/css/app.css') . '?v=' . filemtime(BASE_PATH . '/public/assets/css/app.css')) ?>">
  <script>
    // Light or dark before the first paint, so a dark page never flashes white: the saved choice, else the device setting.
    try { document.documentElement.dataset.bsTheme = localStorage.getItem('ep-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); } catch (e) {}
  </script>
</head>
<body class="role-<?= e($role ?? 'guest') ?><?= $role === 'customer' ? ' has-bottom-nav' : '' ?><?= $role === 'admin' ? ' ep-glass' : '' ?> <?= e($bodyClass ?? '') ?>">
<?php if (str_contains($bodyClass ?? '', 'ep-portal')): ?>
  <?php /* Sign-in pages hide the top bar, so their dark mode switch sits in the top-left corner. */ ?>
  <div class="ep-corner"><?= $themeButton ?></div>
<?php endif; ?>
<?php if ($user === null || $role === 'customer'): ?>
  <?php /* Guests and customers get a top bar (Figma "Customer" frames); shop and admin roles get the sidebar below. */ ?>
  <header class="ep-topbar">
    <a class="ep-brand" href="<?= e(url('/')) ?>"><img class="ep-logo" src="<?= e(url('/assets/icons/logo.png')) ?>" alt="" width="30" height="30"><span>Print<span class="ep-brand-mo">Mo</span></span></a>
    <?php if ($user !== null): ?>
      <form class="ep-search d-none d-md-block" role="search" method="get" action="<?= e(url('/shops')) ?>">
        <span class="ep-ico i-search" aria-hidden="true"></span>
        <input class="form-control" type="search" name="q" placeholder="Search shops or services" aria-label="Search shops or services" maxlength="100">
      </form>
    <?php endif; ?>
    <nav class="ms-auto d-flex align-items-center gap-1" aria-label="Main">
      <?= $themeButton ?>
      <?php if ($user === null): ?>
        <a class="ep-toplink<?= $active('/shops') ?>" href="<?= e(url('/shops')) ?>"<?= $current('/shops') ?>>Shops</a>
        <a class="ep-toplink<?= $active('/login') ?>" href="<?= e(url('/login')) ?>"<?= $current('/login') ?>>Log in</a>
        <a class="btn btn-primary btn-sm ms-1" href="<?= e(url('/register')) ?>">Sign up</a>
      <?php else: ?>
        <?php /* Below lg the bottom nav carries these links and the cart. */ ?>
        <a class="ep-toplink d-none d-lg-inline-block<?= $active('/shops') ?>" href="<?= e(url('/shops')) ?>"<?= $current('/shops') ?>>Shops</a>
        <a class="ep-toplink d-none d-lg-inline-block<?= $active('/orders') ?>" href="<?= e(url('/orders')) ?>"<?= $current('/orders') ?>>My orders</a>
        <a class="ep-toplink d-none d-lg-inline-block<?= $active('/notifications') ?>" href="<?= e(url('/notifications')) ?>"<?= $current('/notifications') ?>>Notifications<?php if ($nav['unread'] > 0): ?> <span class="ep-side-count"><?= e($nav['unread']) ?><span class="visually-hidden"> new</span></span><?php endif; ?></a>
        <a class="btn btn-dark ep-cart d-none d-lg-inline-block ms-1" href="<?= e(url('/cart')) ?>"<?= $current('/cart') ?>>Cart<?= $nav['cart'] > 0 ? ' · ' . e($nav['cart']) : '' ?></a>
        <div class="dropdown ms-2">
          <button type="button" class="ep-avatar-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
            <span class="ep-avatar" aria-hidden="true"><?= e($initials) ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><span class="dropdown-item-text"><strong><?= e($user['first_name'] . ' ' . $user['last_name']) ?></strong></span></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= e(url('/documents')) ?>">My files</a></li>
            <li><a class="dropdown-item" href="<?= e(url('/favorites')) ?>">Favorites</a></li>
            <li><a class="dropdown-item" href="<?= e(url('/activity')) ?>">Activity</a></li>
            <li><a class="dropdown-item" href="<?= e(url('/profile')) ?>">Profile and password</a></li>
            <li><a class="dropdown-item" href="<?= e(url('/profile/history')) ?>">Account history</a></li>
            <li><a class="dropdown-item" href="<?= e(url('/messages')) ?>">Message the admin</a></li>
            <li><hr class="dropdown-divider"></li>
            <li>
              <form method="post" action="<?= e(url('/logout')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="dropdown-item">Log out</button>
              </form>
            </li>
          </ul>
        </div>
      <?php endif; ?>
    </nav>
  </header>
  <main class="ep-main ep-main-guest">
    <?= App\Core\View::capture('partials/flash') ?>
    <?= $content ?>
  </main>
  <footer class="ep-footer">PrintMo · Order online, pick up at the shop · Prices in ₱ · Philippine time · <a href="<?= e(url('/terms')) ?>">Terms</a> · <a href="<?= e(url('/privacy')) ?>">Privacy</a></footer>
  <?php if ($role === 'customer'): ?>
    <nav class="ep-bottom-nav" aria-label="Quick links">
      <a class="<?= trim($active('/shops')) ?>" href="<?= e(url('/shops')) ?>"><span class="ep-ico i-store" aria-hidden="true"></span>Shops</a>
      <a class="<?= trim($active('/documents')) ?>" href="<?= e(url('/documents')) ?>"><span class="ep-ico i-upload" aria-hidden="true"></span>Files</a>
      <a class="<?= trim($active('/cart')) ?>" href="<?= e(url('/cart')) ?>"><span class="ep-ico i-cart" aria-hidden="true"></span>Cart<?= $nav['cart'] > 0 ? ' (' . e($nav['cart']) . ')' : '' ?></a>
      <a class="<?= trim($active('/orders')) ?>" href="<?= e(url('/orders')) ?>"><span class="ep-ico i-list" aria-hidden="true"></span>Orders</a>
      <a class="<?= trim($active('/notifications')) ?>" href="<?= e(url('/notifications')) ?>"><span class="ep-ico i-bell" aria-hidden="true"></span>Alerts<?= $nav['unread'] > 0 ? ' (' . e($nav['unread']) . ')' : '' ?></a>
    </nav>
  <?php endif; ?>
<?php else: ?>
  <aside class="ep-sidebar offcanvas-lg offcanvas-start" id="epSidebar" tabindex="-1" aria-label="Main menu">
    <div class="ep-side">
      <div class="d-flex align-items-center justify-content-between">
        <a class="ep-brand" href="<?= e(url('/')) ?>"><img class="ep-logo" src="<?= e(url('/assets/icons/logo.png')) ?>" alt="" width="30" height="30"><span>Print<span class="ep-brand-mo">Mo</span></span></a>
        <div class="d-flex align-items-center gap-2">
          <?= $themeButton ?>
          <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#epSidebar" aria-label="Close menu"></button>
        </div>
      </div>
      <div class="ep-side-label"><?= e($section) ?></div>
      <nav class="ep-side-nav" aria-label="Main">
        <?php foreach ($links as [$href, $text, $icon, $count]): ?>
          <a class="ep-side-link<?= $active($href) ?>" href="<?= e(url($href)) ?>"<?= $current($href) ?>>
            <span class="ep-ico i-<?= e($icon) ?>" aria-hidden="true"></span><?= e($text) ?>
            <?php if ($count > 0): ?><span class="ep-side-count"><?= e($count) ?><span class="visually-hidden"> new</span></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
      <div class="ep-side-user dropup">
        <button type="button" data-bs-toggle="dropdown" aria-expanded="false">
          <span class="ep-avatar" aria-hidden="true"><?= e($initials) ?></span>
          <span class="text-truncate"><strong><?= e($user['first_name'] . ' ' . $user['last_name']) ?></strong><small><?= e($roleName) ?></small></span>
        </button>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="<?= e(url('/profile')) ?>">Profile and password</a></li>
          <?php if ($role === 'merchant'): ?>
            <li><a class="dropdown-item" href="<?= e(url('/shop/hours')) ?>">Opening hours</a></li>
            <li><a class="dropdown-item" href="<?= e(url('/shop/transactions')) ?>">Transactions</a></li>
          <?php endif; ?>
          <li><hr class="dropdown-divider"></li>
          <li>
            <form method="post" action="<?= e(url('/logout')) ?>">
              <?= csrf_field() ?>
              <button type="submit" class="dropdown-item">Log out</button>
            </form>
          </li>
        </ul>
      </div>
    </div>
  </aside>

  <div class="ep-shell">
    <header class="ep-topbar">
      <button type="button" class="ep-menu-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#epSidebar" aria-controls="epSidebar" aria-label="Open menu">
        <span class="ep-ico i-list" aria-hidden="true"></span>
      </button>
      <nav class="ep-crumbs" aria-label="Breadcrumb">
        <?php if ($pageTitle !== ''): ?>
          <span class="text-truncate"><?= e($crumbRoot) ?></span><span aria-hidden="true">/</span><strong aria-current="page"><?= e($pageTitle) ?></strong>
        <?php else: ?>
          <strong aria-current="page"><?= e($crumbRoot) ?></strong>
        <?php endif; ?>
      </nav>
    </header>
    <main class="ep-main">
      <?= App\Core\View::capture('partials/flash') ?>
      <?= $content ?>
    </main>
    <footer class="ep-footer">PrintMo · Order online, pick up at the shop · Prices in ₱ · Philippine time · <a href="<?= e(url('/terms')) ?>">Terms</a> · <a href="<?= e(url('/privacy')) ?>">Privacy</a></footer>
  </div>
<?php endif; ?>
<p class="visually-hidden" role="status" id="ep-loading"></p>

<script src="<?= e(url('/assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(url('/assets/js/app.js') . '?v=' . filemtime(BASE_PATH . '/public/assets/js/app.js')) ?>"></script>
</body>
</html>
