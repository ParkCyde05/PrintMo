<?php
/** @var array $transactions */
?>
<h1 class="h4 fw-bold mb-4">Transactions</h1>
<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle small">
      <thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th class="text-end">Subtotal</th><th class="text-end">Discount</th><th class="text-end">Total</th><th class="text-end">Commission</th><th>Status</th><th>Payment</th></tr></thead>
      <tbody>
        <?php foreach ($transactions as $t): ?>
          <tr>
            <td><a class="row-link" href="<?= e(url('/shop/orders/' . $t['order_id'])) ?>"><?= e($t['order_number']) ?></a></td>
            <td><?= e($t['first_name'] . ' ' . $t['last_name']) ?></td>
            <td class="text-nowrap"><?= e(when($t['created_at'])) ?></td>
            <td class="text-end"><?= e(peso($t['subtotal'])) ?></td>
            <td class="text-end">− <?= e(peso($t['discount_amount'])) ?></td>
            <td class="text-end fw-semibold"><?= e(peso($t['total_amount'])) ?><?= (float) $t['gcash_fee_amount'] > 0 ? '<div class="text-muted-ep fw-normal">incl. GCash fee ' . e(peso($t['gcash_fee_amount'])) . '</div>' : '' ?></td>
            <td class="text-end"><?= e(peso($t['commission'])) ?> <span class="text-muted-ep">(<?= e((float) $t['commission_pct']) ?>%)</span></td>
            <td><span class="badge status-<?= e($t['status']) ?>"><?= e(label($t['status'])) ?></span></td>
            <td><span class="badge status-<?= e($t['payment_status']) ?>"><?= e(label($t['payment_status'])) ?></span><?= $t['paid_at'] ? '<div class="text-muted-ep">' . e(paid_by($t) . ' · ' . when($t['paid_at'])) . '</div>' : '' ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($transactions === []): ?>
          <tr><td colspan="9" class="text-muted-ep">No orders yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="small text-muted-ep mt-2">Showing the latest 200 orders.</p>
