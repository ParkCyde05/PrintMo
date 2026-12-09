<?php
/** @var array $counts */
/** @var array $recent */
/** @var array $week */
/** @var array $low */
$tiles = [
    ['Orders today', $counts['today'], ''],
    ['Printing', $counts['printing'], '/shop/orders?status=printing'],
    ['Awaiting payment', $counts['unpaid'], ''],
    ['Ready for pickup', $counts['ready'], '/shop/orders?status=ready_for_pickup'],
];
$max = max(1, ...array_map(static fn (array $d): int => (int) $d['n'], $week));
?>
<h1 class="h4 fw-bold mb-4">Dashboard</h1>
<div class="row g-3 mb-3">
  <?php foreach ($tiles as [$text, $value, $href]): ?>
    <div class="col-6 col-xl-3">
      <?php if ($href !== ''): ?><a class="card h-100 text-decoration-none text-reset" href="<?= e(url($href)) ?>"><?php else: ?><div class="card h-100"><?php endif; ?>
        <div class="card-body">
          <div class="small text-muted-ep"><?= e($text) ?></div>
          <div class="ep-stat"><?= e($value) ?></div>
        </div>
      <?= $href !== '' ? '</a>' : '</div>' ?>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-xl-8">
    <div class="card h-100">
      <div class="card-body flex-grow-0 d-flex align-items-center justify-content-between">
        <h2 class="h6 fw-bold mb-0">Recent orders</h2>
        <a class="small fw-semibold" href="<?= e(url('/shop/orders?status=all')) ?>">All orders &rarr;</a>
      </div>
      <?php if ($recent === []): ?>
        <div class="card-body pt-0 text-muted-ep">No orders yet.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table mb-0 align-middle">
            <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($recent as $o): ?>
                <tr>
                  <td><a class="fw-semibold" href="<?= e(url('/shop/orders/' . $o['order_id'])) ?>"><?= e($o['order_number']) ?></a></td>
                  <td><?= e($o['first_name'] . ' ' . $o['last_name']) ?></td>
                  <td class="text-nowrap"><?= e($o['item_count']) ?> <?= (int) $o['item_count'] === 1 ? 'item' : 'items' ?> · <?= e(peso($o['total_amount'])) ?></td>
                  <td><span class="badge status-<?= e($o['status']) ?>"><?= e(label($o['status'])) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-xl-4 d-flex flex-column gap-3">
    <div class="card">
      <div class="card-body">
        <h2 class="h6 fw-bold mb-0">Order volume</h2>
        <p class="small text-muted-ep mb-3">Orders placed, last 7 days</p>
        <ol class="ep-bars">
          <?php foreach ($week as $d): $t = strtotime($d['day']); $n = (int) $d['n']; ?>
            <li>
              <span class="visually-hidden"><?= e(date('M j', $t)) ?>: <?= e($n) ?> <?= $n === 1 ? 'order' : 'orders' ?></span>
              <span aria-hidden="true"><?= e($n) ?></span>
              <span class="ep-bar" style="height: <?= e(round(56 * $n / $max)) ?>px" aria-hidden="true"></span>
              <span aria-hidden="true"><?= e(date('d', $t)) ?></span>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>
    <div class="card">
      <div class="card-body">
        <h2 class="h6 fw-bold mb-2">Low stock</h2>
        <?php if ($low === []): ?>
          <p class="small text-muted-ep mb-2">All paper is above its warning level.</p>
        <?php else: ?>
          <ul class="list-unstyled small mb-2">
            <?php foreach ($low as $r): ?>
              <li class="d-flex justify-content-between gap-2 py-1">
                <span class="fw-semibold"><?= e($r['size_name'] . ' ' . $r['type_name']) ?></span>
                <span class="text-nowrap"><?= e(number_format((int) $r['sheets_on_hand'])) ?> sheets left</span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <a class="small fw-semibold" href="<?= e(url('/shop/stock')) ?>">View inventory &rarr;</a>
      </div>
    </div>
  </div>
</div>
