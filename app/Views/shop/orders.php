<?php
use App\Services\OrderService;
use App\Services\PaymentService;

/** @var array $counts */
/** @var string $status */
/** @var array $orders */
$filters = ['active' => 'Open', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'printing' => 'Printing', 'ready_for_pickup' => 'Ready for pickup',
            'completed' => 'Completed', 'cancelled' => 'Cancelled', 'unclaimed' => 'Unclaimed', 'all' => 'All'];
$open = array_sum(array_intersect_key($counts, array_flip(App\Models\Orders::ACTIVE)));
$steps = ['confirmed' => 'Confirm', 'printing' => 'Start printing', 'ready_for_pickup' => 'Ready for pickup', 'completed' => 'Complete'];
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
        <thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th>Items</th><th class="text-end">Total</th><th>Status</th><th>Payment</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><a class="fw-semibold row-link" href="<?= e(url('/shop/orders/' . $o['order_id'])) ?>"><?= e($o['order_number']) ?></a></td>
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
              <td>
                <span class="badge status-<?= e($o['payment_status']) ?>"><?= e(label($o['payment_status'])) ?></span>
                <?php if ($o['payment_proof_file'] !== null && $o['payment_status'] !== 'paid'): ?><div class="small text-muted-ep">GCash receipt sent</div><?php endif; ?>
              </td>
              <td class="text-end text-nowrap">
                <?php $id = (int) $o['order_id']; $next = OrderService::NEXT[$o['status']] ?? null; ?>
                <?php if ($next !== null): ?>
                  <?php $blocked = ($next === 'confirmed' && (int) $o['unverified_items'] > 0) || ($next === 'completed' && $o['payment_status'] !== 'paid'); ?>
                  <form class="d-inline" method="post" action="<?= e(url('/shop/orders/' . $id . '/status')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="to" value="<?= e($next) ?>">
                    <button class="btn btn-sm btn-primary" type="submit"<?= $blocked ? ' disabled' : '' ?>><?= e($steps[$next]) ?></button>
                  </form>
                <?php endif; ?>
                <?php $pay = in_array($o['status'], App\Models\Orders::ACTIVE, true) ? (PaymentService::ALLOWED[$o['payment_status']] ?? []) : []; ?>
                <?php if ($pay !== []): ?>
                  <div class="dropdown d-inline-block">
                    <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                            data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false">Payment</button>
                    <div class="dropdown-menu dropdown-menu-end p-3 text-start" style="width: 17rem">
                      <form method="post" action="<?= e(url('/shop/orders/' . $id . '/payment')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="to" value="paid">
                        <?php if ($o['payment_proof_file'] !== null): ?>
                          <a class="d-block small mb-2" href="<?= e(url('/files/payment-proof/' . $id)) ?>" target="_blank" rel="noopener">View the GCash receipt</a>
                        <?php endif; ?>
                        <?php if ((float) $o['gcash_fee_pct'] > 0): ?>
                          <div class="small text-muted-ep mb-2">Cash <?= e(peso(PaymentService::totalFor($o, 'cash')[1])) ?> · GCash <?= e(peso(PaymentService::totalFor($o, 'gcash')[1])) ?></div>
                        <?php endif; ?>
                        <label class="form-label small" for="pay-method-<?= $id ?>">Paid by</label>
                        <select class="form-select form-select-sm mb-2" id="pay-method-<?= $id ?>" name="method">
                          <?php foreach (PaymentService::METHODS as $value => $name): ?><option value="<?= e($value) ?>"<?= $o['payment_method'] === $value ? ' selected' : '' ?>><?= e($name) ?><?= $o['payment_method'] === $value ? ' (customer\'s choice)' : '' ?></option><?php endforeach; ?>
                        </select>
                        <label class="form-label small" for="pay-ref-<?= $id ?>">GCash reference number</label>
                        <input class="form-control form-control-sm" id="pay-ref-<?= $id ?>" name="reference" inputmode="numeric" maxlength="30" autocomplete="off">
                        <div class="form-text mb-2">GCash only.</div>
                        <button class="btn btn-sm btn-success w-100" type="submit">Payment received</button>
                      </form>
                      <?php if (in_array('failed', $pay, true)): ?>
                        <form class="mt-2" method="post" action="<?= e(url('/shop/orders/' . $id . '/payment')) ?>" data-confirm="Mark the payment of <?= e($o['order_number']) ?> as failed?">
                          <?= csrf_field() ?>
                          <input type="hidden" name="to" value="failed">
                          <button class="btn btn-sm btn-outline-danger w-100" type="submit">Payment failed</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endif; ?>
                <?php if ($next === 'completed' && $o['payment_status'] !== 'paid'): ?><div class="small text-muted-ep mt-1">Mark the payment first.</div><?php endif; ?>
                <?php if ($next === 'confirmed' && (int) $o['unverified_items'] > 0): ?><div class="small text-muted-ep mt-1">Check the pages on the order first.</div><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
