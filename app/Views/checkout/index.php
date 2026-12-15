<?php
/** @var array $summary */
use App\Core\Money;

$money = fn (int $cents): string => peso(Money::toDecimal($cents));
$cart = $summary['cart'];
$totals = $summary['totals'];
$fee = $summary['gcash_fee_cents'];   // shown only while GCash is picked (CSS :has), and in the help text
?>
<a class="ep-back" href="<?= e(url('/cart')) ?>"><span class="ep-ico i-arrow-left" aria-hidden="true"></span>Back to cart</a>
<div class="mt-3"><?= App\Core\View::capture('partials/order_steps', ['step' => 4]) ?></div>
<h1 class="h4 fw-bold mt-2 mb-4">Check out</h1>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Your order at <?= e($cart['shop_name']) ?></div>
      <ul class="list-group list-group-flush">
        <?php foreach ($summary['items'] as $item): ?>
          <li class="list-group-item d-flex justify-content-between gap-3">
            <div class="small">
              <div class="fw-semibold"><?= e($item['service_name']) ?></div>
              <?= e(spec($item)) ?><br>
              <?= $item['typed_pages'] !== null ? e($item['typed_pages']) . '-page original, brought to the shop' : e($item['original_name']) ?>
              · <?= e($item['selected_pages']) ?> page<?= (int) $item['selected_pages'] === 1 ? '' : 's' ?> × <?= e($item['copies']) ?>
              <?php foreach ($item['price']['finishings'] as $f): ?> · <?= e($f['option_name']) ?><?php endforeach; ?>
              <?php if (!$item['pages_verified']): ?><br><span class="badge status-pending">the shop checks the page count first</span><?php endif; ?>
            </div>
            <div class="fw-semibold text-nowrap"><?= e($money($item['price']['line_cents'])) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-body ep-checkout">
        <dl class="row small mb-2">
          <dt class="col-7 fw-normal">Subtotal</dt><dd class="col-5 text-end mb-1"><?= e($money($totals['subtotal_cents'])) ?></dd>
          <dt class="col-7 fw-normal"><?= e(ucfirst($summary['customer_type'])) ?> discount (<?= e((float) $summary['discount_pct']) ?>%)</dt><dd class="col-5 text-end mb-1">− <?= e($money($totals['discount_cents'])) ?></dd>
          <?php if ($fee > 0): ?>
            <dt class="col-7 fw-normal ep-pay-gcash">GCash fee (<?= e((float) $summary['gcash_fee_pct']) ?>%)</dt><dd class="col-5 text-end mb-1 ep-pay-gcash">+ <?= e($money($fee)) ?></dd>
          <?php endif; ?>
          <dt class="col-7">Total to pay at pickup</dt>
          <dd class="col-5 text-end fw-bold mb-1"><span class="<?= $fee > 0 ? 'ep-pay-cash' : '' ?>"><?= e($money($totals['total_cents'])) ?></span><?php if ($fee > 0): ?><span class="ep-pay-gcash"><?= e($money($totals['total_cents'] + $fee)) ?></span><?php endif; ?></dd>
        </dl>
        <ul class="small ps-3 mb-3">
          <li>Pickup only. You pay at the shop when you pick it up.</li>
          <li>Ready at about <strong><?= e(when($summary['ready_at']->format('Y-m-d H:i:s'))) ?></strong>. This is an estimate.</li>
          <li>You can cancel while the order is pending or confirmed.</li>
          <li>Pick it up within <?= e(App\Services\OrderService::PICKUP_DAYS) ?> days after it is ready, or it is marked unclaimed.</li>
        </ul>
        <form method="post" action="<?= e(url('/checkout')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="shop_id" value="<?= e($cart['shop_id']) ?>">
          <input type="hidden" name="total_cents" value="<?= e($totals['total_cents']) ?>">
          <input type="hidden" name="gcash_fee_pct" value="<?= e($summary['gcash_fee_pct']) ?>">
          <fieldset class="mb-3">
            <legend class="h6 fw-bold mb-2">Payment method</legend>
            <div class="d-flex gap-2">
              <?php foreach (App\Services\PaymentService::METHODS as $value => $name): ?>
                <input class="btn-check" type="radio" name="payment_method" id="pm-<?= e($value) ?>" value="<?= e($value) ?>" required<?= $value === 'cash' ? ' checked' : '' ?>>
                <label class="btn btn-outline-primary flex-fill" for="pm-<?= e($value) ?>"><?= e($name) ?></label>
              <?php endforeach; ?>
            </div>
            <div class="form-text">You pay at the shop when you pick up. With GCash, the shop asks for your reference number<?= $fee > 0 ? ' and adds its ' . e((float) $summary['gcash_fee_pct']) . '% GCash fee (' . e($money($fee)) . ')' : '' ?>.</div>
          </fieldset>
          <button class="btn btn-primary w-100" type="submit">Place order</button>
        </form>
      </div>
    </div>
  </div>
</div>
