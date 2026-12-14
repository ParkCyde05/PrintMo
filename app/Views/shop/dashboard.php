<?php
/** @var array $counts dashboardCounts(): today, yesterday, pending, confirmed, printing, unpaid, ready */
/** @var array $recent */
/** @var array $week lastWeekForShop(): day, n (orders placed), sales (paid that day), oldest first */
/** @var array $low */
use App\Core\Money;

$perDay = array_map(static fn (array $d): int => (int) $d['n'], $week);
$salesCents = array_map(static fn (array $d): int => Money::toCents((string) $d['sales']), $week);
$weekOrders = array_sum($perDay);
$diff = (int) $counts['today'] - (int) $counts['yesterday'];
$vsYesterday = $diff === 0 ? 'Same as yesterday' : ($diff > 0 ? '+' : '−') . abs($diff) . ' vs yesterday';

// Sparkline points in a 100 x 32 box. Decorative: each tile's text carries the numbers.
$spark = static function (array $values): string {
    $max = max($values) ?: 1;
    $step = 100 / max(1, count($values) - 1);
    $points = [];
    foreach (array_values($values) as $i => $v) {
        $points[] = round($i * $step, 1) . ',' . round(30 - 27 * $v / $max, 1);
    }
    return implode(' ', $points);
};

// [label, value, note, sparkline values or null, link or '']
$tiles = [
    ['Orders today', $counts['today'], $vsYesterday, $perDay, ''],
    ['Paid sales, 7 days', peso(Money::toDecimal(array_sum($salesCents))), peso(Money::toDecimal(end($salesCents))) . ' today', $salesCents, ''],
    ['Awaiting payment', $counts['unpaid'], 'Open orders not paid yet', null, ''],
    ['Ready for pickup', $counts['ready'], 'Waiting for the customer', null, '/shop/orders?status=ready_for_pickup'],
];

// Order volume chart: the axis tops out at an even number so the middle gridline is a whole order.
$peak = max($perDay);
$axisMax = max(2, (int) ceil($peak / 2) * 2);
$peakIndex = $peak > 0 ? array_search($peak, $perDay, true) : -1;

// Open orders by stage, in workflow order: [count key, queue filter, label]
$stages = [['pending', 'pending', 'Waiting to confirm'], ['confirmed', 'confirmed', 'Confirmed'], ['printing', 'printing', 'Printing'], ['ready', 'ready_for_pickup', 'Ready for pickup']];
$open = array_sum(array_map(static fn (array $s): int => (int) $counts[$s[0]], $stages));
?>
<div class="ep-page-head mb-4">
  <div>
    <h1 class="h4 fw-bold mb-1">Dashboard</h1>
    <div class="small text-muted-ep"><?= e(date('l, F j')) ?> · figures as of this page load</div>
  </div>
</div>

<div class="row g-3 mb-3">
  <?php foreach ($tiles as [$text, $value, $note, $series, $href]): ?>
    <div class="col-6 col-xl-3">
      <?php if ($href !== ''): ?><a class="card h-100 text-decoration-none text-reset" href="<?= e(url($href)) ?>"><?php else: ?><div class="card h-100"><?php endif; ?>
        <div class="card-body d-flex flex-column">
          <div class="small text-muted-ep"><?= e($text) ?></div>
          <div class="ep-stat"><?= e($value) ?></div>
          <div class="small text-muted-ep"><?= e($note) ?></div>
          <?php if ($series !== null): $points = $spark($series); ?>
            <svg class="ep-spark mt-auto pt-2" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true" focusable="false">
              <polygon class="ep-spark-area" points="0,32 <?= e($points) ?> 100,32"></polygon>
              <polyline class="ep-spark-line" points="<?= e($points) ?>"></polyline>
            </svg>
          <?php endif; ?>
        </div>
      <?= $href !== '' ? '</a>' : '</div>' ?>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-xl-8">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-4">
          <div>
            <h2 class="h6 fw-bold mb-0">Order volume</h2>
            <p class="small text-muted-ep mb-0">Orders placed per day, last 7 days</p>
          </div>
          <div class="text-end">
            <div class="fs-5 fw-semibold lh-1"><?= e($weekOrders) ?></div>
            <div class="small text-muted-ep">this week</div>
          </div>
        </div>
        <?php /* The bars are for the eye; the table below gives screen readers the same numbers. */ ?>
        <div class="ep-chart" aria-hidden="true">
          <div class="ep-chart-grid">
            <?php foreach ([$axisMax, $axisMax / 2, 0] as $g): ?><span data-v="<?= e($g) ?>"></span><?php endforeach; ?>
          </div>
          <ol class="ep-chart-bars">
            <?php foreach ($week as $i => $d): $t = strtotime($d['day']); $n = $perDay[$i]; $isToday = $i === count($week) - 1; ?>
              <li class="<?= $isToday ? 'today' : '' ?>">
                <span class="ep-chart-bar" style="height: <?= e(round(100 * $n / $axisMax, 1)) ?>%">
                  <?php if ($isToday || $i === $peakIndex): ?><b><?= e($n) ?></b><?php endif; ?>
                  <span class="ep-chart-tip"><?= e(date('D, M j', $t)) ?> · <?= e($n) ?> <?= $n === 1 ? 'order' : 'orders' ?> · <?= e(peso(Money::toDecimal($salesCents[$i]))) ?> paid</span>
                </span>
                <span class="ep-chart-x"><?= $isToday ? 'Today' : e(date('D', $t)) ?></span>
              </li>
            <?php endforeach; ?>
          </ol>
        </div>
        <table class="visually-hidden">
          <caption>Orders placed and paid sales per day, last 7 days</caption>
          <thead><tr><th scope="col">Day</th><th scope="col">Orders placed</th><th scope="col">Paid sales</th></tr></thead>
          <tbody>
            <?php foreach ($week as $i => $d): ?>
              <tr><th scope="row"><?= e(date('l, M j', strtotime($d['day']))) ?></th><td><?= e($perDay[$i]) ?></td><td><?= e(peso(Money::toDecimal($salesCents[$i]))) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="card h-100">
      <div class="card-body">
        <h2 class="h6 fw-bold mb-0">Open orders</h2>
        <p class="small text-muted-ep mb-2">By stage, right now</p>
        <div class="ep-stat mb-3"><?= e($open) ?></div>
        <div class="ep-stack mb-3" aria-hidden="true">
          <?php foreach ($stages as $i => [$key]): if ((int) $counts[$key] > 0): ?>
            <span class="s-<?= $i ?>" style="flex-grow: <?= e((int) $counts[$key]) ?>"></span>
          <?php endif; endforeach; ?>
        </div>
        <ul class="list-unstyled small mb-0 ep-legend">
          <?php foreach ($stages as $i => [$key, $status, $text]): ?>
            <li>
              <span class="ep-key s-<?= $i ?>" aria-hidden="true"></span>
              <a href="<?= e(url('/shop/orders?status=' . $status)) ?>"><?= e($text) ?></a>
              <span class="ms-auto fw-semibold"><?= e($counts[$key]) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>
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
                  <td><a class="fw-semibold row-link" href="<?= e(url('/shop/orders/' . $o['order_id'])) ?>"><?= e($o['order_number']) ?></a></td>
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

  <div class="col-xl-4">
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
