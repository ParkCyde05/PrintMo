<?php
/** @var bool|null $forShop */
/** @var array $order */
/** @var array $items */
/** @var array $finishings */
// The items of one order. $items, $finishings from Orders; $order; $forShop: file links + page-count forms.
$forShop ??= false;
$canCorrect = $forShop && $order['status'] === 'pending';
?>
<div class="card mb-4">
  <div class="card-header">Items</div>
  <ul class="list-group list-group-flush">
    <?php foreach ($items as $item): $id = (int) $item['order_item_id']; ?>
      <li class="list-group-item">
        <div class="d-flex justify-content-between gap-3">
          <div>
            <div class="fw-semibold"><?= e($item['service_name']) ?></div>
            <div class="small"><?= e(spec($item)) ?> · <?= e(peso($item['price_per_page'])) ?> per page</div>
            <div class="small">
              <?php if ($item['document_id'] === null): ?>
                No file: the original is brought to the shop
              <?php elseif ($forShop && $item['file_deleted_at'] === null): ?>
                File: <a href="<?= e(url('/files/documents/' . $item['document_id'])) ?>" target="_blank" rel="noopener"><?= e($item['original_name']) ?></a>
                · <a href="<?= e(url('/files/documents/' . $item['document_id'] . '?download=1')) ?>">download</a>
              <?php else: ?>
                File: <?= e($item['original_name']) ?><?= $item['file_deleted_at'] !== null ? ' (expired)' : '' ?>
              <?php endif; ?>
              <?php if ((int) $item['pages_verified'] !== 1): ?>
                <span class="badge status-pending">page count unverified</span>
              <?php endif; ?>
            </div>
            <div class="small">
              Pages: <?= e($item['page_selection'] ?? 'all') ?> (<?= e($item['selected_pages']) ?> per copy) · <?= e($item['copies']) ?> cop<?= (int) $item['copies'] === 1 ? 'y' : 'ies' ?>
              · <?= e($item['printed_pages']) ?> printed pages · <?= e($item['sheets_used']) ?> sheets
            </div>
            <?php foreach ($finishings[$id] ?? [] as $f): ?>
              <div class="small"><?= e($f['option_name']) ?>: <?= e($f['quantity']) ?> × <?= e(peso($f['unit_price'])) ?> = <?= e(peso($f['amount'])) ?></div>
            <?php endforeach; ?>
          </div>
          <div class="fw-bold text-nowrap"><?= e(peso($item['line_total'])) ?></div>
        </div>
        <?php if ($canCorrect): ?>
          <form class="d-flex flex-wrap align-items-center gap-2 mt-2" method="post" action="<?= e(url('/shop/order-items/' . $id . '/pages')) ?>">
            <?= csrf_field() ?>
            <label class="small" for="pages-<?= $id ?>">Pages per copy</label>
            <input class="form-control form-control-sm" style="max-width: 6rem" type="number" min="1" id="pages-<?= $id ?>" name="pages" value="<?= e($item['selected_pages']) ?>" required>
            <button class="btn btn-sm <?= (int) $item['pages_verified'] !== 1 ? 'btn-primary' : 'btn-outline-secondary' ?>" type="submit">
              <?= (int) $item['pages_verified'] !== 1 ? 'Confirm count' : 'Correct count' ?>
            </button>
          </form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="card-body border-top">
    <dl class="row small mb-0">
      <dt class="col-8 fw-normal">Subtotal</dt><dd class="col-4 text-end mb-1"><?= e(peso($order['subtotal'])) ?></dd>
      <dt class="col-8 fw-normal"><?= e(ucfirst($order['customer_type'])) ?> discount (<?= e((float) $order['discount_pct']) ?>%)</dt><dd class="col-4 text-end mb-1">− <?= e(peso($order['discount_amount'])) ?></dd>
      <?php if ((float) $order['gcash_fee_amount'] > 0): ?>
        <dt class="col-8 fw-normal">GCash fee (<?= e((float) $order['gcash_fee_pct']) ?>%)</dt><dd class="col-4 text-end mb-1">+ <?= e(peso($order['gcash_fee_amount'])) ?></dd>
      <?php endif; ?>
      <dt class="col-8">Total, paid at pickup</dt><dd class="col-4 text-end fw-bold mb-0"><?= e(peso($order['total_amount'])) ?></dd>
    </dl>
  </div>
</div>
