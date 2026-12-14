<?php
/** @var array $order */
/** @var array $items */
/** @var array $paper */
/** @var bool $isMerchant */
/** @var array $finishings */
/** @var array $history */
/** @var array $corrections */
/** @var array $messages the chat with the customer */
/** @var string|null $next */
/** @var bool $canCancel */
use App\Services\PaymentService;

$id = (int) $order['order_id'];
$buttons = ['confirmed' => 'Confirm order', 'printing' => 'Start printing', 'ready_for_pickup' => 'Mark ready for pickup', 'completed' => 'Complete: picked up'];
$unverified = array_filter($items, fn (array $i): bool => (int) $i['pages_verified'] !== 1);
$short = array_filter($paper, fn (array $p): bool => (int) $p['needed'] > (int) $p['on_hand']);
?>
<a class="ep-back" href="<?= e(url('/shop/orders')) ?>"><span class="ep-ico i-arrow-left" aria-hidden="true"></span>Back to order queue</a>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mt-2 mb-4">
  <div>
    <h1 class="h4 fw-bold mb-1">Order <?= e($order['order_number']) ?></h1>
    <div class="small text-muted-ep">
      <?= e($order['first_name'] . ' ' . $order['last_name']) ?> (<?= e($order['customer_type']) ?>) · <?= e($order['email']) ?><?= $order['phone'] ? ' · ' . e($order['phone']) : '' ?><br>
      Placed <?= e(when($order['created_at'])) ?> · Estimated ready <?= e(when($order['estimated_ready_at'])) ?>
      <?php if ($order['pickup_deadline']): ?> · Pickup by <?= e(when($order['pickup_deadline'])) ?><?php endif; ?>
    </div>
  </div>
  <div>
    <span class="badge status-<?= e($order['status']) ?> fs-6"><?= e(label($order['status'])) ?></span>
    <span class="badge status-<?= e($order['payment_status']) ?> fs-6"><?= e(label($order['payment_status'])) ?></span>
    <?php if (paid_by($order) !== ''): ?><div class="small text-muted-ep text-end mt-1"><?= in_array($order['payment_status'], ['paid', 'refunded'], true) ? 'Paid by' : 'Pays at pickup by' ?> <?= e(paid_by($order)) ?></div><?php endif; ?>
    <?php if ($order['payment_proof_file'] !== null): ?><div class="small text-end mt-1"><a href="<?= e(url('/files/payment-proof/' . $id)) ?>" target="_blank" rel="noopener">GCash receipt from the customer</a> <span class="text-muted-ep">· <?= e(when($order['payment_proof_at'])) ?></span></div><?php endif; ?>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <?php if ($order['status'] === 'pending' && $unverified !== []): ?>
      <div class="alert alert-warning small">Check the page count of every item marked "unverified" (count the pages of the file or the original), then confirm or correct it. The order can be confirmed only after that.</div>
    <?php endif; ?>
    <?php if ($short !== []): ?>
      <div class="alert alert-danger small">
        <?php foreach ($short as $p): ?>
          <div>Not enough paper: needs <?= e($p['needed']) ?> sheets of <?= e($p['size_name'] . ' ' . $p['type_name']) ?>, the shop has <?= e($p['on_hand']) ?>.</div>
        <?php endforeach; ?>
        <div class="mt-2">
          <?php if ($isMerchant): ?>
            <a class="btn btn-sm btn-outline-danger" href="<?= e(url('/shop/stock')) ?>">Restock</a>, then confirm again. Or cancel below with the reason "Out of paper".
          <?php else: ?>
            Ask the shop owner to restock, or cancel below with the reason "Out of paper".
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
    <?= App\Core\View::capture('partials/order_items', ['items' => $items, 'finishings' => $finishings, 'order' => $order, 'forShop' => true]) ?>
    <?= App\Core\View::capture('partials/order_timeline', ['history' => $history]) ?>
    <?= App\Core\View::capture('partials/messages', ['messages' => $messages, 'action' => '/shop/orders/' . $order['order_id'] . '/messages',
        'heading' => 'Messages with ' . $order['first_name'] . ' ' . $order['last_name']]) ?>
    <?php if ($corrections !== []): ?>
      <div class="card mb-4">
        <div class="card-header">Page count checks</div>
        <ul class="list-group list-group-flush small">
          <?php foreach ($corrections as $c): ?>
            <li class="list-group-item">
              <?= e(when($c['corrected_at'])) ?> · <?= e($c['service_name']) ?>:
              <?= (int) $c['old_pages'] === (int) $c['new_pages'] ? 'confirmed ' . e($c['new_pages']) . ' pages' : 'changed ' . e($c['old_pages']) . ' to ' . e($c['new_pages']) . ' pages' ?>
              by <?= e($c['first_name'] . ' ' . $c['last_name']) ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-4">
    <?php if ($next !== null): ?>
      <div class="card mb-3">
        <div class="card-body">
          <form method="post" action="<?= e(url('/shop/orders/' . $id . '/status')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="to" value="<?= e($next) ?>">
            <?php if ($next === 'printing'): ?>
              <label class="form-label small" for="note">Note for the customer (optional)</label>
              <input class="form-control form-control-sm mb-2" id="note" name="note" maxlength="200">
            <?php endif; ?>
            <?php $blocked = ($next === 'confirmed' && ($unverified !== [] || $short !== [])) || ($next === 'completed' && $order['payment_status'] !== 'paid'); ?>
            <button class="btn btn-primary w-100" type="submit"<?= $blocked ? ' disabled' : '' ?>><?= e($buttons[$next]) ?></button>
            <?php if ($next === 'completed' && $order['payment_status'] !== 'paid'): ?>
              <div class="form-text">Mark the payment received first.</div>
            <?php endif; ?>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <?php $payments = PaymentService::ALLOWED[$order['payment_status']] ?? []; ?>
    <?php if ($payments !== [] && in_array($order['status'], App\Models\Orders::ACTIVE, true)): ?>
      <div class="card mb-3">
        <div class="card-body">
          <div class="small mb-2">Payment at pickup: <strong><?= e(peso($order['total_amount'])) ?></strong></div>
          <?php if ((float) $order['gcash_fee_pct'] > 0): ?>
            <div class="small text-muted-ep mb-2">Cash: <?= e(peso(PaymentService::totalFor($order, 'cash')[1])) ?> · GCash: <?= e(peso(PaymentService::totalFor($order, 'gcash')[1])) ?> (with your <?= e((float) $order['gcash_fee_pct']) ?>% GCash fee). The total follows the method you pick below.</div>
          <?php endif; ?>
          <form method="post" action="<?= e(url('/shop/orders/' . $id . '/payment')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="to" value="paid">
            <label class="form-label small" for="pay-method">Paid by</label>
            <select class="form-select form-select-sm mb-2" id="pay-method" name="method">
              <?php foreach (PaymentService::METHODS as $value => $name): ?><option value="<?= e($value) ?>"<?= $order['payment_method'] === $value ? ' selected' : '' ?>><?= e($name) ?><?= $order['payment_method'] === $value ? ' (customer\'s choice)' : '' ?></option><?php endforeach; ?>
            </select>
            <label class="form-label small" for="pay-ref">GCash reference number</label>
            <input class="form-control form-control-sm" id="pay-ref" name="reference" inputmode="numeric" maxlength="30" autocomplete="off" aria-describedby="pay-ref-help">
            <div class="form-text mb-2" id="pay-ref-help">GCash only: the number on the customer's GCash receipt.</div>
            <button class="btn btn-sm btn-success" type="submit">Payment received</button>
          </form>
          <?php if (in_array('failed', $payments, true)): ?>
            <form class="mt-2" method="post" action="<?= e(url('/shop/orders/' . $id . '/payment')) ?>" data-confirm="Mark this payment as failed?">
              <?= csrf_field() ?>
              <input type="hidden" name="to" value="failed">
              <button class="btn btn-sm btn-outline-danger" type="submit">Payment failed</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($canCancel): ?>
      <div class="card mb-3">
        <div class="card-body">
          <form method="post" action="<?= e(url('/shop/orders/' . $id . '/cancel')) ?>" data-confirm="Cancel this order? The customer is notified.">
            <?= csrf_field() ?>
            <label class="form-label small" for="reason">Reason for the customer</label>
            <input class="form-control form-control-sm mb-2" id="reason" name="reason" maxlength="200" required value="<?= $short !== [] ? 'Out of paper' : '' ?>">
            <button class="btn btn-outline-danger btn-sm" type="submit">Cancel order</button>
            <div class="form-text"><?= $order['status'] === 'confirmed' ? 'The paper goes back to stock.' : ($order['status'] === 'printing' ? 'Paper is not put back: it may be used.' : '') ?></div>
          </form>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
