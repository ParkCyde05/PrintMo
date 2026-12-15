<?php
/** @var array $summaries one per shop */
/** @var array $options */
/** @var array $finishing by shop id */
/** @var array $documents */
use App\Core\Money;
use App\Services\CartService;
use App\Services\DocumentService;

$money = fn (int $cents): string => peso(Money::toDecimal($cents));
?>
<?php if ($summaries !== []): ?><?= App\Core\View::capture('partials/order_steps', ['step' => 3]) ?><?php endif; ?>
<h1 class="h4 fw-bold mb-4">Cart</h1>
<?php if ($summaries === []): ?>
  <div class="card"><div class="card-body">
    <p class="mb-2">Your cart is empty.</p>
    <a class="btn btn-primary" href="<?= e(url('/shops')) ?>">Find a shop</a>
  </div></div>
<?php else: ?>
<?php if (count($summaries) > 1): ?><p class="small text-muted-ep">Your items stay here until you check out. Each shop is checked out as its own order.</p><?php endif; ?>
<?php foreach ($summaries as $summary): $cart = $summary['cart']; $totals = $summary['totals']; ?>
<div class="row g-4 mb-5">
  <div class="col-lg-8">
    <h2 class="h5 fw-bold mb-1"><a href="<?= e(url('/shops/' . $cart['shop_id'])) ?>"><?= e($cart['shop_name']) ?></a></h2>
    <p class="small text-muted-ep">Prices are the shop's prices today.</p>
    <?php foreach ($summary['items'] as $item): $id = (int) $item['cart_item_id']; $price = $item['price']; $chosen = array_map('intval', array_column($item['finishings'], 'finishing_option_id')); ?>
      <div class="card mb-3<?= $item['problems'] !== [] ? ' border-danger' : '' ?>">
        <div class="card-body">
          <div class="d-flex justify-content-between gap-3">
            <div>
              <h3 class="h6 fw-bold mb-1"><?= e($item['service_name']) ?></h3>
              <div class="small"><?= e(spec($item)) ?> · <?= e(peso($item['price_per_page'])) ?> per page</div>
              <div class="small">
                <?php if ($item['typed_pages'] !== null): ?>
                  <?= e($item['typed_pages']) ?>-page original, brought to the shop <span class="badge status-pending">shop will count</span>
                <?php else: ?>
                  File: <?= e($item['original_name']) ?>
                  <?php if (!$item['pages_verified']): ?><span class="badge status-pending" title="The shop checks the page count before it confirms.">page count unverified</span><?php endif; ?>
                <?php endif; ?>
              </div>
              <div class="small">
                Pages: <?= e($item['page_selection'] ?? 'all') ?> (<?= e($item['selected_pages']) ?> per copy) · <?= e($item['copies']) ?> cop<?= (int) $item['copies'] === 1 ? 'y' : 'ies' ?>
                · <?= e($price['printed_pages']) ?> printed pages · <?= e($price['sheets_used']) ?> sheets
              </div>
              <?php foreach ($price['finishings'] as $f): ?>
                <div class="small"><?= e($f['option_name']) ?>: <?= e($f['quantity']) ?> × <?= e(peso($f['unit_price'])) ?> = <?= e($money($f['amount_cents'])) ?></div>
              <?php endforeach; ?>
            </div>
            <div class="fw-bold text-nowrap"><?= e($money($price['line_cents'])) ?></div>
          </div>
          <?php foreach ($item['problems'] as $problem): ?>
            <div class="small text-danger mt-1"><?= e($problem) ?></div>
          <?php endforeach; ?>

          <div class="d-flex flex-wrap gap-2 mt-2">
            <details class="flex-grow-1">
              <summary class="small">Edit</summary>
              <form method="post" action="<?= e(url('/cart/items/' . $id)) ?>" class="mt-2" novalidate>
                <?= csrf_field() ?>
                <label class="form-label small" for="opt-<?= $id ?>">Paper, color and sides</label>
                <select class="form-select form-select-sm mb-2" id="opt-<?= $id ?>" name="service_price_id" data-spec-split>
                  <?php foreach ($options[$item['service_id']] ?? [] as $o): ?>
                    <option value="<?= e($o['service_price_id']) ?>" data-spec="<?= e(json_encode(spec_parts($o))) ?>" data-price="<?= e(peso($o['price_per_page'])) ?>"<?= (int) $o['service_price_id'] === (int) $item['service_price_id'] ? ' selected' : '' ?>><?= e(spec($o)) ?> · <?= e(peso($o['price_per_page'])) ?></option>
                  <?php endforeach; ?>
                </select>
                <?php if ($item['typed_pages'] !== null): ?>
                  <label class="form-label small" for="tp-<?= $id ?>">Pages of your original</label>
                  <input class="form-control form-control-sm mb-2" type="number" id="tp-<?= $id ?>" name="typed_pages" min="1" max="<?= e(DocumentService::MAX_TYPED_PAGES) ?>" value="<?= e($item['typed_pages']) ?>">
                <?php elseif ($item['input_mode'] === 'any_document'): ?>
                  <label class="form-label small" for="ps-<?= $id ?>">Pages to print (empty = all)</label>
                  <input class="form-control form-control-sm mb-2" id="ps-<?= $id ?>" name="page_selection" maxlength="100" value="<?= e($item['page_selection'] ?? '') ?>" placeholder="All pages">
                <?php endif; ?>
                <label class="form-label small" for="cp-<?= $id ?>">Copies</label>
                <input class="form-control form-control-sm mb-2" style="max-width: 7rem" type="number" id="cp-<?= $id ?>" name="copies" min="1" max="<?= e(CartService::MAX_COPIES) ?>" value="<?= e($item['copies']) ?>">
                <?php foreach ($finishing[(int) $cart['shop_id']] ?? [] as $f): $fid = 'f-' . $id . '-' . $f['finishing_option_id']; ?>
                  <div class="form-check small">
                    <input class="form-check-input" type="checkbox" id="<?= e($fid) ?>" name="finishing[]" value="<?= e($f['finishing_option_id']) ?>"<?= in_array((int) $f['finishing_option_id'], $chosen, true) ? ' checked' : '' ?>>
                    <label class="form-check-label" for="<?= e($fid) ?>"><?= e($f['option_name']) ?> (<?= e(peso($f['unit_price'])) ?> <?= $f['price_unit'] === 'per_copy' ? 'per copy' : 'per sheet' ?>)</label>
                  </div>
                <?php endforeach; ?>
                <button class="btn btn-sm btn-primary mt-2" type="submit">Save</button>
              </form>
            </details>
            <?php if ($item['typed_pages'] === null): ?>
              <details class="flex-grow-1">
                <summary class="small">Replace file</summary>
                <form method="post" action="<?= e(url('/cart/items/' . $id . '/file')) ?>" enctype="multipart/form-data" class="mt-2">
                  <?= csrf_field() ?>
                  <label class="form-label small" for="doc-<?= $id ?>">One of your files</label>
                  <select class="form-select form-select-sm mb-2" id="doc-<?= $id ?>" name="document_id">
                    <?php foreach ($documents as $d): if ($item['input_mode'] === 'image_only' && !in_array($d['file_type'], ['jpg', 'png'], true)) { continue; } ?>
                      <option value="<?= e($d['document_id']) ?>"<?= (int) $d['document_id'] === (int) $item['document_id'] ? ' selected' : '' ?>><?= e($d['original_name']) ?> (<?= e($d['page_count']) ?> p.)</option>
                    <?php endforeach; ?>
                  </select>
                  <label class="form-label small" for="up-<?= $id ?>">Or upload a new one</label>
                  <input class="form-control form-control-sm mb-2" type="file" id="up-<?= $id ?>" name="file">
                  <div class="form-text">The item then prints all pages of the new file.</div>
                  <button class="btn btn-sm btn-primary mt-1" type="submit">Replace</button>
                </form>
              </details>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/cart/items/' . $id . '/delete')) ?>" data-confirm="Remove this item?">
              <?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('/cart/clear')) ?>" data-confirm="Remove every item from <?= e($cart['shop_name']) ?>?">
      <?= csrf_field() ?>
      <input type="hidden" name="shop_id" value="<?= e($cart['shop_id']) ?>">
      <button class="btn btn-link text-danger p-0" type="submit">Remove all items from this shop</button>
    </form>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-body">
        <h3 class="h6 fw-bold">Summary</h3>
        <dl class="row small mb-2">
          <dt class="col-7 fw-normal">Subtotal</dt><dd class="col-5 text-end mb-1"><?= e($money($totals['subtotal_cents'])) ?></dd>
          <dt class="col-7 fw-normal"><?= e(ucfirst($summary['customer_type'])) ?> discount (<?= e((float) $summary['discount_pct']) ?>%)</dt><dd class="col-5 text-end mb-1">− <?= e($money($totals['discount_cents'])) ?></dd>
          <dt class="col-7">Total to pay at pickup</dt><dd class="col-5 text-end fw-bold mb-1"><?= e($money($totals['total_cents'])) ?></dd>
        </dl>
        <p class="small mb-3">Ready at about <strong><?= e(when($summary['ready_at']->format('Y-m-d H:i:s'))) ?></strong> (an estimate inside the shop's opening hours).</p>
        <?php foreach ($summary['problems'] as $problem): ?>
          <div class="alert alert-warning small py-2"><?= e($problem) ?></div>
        <?php endforeach; ?>
        <?php if ($summary['problems'] === []): ?>
          <a class="btn btn-primary w-100" href="<?= e(url('/checkout?shop=' . $cart['shop_id'])) ?>">Check out this shop</a>
        <?php else: ?>
          <button class="btn btn-primary w-100" type="button" disabled>Check out this shop</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
