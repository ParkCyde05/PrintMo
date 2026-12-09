<?php
/** @var array $counts */
/** @var string $status */
/** @var array $orders */
$filters = ['active' => 'Open', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'printing' => 'Printing', 'ready_for_pickup' => 'Ready for pickup',
            'completed' => 'Completed', 'cancelled' => 'Cancelled', 'unclaimed' => 'Unclaimed', 'all' => 'All'];
$open = array_sum(array_intersect_key($counts, array_flip(App\Models\Orders::ACTIVE)));
?>
<h1 class="h4 fw-bold mb-3">Order queue</h1>
<nav class="ep-tabs mb-4" aria-label="Filter by status">
  <?php foreach ($filters as $key => $text): $n = $key === 'active' ? $open : ($counts[$key] ?? null); $on = $status === $key || ($key === 'all' && $status === ''); ?>
    <a class="<?= $on ? 'active' : '' ?>" href="<?= e(url('/shop/orders?status=' . $key)) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e($text) ?><?= $n ? ' · ' . e($n) : '' ?></a>
  <?php endforeach; ?>
</nav>
<?php if ($orders === []): ?>
  <div class="card"><div class="card-body text-muted-ep">No orders here.</div></div>
<?php else: ?>
  <div class="card">
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th>Items</th><th class="text-end">Total</th><th>Status</th><th>Payment</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><a class="fw-semibold" href="<?= e(url('/shop/orders/' . $o['order_id'])) ?>"><?= e($o['order_number']) ?></a></td>
              <td><?= e($o['first_name'] . ' ' . $o['last_name']) ?></td>
              <td class="text-nowrap small"><?= e(when($o['created_at'])) ?></td>
              <td>
                <?= e($o['item_count']) ?>
                <?php if ($o['status'] === 'pending' && (int) $o['unverified_items'] > 0): ?><span class="badge status-pending">check pages</span><?php endif; ?>
              </td>
              <td class="text-end text-nowrap"><?= e(peso($o['total_amount'])) ?></td>
              <td>
                <span class="badge status-<?= e($o['status']) ?>"><?= e(label($o['status'])) ?></span>
                <?php if ($o['status'] === 'ready_for_pickup'): ?><div class="small text-muted-ep">by <?= e(when($o['pickup_deadline'])) ?></div><?php endif; ?>
              </td>
              <td><span class="badge status-<?= e($o['payment_status']) ?>"><?= e(label($o['payment_status'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
