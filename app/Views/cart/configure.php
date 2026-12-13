<?php
/** @var array $service */
/** @var string|null $otherShop */
/** @var array $options */
/** @var array $documents */
/** @var int $maxMb */
/** @var int $maxFiles */
/** @var array $finishing */
use App\Services\CartService;
use App\Services\DocumentService;

$mode = $service['input_mode'];
$chosenFinishing = array_map('intval', (array) ((App\Core\Session::flashed('old') ?? [])['finishing'] ?? []));
?>
<a class="ep-back" href="<?= e(url('/shops/' . $service['shop_id'])) ?>"><span class="ep-ico i-arrow-left" aria-hidden="true"></span>Back to <?= e($service['shop_name']) ?></a>
<div class="mt-3"><?= App\Core\View::capture('partials/order_steps', ['step' => 2]) ?></div>
<h1 class="h4 fw-bold mt-2 mb-1"><?= e($service['service_name']) ?></h1>
<p class="small text-muted-ep mb-4"><?= e($service['category_name']) ?> · <?= e($service['shop_name']) ?> · Pickup only, pay at the shop</p>

<?php if ($otherShop !== null): ?>
  <div class="alert alert-warning">Your cart has items from <strong><?= e($otherShop) ?></strong>. A cart holds one shop. <a href="<?= e(url('/cart')) ?>">Go to your cart</a> to check out or empty it first.</div>
<?php endif; ?>

<form method="post" action="<?= e(url('/cart/items')) ?>" enctype="multipart/form-data" class="card" novalidate>
  <div class="card-body">
    <?= csrf_field() ?>
    <input type="hidden" name="service_id" value="<?= e($service['service_id']) ?>">

    <div class="mb-3">
      <label class="form-label" for="service_price_id">Paper, color and sides</label>
      <select class="form-select" id="service_price_id" name="service_price_id" required>
        <?php foreach ($options as $o): ?>
          <option value="<?= e($o['service_price_id']) ?>"<?= old('service_price_id') === (string) $o['service_price_id'] ? ' selected' : '' ?>><?= e(spec($o)) ?> · <?= e(peso($o['price_per_page'])) ?> per page</option>
        <?php endforeach; ?>
      </select>
    </div>

    <?php if ($mode === 'no_file'): ?>
      <div class="mb-3">
        <label class="form-label" for="typed_pages">Pages of your original</label>
        <input class="form-control" style="max-width: 10rem" type="number" id="typed_pages" name="typed_pages" min="1" max="<?= e(DocumentService::MAX_TYPED_PAGES) ?>" value="<?= e(old('typed_pages')) ?>" required>
        <div class="form-text">Bring the original to the shop. The shop counts the pages before it confirms your order.</div>
      </div>
    <?php else: ?>
      <fieldset class="mb-3">
        <legend class="form-label fs-6"><?= $mode === 'image_only' ? 'Photo (JPG or PNG)' : 'File' ?></legend>
        <?php if ($documents !== []): ?>
          <label class="form-label small" for="document_id">One of your files</label>
          <select class="form-select mb-2" id="document_id" name="document_id">
            <option value="">Choose a file…</option>
            <?php foreach ($documents as $d): ?>
              <option value="<?= e($d['document_id']) ?>"<?= old('document_id') === (string) $d['document_id'] ? ' selected' : '' ?>><?= e($d['original_name']) ?> (<?= e($d['page_count']) ?> page<?= (int) $d['page_count'] === 1 ? '' : 's' ?><?= (int) $d['page_count_verified'] !== 1 ? ', unverified' : '' ?>)</option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        <label class="form-label small" for="files"><?= $documents === [] ? 'Upload files' : 'Or upload new ones' ?> (up to <?= e($maxFiles) ?> files, <?= e($maxMb) ?> MB each)</label>
        <input class="form-control" type="file" id="files" name="files[]" multiple data-max-files="<?= e($maxFiles) ?>" aria-describedby="files-help" accept="<?= $mode === 'image_only' ? '.jpg,.jpeg,.png,image/jpeg,image/png' : '.pdf,.docx,.jpg,.jpeg,.png' ?>">
        <div class="form-text" id="files-help">Choose files again to add more. Each file becomes its own cart item, with the options below.</div>
      </fieldset>
      <?php if ($mode === 'any_document'): ?>
        <div class="mb-3">
          <label class="form-label" for="page_selection">Pages to print</label>
          <input class="form-control" id="page_selection" name="page_selection" maxlength="100" placeholder="All pages" value="<?= e(old('page_selection')) ?>">
          <div class="form-text">Leave empty for all pages, or type pages and ranges, like 1-5, 8, 10-12. With more than one file, leave it empty.</div>
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <div class="mb-3">
      <label class="form-label" for="copies">Copies</label>
      <input class="form-control" style="max-width: 8rem" type="number" id="copies" name="copies" min="1" max="<?= e(CartService::MAX_COPIES) ?>" value="<?= e(old('copies', '1')) ?>" required>
    </div>

    <?php if ($finishing !== []): ?>
      <fieldset class="mb-3">
        <legend class="form-label fs-6">Finishing (optional)</legend>
        <?php foreach ($finishing as $f): $id = 'fin-' . $f['finishing_option_id']; ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="<?= e($id) ?>" name="finishing[]" value="<?= e($f['finishing_option_id']) ?>"<?= in_array((int) $f['finishing_option_id'], $chosenFinishing, true) ? ' checked' : '' ?>>
            <label class="form-check-label" for="<?= e($id) ?>"><?= e($f['option_name']) ?> · <?= e(peso($f['unit_price'])) ?> <?= $f['price_unit'] === 'per_copy' ? 'per copy' : 'per sheet' ?></label>
          </div>
        <?php endforeach; ?>
      </fieldset>
    <?php endif; ?>

    <p class="small text-muted-ep">The price is worked out in your cart with the shop's current prices.</p>
    <button class="btn btn-primary" type="submit"<?= $otherShop !== null ? ' disabled' : '' ?>>Add to cart</button>
  </div>
</form>
