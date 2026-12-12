<?php
/** @var array $services */
/** @var array $categories */
?>
<h1 class="h4 fw-bold mb-4">Services &amp; pricing</h1>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="card">
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead><tr><th>Service</th><th>Category</th><th>Price options</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($services as $s): ?>
              <tr>
                <td class="fw-semibold"><?= e($s['service_name']) ?></td>
                <td><?= e($s['category_name']) ?></td>
                <td><?= e($s['price_options']) ?><?= (int) $s['price_options'] === 0 ? ' <span class="badge status-pending">add prices</span>' : '' ?></td>
                <td><span class="badge <?= (int) $s['is_available'] === 1 ? 'status-completed' : 'status-cancelled' ?>"><?= (int) $s['is_available'] === 1 ? 'Available' : 'Unavailable' ?></span></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('/shop/services/' . $s['service_id'])) ?>">Edit and prices</a></td>
              </tr>
            <?php endforeach; ?>
            <?php if ($services === []): ?>
              <tr><td colspan="5" class="text-muted-ep">No services yet. Add your first service.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Add a service</div>
      <div class="card-body">
        <form method="post" action="<?= e(url('/shop/services')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="service_name">Name</label>
            <input class="form-control<?= invalid('service_name') ?>" id="service_name" name="service_name" value="<?= e(old('service_name')) ?>" maxlength="100" required placeholder="e.g. Thesis printing">
            <?= feedback('service_name') ?>
          </div>
          <div class="mb-3">
            <label class="form-label" for="category_id">Category</label>
            <select class="form-select<?= invalid('category_id') ?>" id="category_id" name="category_id">
              <?php foreach ($categories as $c): ?>
                <option value="<?= e($c['category_id']) ?>" <?= old('category_id') === (string) $c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <?= feedback('category_id') ?>
            <div class="form-text">Document printing takes PDF, Word and images; photo printing takes images; photocopying and scanning need no file. Price scanning on the "PDF file" paper type: it uses no paper stock.</div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="description">Description <span class="text-muted-ep">(optional)</span></label>
            <textarea class="form-control<?= invalid('description') ?>" id="description" name="description" rows="2" maxlength="500"><?= e(old('description')) ?></textarea>
            <?= feedback('description') ?>
          </div>
          <button class="btn btn-primary" type="submit">Add service</button>
        </form>
      </div>
    </div>
  </div>
</div>
