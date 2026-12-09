<?php
/** @var array $options */
/** @var array $kinds */
/** @var array $units */
?>
<h1 class="h4 fw-bold mb-1">Finishing options</h1>
<p class="text-muted-ep mb-4">Per copy: charged once per copy (e.g. staple, binding). Per sheet: charged for every sheet of paper (e.g. lamination).</p>
<div class="card mb-4">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>Name</th><th>Kind</th><th>Charged</th><th>Price</th><th>Extra minutes</th><th>On</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($options as $o): $f = 'f' . $o['finishing_option_id']; ?>
          <tr>
            <td><input form="<?= e($f) ?>" class="form-control form-control-sm" name="option_name" value="<?= e($o['option_name']) ?>" maxlength="60" aria-label="Name"></td>
            <td>
              <select form="<?= e($f) ?>" class="form-select form-select-sm" name="kind" aria-label="Kind">
                <?php foreach ($kinds as $k): ?><option value="<?= e($k) ?>" <?= $o['kind'] === $k ? 'selected' : '' ?>><?= e(label($k)) ?></option><?php endforeach; ?>
              </select>
            </td>
            <td>
              <select form="<?= e($f) ?>" class="form-select form-select-sm" name="price_unit" aria-label="Charged">
                <?php foreach ($units as $value => $text): ?><option value="<?= e($value) ?>" <?= $o['price_unit'] === $value ? 'selected' : '' ?>><?= e($text) ?></option><?php endforeach; ?>
              </select>
            </td>
            <td><input form="<?= e($f) ?>" class="form-control form-control-sm" style="max-width: 6rem" name="unit_price" value="<?= e($o['unit_price']) ?>" inputmode="decimal" aria-label="Price"></td>
            <td><input form="<?= e($f) ?>" class="form-control form-control-sm" style="max-width: 5rem" name="extra_minutes" value="<?= e($o['extra_minutes']) ?>" inputmode="numeric" aria-label="Extra minutes"></td>
            <td><input form="<?= e($f) ?>" class="form-check-input" type="checkbox" name="is_available" value="1" <?= (int) $o['is_available'] === 1 ? 'checked' : '' ?> aria-label="Available"></td>
            <td>
              <form id="<?= e($f) ?>" method="post" action="<?= e(url('/shop/finishing/' . $o['finishing_option_id'])) ?>">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($options === []): ?>
          <tr><td colspan="7" class="text-muted-ep">No finishing options yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header">Add a finishing option</div>
  <div class="card-body">
    <form method="post" action="<?= e(url('/shop/finishing')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="row g-3 align-items-end">
        <div class="col-md-3">
          <label class="form-label" for="option_name">Name</label>
          <input class="form-control<?= invalid('option_name') ?>" id="option_name" name="option_name" value="<?= e(old('option_name')) ?>" maxlength="60" placeholder="e.g. Soft binding">
          <?= feedback('option_name') ?>
        </div>
        <div class="col-md-2">
          <label class="form-label" for="kind">Kind</label>
          <select class="form-select" id="kind" name="kind"><?php foreach ($kinds as $k): ?><option value="<?= e($k) ?>"><?= e(label($k)) ?></option><?php endforeach; ?></select>
        </div>
        <div class="col-md-2">
          <label class="form-label" for="price_unit">Charged</label>
          <select class="form-select" id="price_unit" name="price_unit"><?php foreach ($units as $value => $text): ?><option value="<?= e($value) ?>"><?= e($text) ?></option><?php endforeach; ?></select>
        </div>
        <div class="col-md-2">
          <label class="form-label" for="unit_price">Price (₱)</label>
          <input class="form-control<?= invalid('unit_price') ?>" id="unit_price" name="unit_price" value="<?= e(old('unit_price')) ?>" inputmode="decimal">
          <?= feedback('unit_price') ?>
        </div>
        <div class="col-md-2">
          <label class="form-label" for="extra_minutes">Extra minutes</label>
          <input class="form-control<?= invalid('extra_minutes') ?>" id="extra_minutes" name="extra_minutes" value="<?= e(old('extra_minutes', '0')) ?>" inputmode="numeric">
          <?= feedback('extra_minutes') ?>
        </div>
        <div class="col-md-1"><button class="btn btn-primary btn-round" type="submit" aria-label="Add finishing option">+</button></div>
      </div>
    </form>
  </div>
</div>
