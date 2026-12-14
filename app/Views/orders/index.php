<?php
/** @var string $status */
/** @var array $orders */
$filters = ['active' => 'In progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'unclaimed' => 'Unclaimed', 'all' => 'All']; ?>
<div class="ep-page-head mb-3">
  <h1 class="h4 fw-bold mb-0">My orders</h1>
  <a class="btn btn-primary" href="<?= e(url('/documents')) ?>"><span class="ep-ico i-upload" aria-hidden="true"></span>New print job</a>
</div>
<nav class="ep-tabs mb-4" aria-label="Filter by status">
  <?php foreach ($filters as $key => $text): $on = $status === $key || ($key === 'all' && $status === ''); ?>
    <a class="<?= $on ? 'active' : '' ?>" href="<?= e(url('/orders?status=' . $key)) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e($text) ?></a>
  <?php endforeach; ?>
</nav>
<?php if ($orders === []): ?>
  <div class="card"><div class="card-body">
    <p class="mb-2 text-muted-ep">No orders here.</p>
    <a class="btn btn-primary btn-sm" href="<?= e(url('/shops')) ?>">Find a shop</a>
  </div></div>
<?php else: ?>
  <div class="card">
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead><tr><th>Order</th><th>Shop</th><th>Placed</th><th>Items</th><th class="text-end">Total</th><th>Status</th><th>Payment</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><a class="fw-semibold row-link" href="<?= e(url('/orders/' . $o['order_id'])) ?>"><?= e($o['order_number']) ?></a></td>
              <td><?= e($o['shop_name']) ?></td>
              <td class="text-nowrap small"><?= e(when($o['created_at'])) ?></td>
              <td><?= e($o['item_count']) ?></td>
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
