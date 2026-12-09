<?php
/** @var array $statuses */
/** @var string $status */
/** @var array $shops */
?>
<h1 class="h4 fw-bold mb-3">Shops</h1>
<nav class="ep-tabs mb-4" aria-label="Filter by status">
  <?php foreach ($statuses as $s): ?>
    <a class="<?= $status === $s ? 'active' : '' ?>" href="<?= e(url('/admin/shops?status=' . $s)) ?>"<?= $status === $s ? ' aria-current="page"' : '' ?>><?= e(label($s)) ?></a>
  <?php endforeach; ?>
  <a class="<?= $status === '' ? 'active' : '' ?>" href="<?= e(url('/admin/shops?status=all')) ?>"<?= $status === '' ? ' aria-current="page"' : '' ?>>All</a>
</nav>
<?php if ($shops === []): ?>
  <div class="card"><div class="card-body text-muted-ep">No shops here.</div></div>
<?php endif; ?>
<div class="row g-3">
  <?php foreach ($shops as $shop): ?>
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
              <h2 class="h6 fw-bold mb-1"><?= e($shop['shop_name']) ?></h2>
              <div class="small text-muted-ep">Owner: <?= e($shop['first_name'] . ' ' . $shop['last_name']) ?> · <?= e($shop['email']) ?></div>
            </div>
            <div class="text-end">
              <span class="badge status-<?= e($shop['verification_status']) ?>"><?= e(label($shop['verification_status'])) ?></span>
              <?php if ((int) $shop['is_active'] !== 1): ?><span class="badge status-cancelled">Deactivated</span><?php endif; ?>
            </div>
          </div>
          <dl class="row small mt-3 mb-2">
            <dt class="col-4">Address</dt><dd class="col-8"><?= e($shop['address_line'] . ', ' . $shop['barangay'] . ', ' . $shop['city']) ?></dd>
            <dt class="col-4">Contact</dt><dd class="col-8"><?= e($shop['contact_number']) ?></dd>
            <dt class="col-4">Permit number</dt><dd class="col-8"><?= e($shop['permit_number']) ?></dd>
            <dt class="col-4">Registered</dt><dd class="col-8"><?= e(when($shop['created_at'])) ?></dd>
            <?php if ($shop['rejection_reason']): ?>
              <dt class="col-4">Rejection reason</dt><dd class="col-8"><?= e($shop['rejection_reason']) ?></dd>
            <?php endif; ?>
          </dl>
          <a href="<?= e(url('/files/verification/' . $shop['permit_file_id'])) ?>" target="_blank" rel="noopener">
            <img src="<?= e(url('/files/verification/' . $shop['permit_file_id'])) ?>" alt="Business permit of <?= e($shop['shop_name']) ?>" class="img-fluid rounded border mb-3" style="max-height: 220px" loading="lazy">
          </a>
          <div class="d-flex flex-wrap gap-2 align-items-start">
            <?php if ($shop['verification_status'] === 'pending'): ?>
              <form method="post" action="<?= e(url('/admin/shops/' . $shop['shop_id'] . '/verify')) ?>">
                <?= csrf_field() ?>
                <button class="btn btn-primary" type="submit">Verify</button>
              </form>
              <form method="post" action="<?= e(url('/admin/shops/' . $shop['shop_id'] . '/reject')) ?>" class="d-flex gap-2 flex-grow-1">
                <?= csrf_field() ?>
                <label class="visually-hidden" for="reason-<?= e($shop['shop_id']) ?>">Reason</label>
                <input class="form-control" id="reason-<?= e($shop['shop_id']) ?>" name="reason" maxlength="255" placeholder="Reason, e.g. permit expired" required>
                <button class="btn btn-outline-danger" type="submit">Reject</button>
              </form>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/admin/shops/' . $shop['shop_id'] . '/toggle')) ?>" data-confirm="<?= (int) $shop['is_active'] === 1 ? 'Deactivate this shop? Customers will no longer see it.' : 'Activate this shop?' ?>">
              <?= csrf_field() ?>
              <button class="btn <?= (int) $shop['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>" type="submit"><?= (int) $shop['is_active'] === 1 ? 'Deactivate shop' : 'Activate shop' ?></button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
