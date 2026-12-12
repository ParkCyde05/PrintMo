<?php
/** @var array $service */
/** @var array $prices */
/** @var array $sizes */
/** @var array $types */
?>
<a class="ep-back" href="<?= e(url('/shop/services')) ?>"><span class="ep-ico i-arrow-left" aria-hidden="true"></span>Back to all services</a>
<h1 class="h4 fw-bold mt-2 mb-4"><?= e($service['service_name']) ?> <span class="chip ms-1"><?= e($service['category_name']) ?></span></h1>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Service</div>
      <div class="card-body">
        <form method="post" action="<?= e(url('/shop/services/' . $service['service_id'])) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="service_name">Name</label>
            <input class="form-control<?= invalid('service_name') ?>" id="service_name" name="service_name" value="<?= e(old('service_name', $service['service_name'])) ?>" maxlength="100" required>
            <?= feedback('service_name') ?>
          </div>
          <div class="mb-3">
            <label class="form-label" for="description">Description</label>
            <textarea class="form-control<?= invalid('description') ?>" id="description" name="description" rows="3" maxlength="500"><?= e(old('description', (string) $service['description'])) ?></textarea>
            <?= feedback('description') ?>
          </div>
          <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="is_available" name="is_available" value="1" <?= (int) $service['is_available'] === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_available">Available to customers</label>
          </div>
          <button class="btn btn-primary" type="submit">Save service</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card mb-4">
      <div class="card-header">Prices (per printed page, one side)</div>
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead><tr><th>Paper</th><th>Color</th><th>Sides</th><th>Stock</th><th style="width: 30%">Price and status</th></tr></thead>
          <tbody>
            <?php foreach ($prices as $p): ?>
              <tr>
                <td><?= e($p['size_name'] . ' · ' . $p['type_name']) ?></td>
                <td><?= $p['color_mode'] === 'bw' ? 'Black and white' : 'Color' ?></td>
                <td><?= e(label($p['sides'])) ?></td>
                <td><?= (int) $p['is_paper'] !== 1 ? 'No paper' : ($p['sheets_on_hand'] === null || (int) $p['sheets_on_hand'] === 0 ? '<span class="badge status-cancelled">no stock</span>' : e($p['sheets_on_hand']) . ' sheets') ?></td>
                <td>
                  <form class="d-flex gap-2 align-items-center" method="post" action="<?= e(url('/shop/prices/' . $p['service_price_id'])) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="service_id" value="<?= e($service['service_id']) ?>">
                    <label class="visually-hidden" for="price-<?= e($p['service_price_id']) ?>">Price per page</label>
                    <input class="form-control form-control-sm" style="max-width: 6rem" id="price-<?= e($p['service_price_id']) ?>" name="price_per_page" value="<?= e($p['price_per_page']) ?>" inputmode="decimal">
                    <div class="form-check mb-0">
                      <input class="form-check-input" type="checkbox" name="is_available" value="1" id="avail-<?= e($p['service_price_id']) ?>" <?= (int) $p['is_available'] === 1 ? 'checked' : '' ?>>
                      <label class="form-check-label small" for="avail-<?= e($p['service_price_id']) ?>">on</label>
                    </div>
                    <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if ($prices === []): ?>
              <tr><td colspan="5" class="text-muted-ep">No prices yet. Customers can't order this service until you add one.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Add a price option</div>
      <div class="card-body">
        <form method="post" action="<?= e(url('/shop/services/' . $service['service_id'] . '/prices')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="row g-3 align-items-end">
            <div class="col-sm-6 col-md-3">
              <label class="form-label" for="paper_size_id">Paper size</label>
              <select class="form-select<?= invalid('paper_size_id') ?>" id="paper_size_id" name="paper_size_id">
                <?php foreach ($sizes as $s): ?><option value="<?= e($s['paper_size_id']) ?>"><?= e($s['size_name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-6 col-md-3">
              <label class="form-label" for="paper_type_id">Paper type</label>
              <select class="form-select" id="paper_type_id" name="paper_type_id">
                <?php foreach ($types as $t): ?><option value="<?= e($t['paper_type_id']) ?>"><?= e($t['type_name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-4 col-md-2">
              <label class="form-label" for="color_mode">Color</label>
              <select class="form-select" id="color_mode" name="color_mode"><option value="bw">B&amp;W</option><option value="color">Color</option></select>
            </div>
            <div class="col-sm-4 col-md-2">
              <label class="form-label" for="sides">Sides</label>
              <select class="form-select" id="sides" name="sides"><option value="single">Single</option><option value="double">Double</option></select>
            </div>
            <div class="col-sm-4 col-md-2">
              <label class="form-label" for="price_per_page">₱ per page</label>
              <input class="form-control<?= invalid('price_per_page') ?>" id="price_per_page" name="price_per_page" value="<?= e(old('price_per_page')) ?>" inputmode="decimal" placeholder="2.00">
            </div>
          </div>
          <?php if (field_error('paper_size_id') !== '' || field_error('price_per_page') !== ''): ?>
            <div class="text-danger small mt-2"><?= e(field_error('paper_size_id') ?: field_error('price_per_page')) ?></div>
          <?php endif; ?>
          <button class="btn btn-primary mt-3" type="submit">Add price</button>
        </form>
      </div>
    </div>
  </div>
</div>
