<?php
/** @var array $order */
/** @var array $items */
/** @var array $finishings */
/** @var array $history */
/** @var array $messages the chat with the shop */
/** @var bool $canCancel */
/** @var int|null $myStars the customer's current rating of this shop (completed orders only) */
?>
<a class="ep-back" href="<?= e(url('/orders')) ?>"><span class="ep-ico i-arrow-left" aria-hidden="true"></span>Back to my orders</a>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mt-2 mb-4">
  <div>
    <h1 class="h4 fw-bold mb-1">Order <?= e($order['order_number']) ?></h1>
    <div class="small text-muted-ep">Placed <?= e(when($order['created_at'])) ?> · Pickup only, pay at the shop</div>
  </div>
  <div>
    <span class="badge status-<?= e($order['status']) ?> fs-6"><?= e(label($order['status'])) ?></span>
    <span class="badge status-<?= e($order['payment_status']) ?> fs-6"><?= e(label($order['payment_status'])) ?></span>
    <?php if (paid_by($order) !== ''): ?><div class="small text-muted-ep text-end mt-1"><?= in_array($order['payment_status'], ['paid', 'refunded'], true) ? 'Paid by' : 'Pays at pickup by' ?> <?= e(paid_by($order)) ?></div><?php endif; ?>
  </div>
</div>
<div class="row g-4">
  <div class="col-lg-8">
    <?php if ($order['status'] === 'ready_for_pickup'): ?>
      <div class="alert alert-info">Ready for pickup. Please pick it up by <strong><?= e(when($order['pickup_deadline'])) ?></strong> and pay <?= e(peso($order['total_amount'])) ?> at the shop.</div>
    <?php elseif (in_array($order['status'], ['pending', 'confirmed', 'printing'], true)): ?>
      <div class="alert alert-light border">Ready at about <strong><?= e(when($order['estimated_ready_at'])) ?></strong> (an estimate).</div>
    <?php endif; ?>
    <?= App\Core\View::capture('partials/order_items', ['items' => $items, 'finishings' => $finishings, 'order' => $order]) ?>
    <?= App\Core\View::capture('partials/order_timeline', ['history' => $history]) ?>
    <?= App\Core\View::capture('partials/messages', ['messages' => $messages, 'action' => '/orders/' . $order['order_id'] . '/messages',
        'heading' => 'Messages with ' . $order['shop_name'], 'shopName' => $order['shop_name']]) ?>
  </div>
  <div class="col-lg-4">
    <div class="card mb-4">
      <div class="card-header">Pick up at</div>
      <div class="card-body small">
        <div class="fw-semibold"><?= e($order['shop_name']) ?></div>
        <div><?= e($order['address_line'] . ', ' . $order['barangay'] . ', ' . $order['city']) ?></div>
        <?php if ($order['landmark']): ?><div class="text-muted-ep">Landmark: <?= e($order['landmark']) ?></div><?php endif; ?>
        <div><?= e($order['contact_number']) ?></div>
        <?php if ($order['maps_url']): ?><a href="<?= e($order['maps_url']) ?>" target="_blank" rel="noopener noreferrer">Open in Google Maps</a><?php endif; ?>
        <div class="mt-2"><a href="<?= e(url('/shops/' . $order['shop_id'])) ?>">Shop page and opening hours</a></div>
      </div>
    </div>
    <?php $canSendProof = App\Services\PaymentService::canSendProof($order); ?>
    <?php if ($canSendProof || $order['payment_proof_file'] !== null): ?>
      <div class="card mb-4">
        <div class="card-header">GCash receipt</div>
        <div class="card-body small">
          <?php if ($order['payment_proof_file'] !== null): ?>
            <p class="mb-2">Sent <?= e(when($order['payment_proof_at'])) ?>. <a href="<?= e(url('/files/payment-proof/' . $order['order_id'])) ?>" target="_blank" rel="noopener">View it</a></p>
          <?php endif; ?>
          <?php if ($canSendProof): ?>
            <form method="post" action="<?= e(url('/orders/' . $order['order_id'] . '/payment-proof')) ?>" enctype="multipart/form-data">
              <?= csrf_field() ?>
              <label class="form-label" for="proof"><?= $order['payment_proof_file'] !== null ? 'Send a new screenshot' : 'Screenshot of your GCash receipt' ?> (JPG or PNG)</label>
              <input class="form-control form-control-sm mb-2<?= invalid('proof') ?>" type="file" id="proof" name="proof" accept="image/jpeg,image/png" required aria-describedby="proof-help">
              <?= feedback('proof') ?>
              <button class="btn btn-primary btn-sm w-100" type="submit"><?= $order['payment_proof_file'] !== null ? 'Replace receipt' : 'Send receipt' ?></button>
            </form>
            <div class="form-text" id="proof-help">Paid <?= e(peso($order['total_amount'])) ?> by GCash ahead? Send the receipt so the shop can check it. You can also pay at pickup.</div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($order['status'] === 'completed'): ?>
      <div class="card mb-4">
        <div class="card-body">
          <form method="post" action="<?= e(url('/orders/' . $order['order_id'] . '/rating')) ?>">
            <?= csrf_field() ?>
            <fieldset>
              <legend class="h6 fw-bold mb-1">Rate <?= e($order['shop_name']) ?></legend>
              <p class="small text-muted-ep mb-2"><?= $myStars === null ? 'How was your order? 5 is best.' : 'You gave ' . e($myStars) . ' of 5 stars. You can change it.' ?></p>
              <div class="d-flex flex-wrap gap-2 mb-3">
                <?php for ($n = 1; $n <= 5; $n++): ?>
                  <input class="btn-check" type="radio" name="stars" id="stars-<?= $n ?>" value="<?= $n ?>" required<?= $myStars === $n ? ' checked' : '' ?>>
                  <label class="btn btn-outline-primary btn-sm" for="stars-<?= $n ?>"><?= $n ?> <span class="ep-star" aria-hidden="true">&#9733;</span><span class="visually-hidden"> <?= $n === 1 ? 'star' : 'stars' ?></span></label>
                <?php endfor; ?>
              </div>
            </fieldset>
            <button class="btn btn-primary btn-sm" type="submit"><?= $myStars === null ? 'Send rating' : 'Update rating' ?></button>
          </form>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($canCancel): ?>
      <div class="card mb-4">
        <div class="card-body">
          <form method="post" action="<?= e(url('/orders/' . $order['order_id'] . '/cancel')) ?>" data-confirm="Cancel this order?">
            <?= csrf_field() ?>
            <label class="form-label small" for="reason">Reason (optional)</label>
            <input class="form-control form-control-sm mb-2" id="reason" name="reason" maxlength="200" placeholder="e.g. wrong file">
            <button class="btn btn-outline-danger btn-sm" type="submit">Cancel order</button>
          </form>
        </div>
      </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/orders/' . $order['order_id'] . '/reorder')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn-outline-primary w-100" type="submit">Order again</button>
      <div class="form-text">Puts these items in your cart with today's prices.</div>
    </form>
  </div>
</div>
