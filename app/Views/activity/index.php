<?php
/** @var array $frequent */
/** @var array $recentFiles */
/** @var array $transactions */
/** @var array $months */
?>
<h1 class="h4 fw-bold mb-4">Activity</h1>
<div class="row g-4 mb-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header">Frequently ordered</div>
      <?php if ($frequent === []): ?>
        <div class="card-body small text-muted-ep">Services you order in 2 or more completed orders show up here.</div>
      <?php else: ?>
        <ul class="list-group list-group-flush">
          <?php foreach ($frequent as $f): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
              <div class="small">
                <div class="fw-semibold"><?= (int) $f['is_favorite'] === 1 ? '<span aria-label="Favorite">♥</span> ' : '' ?><?= e($f['service_name']) ?></div>
                <?= e($f['shop_name']) ?> · <?= e($f['times_ordered']) ?> orders · <?= e($f['total_copies']) ?> copies · last <?= e(when($f['last_ordered'])) ?>
              </div>
              <a class="btn btn-sm btn-primary" href="<?= e(url('/services/' . $f['service_id'])) ?>">Order</a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between"><span>Recently uploaded</span><a class="small" href="<?= e(url('/documents')) ?>">All files</a></div>
      <?php if ($recentFiles === []): ?>
        <div class="card-body small text-muted-ep">No files yet.</div>
      <?php else: ?>
        <ul class="list-group list-group-flush small">
          <?php foreach ($recentFiles as $d): ?>
            <li class="list-group-item d-flex justify-content-between gap-2">
              <span class="text-truncate"><?= e($d['original_name']) ?></span>
              <span class="text-muted-ep text-nowrap"><?= e(when($d['uploaded_at'])) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header">Transaction history</div>
  <div class="table-responsive">
    <table class="table mb-0 align-middle small">
      <thead><tr><th>Order</th><th>Shop</th><th>Placed</th><th>Items</th><th>Pages</th><th class="text-end">Subtotal</th><th class="text-end">Discount</th><th class="text-end">Total</th><th>Status</th><th>Payment</th></tr></thead>
      <tbody>
        <?php foreach ($transactions as $t): ?>
          <tr>
            <td><a class="row-link" href="<?= e(url('/orders/' . $t['order_id'])) ?>"><?= e($t['order_number']) ?></a></td>
            <td><?= e($t['shop_name']) ?></td>
            <td class="text-nowrap"><?= e(when($t['created_at'])) ?></td>
            <td><?= e($t['item_count']) ?></td>
            <td><?= e($t['printed_pages']) ?></td>
            <td class="text-end"><?= e(peso($t['subtotal'])) ?></td>
            <td class="text-end">− <?= e(peso($t['discount_amount'])) ?></td>
            <td class="text-end fw-semibold"><?= e(peso($t['total_amount'])) ?><?= (float) $t['gcash_fee_amount'] > 0 ? '<div class="text-muted-ep fw-normal">incl. GCash fee ' . e(peso($t['gcash_fee_amount'])) . '</div>' : '' ?></td>
            <td><span class="badge status-<?= e($t['status']) ?>"><?= e(label($t['status'])) ?></span></td>
            <td><span class="badge status-<?= e($t['payment_status']) ?>"><?= e(label($t['payment_status'])) ?></span><?= $t['paid_at'] ? '<div class="text-muted-ep">' . e(paid_by($t) . ' · ' . when($t['paid_at'])) . '</div>' : '' ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($transactions === []): ?>
          <tr><td colspan="10" class="text-muted-ep">No orders yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header">Paid per month</div>
  <div class="table-responsive">
    <table class="table mb-0 align-middle small">
      <thead><tr><th>Month</th><th>Paid orders</th><th class="text-end">Amount paid</th><th class="text-end">Average order</th><th class="text-end">All-time average</th></tr></thead>
      <tbody>
        <?php foreach ($months as $m): ?>
          <tr>
            <td><?= e(date('F Y', strtotime($m['month'] . '-01'))) ?></td>
            <td><?= e($m['paid_orders']) ?></td>
            <td class="text-end"><?= e(peso($m['amount_paid'])) ?></td>
            <td class="text-end"><?= e(peso($m['average_order'])) ?></td>
            <td class="text-end text-muted-ep"><?= e(peso($m['average_order_all_time'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($months === []): ?>
          <tr><td colspan="5" class="text-muted-ep">No paid orders yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
