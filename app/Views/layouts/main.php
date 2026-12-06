<?php

use App\Core\Auth;
use App\Core\Config;
use App\Core\Request;

$user = Auth::user();
$role = $user['role'] ?? null;
$path = Request::path();
$active = static fn (string $prefix): string => ($path === $prefix || str_starts_with($path, $prefix . '/')) ? ' active' : '';

// Main links per role: [path, label].
$links = match ($role) {
    'customer'   => [['/shops', 'Shops'], ['/documents', 'My files'], ['/orders', 'Orders'], ['/activity', 'Activity'], ['/favorites', 'Favorites']],
    'merchant'   => [['/shop/orders', 'Orders'], ['/shop/services', 'Services'], ['/shop/finishing', 'Finishing'], ['/shop/stock', 'Stock'], ['/shop/staff', 'Staff'], ['/shop/earnings', 'Earnings'], ['/shop/details', 'Shop']],
    'shop_staff' => [['/shop/orders', 'Orders'], ['/shop/stock', 'Stock']],
    'admin'      => [['/admin/customers', 'Customers'], ['/admin/shops', 'Shops'], ['/admin/users', 'Users'], ['/admin/payouts', 'Payouts']],
    default      => [['/shops', 'Shops']],
};
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($title ?? '') !== '' ? $title . ' · ' : '') ?><?= e(Config::get('app.name', 'E-Printing')) ?></title>
  <link rel="stylesheet" href="<?= e(url('/assets/vendor/bootstrap/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
</head>
<body class="<?= $role === 'customer' ? 'has-bottom-nav' : '' ?>">
<header class="ep-header sticky-top">
  <nav class="navbar navbar-expand-md container py-2" aria-label="Main">
    <a class="ep-brand me-3" href="<?= e(url('/')) ?>">E<span>·</span>Printing</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Open menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto gap-1">
        <?php foreach ($links as [$href, $text]): ?>
          <li class="nav-item"><a class="nav-link px-3<?= $active($href) ?>" href="<?= e(url($href)) ?>"><?= e($text) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <ul class="navbar-nav gap-1 align-items-md-center">
        <?php if ($user === null): ?>
          <li class="nav-item"><a class="nav-link px-3<?= $active('/login') ?>" href="<?= e(url('/login')) ?>">Log in</a></li>
          <li class="nav-item"><a class="btn btn-primary px-3" href="<?= e(url('/register')) ?>">Sign up</a></li>
        <?php else: ?>
          <?php if ($role === 'customer'): ?>
            <li class="nav-item"><a class="nav-link px-3<?= $active('/cart') ?>" href="<?= e(url('/cart')) ?>">Cart <?php if ($nav['cart'] > 0): ?><span class="badge rounded-pill bg-primary ep-count"><?= e($nav['cart']) ?></span><?php endif; ?></a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="nav-link px-3<?= $active('/notifications') ?>" href="<?= e(url('/notifications')) ?>">Notifications <?php if ($nav['unread'] > 0): ?><span class="badge rounded-pill bg-danger ep-count"><?= e($nav['unread']) ?></span><?php endif; ?></a></li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle px-3" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><?= e($user['first_name']) ?></a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><span class="dropdown-item-text small text-muted"><?= e(label($role === 'shop_staff' ? 'shop staff' : $role)) ?></span></li>
              <li><a class="dropdown-item" href="<?= e(url('/profile')) ?>">Profile and password</a></li>
              <?php if ($role === 'customer'): ?>
                <li><a class="dropdown-item" href="<?= e(url('/profile/history')) ?>">Account history</a></li>
              <?php elseif ($role === 'merchant'): ?>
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
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </nav>
</header>

<main class="container py-4">
  <?= App\Core\View::capture('partials/flash') ?>
  <?= $content ?>
</main>

<footer class="ep-footer container py-4 text-center">
  E·Printing Services · Order online, pick up at the shop · Prices in ₱ · Philippine time
</footer>

<?php if ($role === 'customer'): ?>
  <nav class="ep-bottom-nav" aria-label="Quick links">
    <a class="<?= trim($active('/shops')) ?>" href="<?= e(url('/shops')) ?>"><span class="dot">⌂</span>Shops</a>
    <a class="<?= trim($active('/documents')) ?>" href="<?= e(url('/documents')) ?>"><span class="dot">▤</span>Files</a>
    <a class="<?= trim($active('/cart')) ?>" href="<?= e(url('/cart')) ?>"><span class="dot">▣</span>Cart<?= $nav['cart'] > 0 ? ' (' . e($nav['cart']) . ')' : '' ?></a>
    <a class="<?= trim($active('/orders')) ?>" href="<?= e(url('/orders')) ?>"><span class="dot">☰</span>Orders</a>
    <a class="<?= trim($active('/notifications')) ?>" href="<?= e(url('/notifications')) ?>"><span class="dot">●</span>Alerts<?= $nav['unread'] > 0 ? ' (' . e($nav['unread']) . ')' : '' ?></a>
  </nav>
<?php endif; ?>

<script src="<?= e(url('/assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(url('/assets/js/app.js')) ?>"></script>
</body>
</html>
