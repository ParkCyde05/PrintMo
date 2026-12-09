<?php
/** @var array $counts */
$n = static fn (string $key): string => (string) ($counts[$key] ?? '0');
$tiles = [
    ['Customers waiting for verification', $n('customers_waiting'), '', '/admin/customers'],
    ['Shops waiting for review', $n('shops_waiting'), '', '/admin/shops'],
    ['Payout requests to pay', $n('payouts_requested'), peso($n('payouts_requested_amount')) . ' in total', '/admin/payouts'],
    ['Active accounts', $n('active_accounts'), '', '/admin/users'],
    ['Open orders', $n('open_orders'), 'Pending, confirmed, printing or ready', ''],
];
?>
<h1 class="h4 fw-bold mb-4">Overview</h1>
<div class="row g-3">
  <?php foreach ($tiles as [$text, $value, $note, $href]): ?>
    <div class="col-sm-6 col-xl-4">
      <?php if ($href !== ''): ?><a class="card h-100 text-decoration-none text-reset" href="<?= e(url($href)) ?>"><?php else: ?><div class="card h-100"><?php endif; ?>
        <div class="card-body">
          <div class="small text-muted-ep"><?= e($text) ?></div>
          <div class="ep-stat"><?= e($value) ?></div>
          <?php if ($note !== ''): ?><div class="small text-muted-ep"><?= e($note) ?></div><?php endif; ?>
        </div>
      <?= $href !== '' ? '</a>' : '</div>' ?>
    </div>
  <?php endforeach; ?>
</div>
