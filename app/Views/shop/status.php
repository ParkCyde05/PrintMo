<?php
/** @var array $shop */
/** @var bool $isOwner */
?>
<div class="card mx-auto" style="max-width: 720px">
  <div class="card-body p-4">
    <?php if ($shop === null): ?>
      <h1 class="h5 fw-bold">No shop</h1>
      <p class="mb-0">This account is not linked to a shop. Please contact the admin.</p>
    <?php else: ?>
      <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
        <h1 class="h5 fw-bold mb-0"><?= e($shop['shop_name']) ?></h1>
        <span class="badge status-<?= e($shop['verification_status']) ?>"><?= e(label($shop['verification_status'])) ?></span>
      </div>
      <?php if ((int) $shop['is_active'] !== 1): ?>
        <div class="alert alert-danger">The admin deactivated this shop. Customers can't see it. Please contact the admin.</div>
      <?php endif; ?>
      <?php if ($shop['verification_status'] === 'pending'): ?>
        <p>Thank you for registering. The admin is checking your business permit. You will get a notification when your shop is verified; then you can add your services, prices and paper stock.</p>
      <?php elseif ($shop['verification_status'] === 'rejected'): ?>
        <div class="alert alert-warning">Your shop was not verified. Reason: <?= e($shop['rejection_reason']) ?></div>
        <?php if ($isOwner): ?>
          <h2 class="h6 fw-bold">Send a new permit</h2>
          <form method="post" action="<?= e(url('/shop/resubmit')) ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="permit_number">Business permit number</label>
                <input class="form-control<?= invalid('permit_number') ?>" id="permit_number" name="permit_number" value="<?= e(old('permit_number', $shop['permit_number'])) ?>" maxlength="50" required>
                <?= feedback('permit_number') ?>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="permit_photo">New permit photo (JPG or PNG)</label>
                <input class="form-control<?= invalid('permit_photo') ?>" type="file" id="permit_photo" name="permit_photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                <?= feedback('permit_photo') ?>
              </div>
            </div>
            <button class="btn btn-primary mt-3" type="submit">Send for review</button>
          </form>
        <?php endif; ?>
      <?php elseif ((int) $shop['is_active'] === 1): ?>
        <p>Your shop is verified and active.</p>
        <a class="btn btn-primary" href="<?= e(url('/shop/orders')) ?>">Go to orders</a>
      <?php endif; ?>
      <?php if ($isOwner): ?>
        <p class="small text-muted-ep mt-3 mb-0">Permit photo: <a href="<?= e(url('/files/verification/' . $shop['permit_file_id'])) ?>" target="_blank" rel="noopener">view</a></p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
