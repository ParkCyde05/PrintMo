<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <h1 class="h4 fw-bold mb-0">Customer verification</h1>
  <div class="d-flex flex-wrap gap-2">
    <?php foreach ($statuses as $s): ?>
      <a class="chip<?= $status === $s ? ' active' : '' ?>" href="<?= e(url('/admin/customers?status=' . $s)) ?>"><?= e(label($s)) ?></a>
    <?php endforeach; ?>
    <a class="chip<?= $status === '' ? ' active' : '' ?>" href="<?= e(url('/admin/customers?status=all')) ?>">All</a>
  </div>
</div>

<?php if ($customers === []): ?>
  <div class="card"><div class="card-body text-muted-ep">No customers here.</div></div>
<?php endif; ?>
<div class="row g-3">
  <?php foreach ($customers as $c): ?>
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
              <h2 class="h6 fw-bold mb-1"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></h2>
              <div class="small text-muted-ep"><?= e($c['email']) ?><?= $c['phone'] ? ' · ' . e($c['phone']) : '' ?></div>
            </div>
            <span class="badge status-<?= e($c['verification_status']) ?>"><?= e(label($c['verification_status'])) ?></span>
          </div>
          <dl class="row small mt-3 mb-2">
            <dt class="col-5">Type</dt><dd class="col-7"><?= e(label($c['customer_type'])) ?></dd>
            <dt class="col-5">School ID number</dt><dd class="col-7"><?= e($c['school_id_number']) ?></dd>
            <dt class="col-5">Registered</dt><dd class="col-7"><?= e(when($c['registered_at'])) ?></dd>
            <?php if ($c['rejection_reason']): ?>
              <dt class="col-5">Rejection reason</dt><dd class="col-7"><?= e($c['rejection_reason']) ?></dd>
            <?php endif; ?>
          </dl>
          <a href="<?= e(url('/files/verification/' . $c['id_photo_file_id'])) ?>" target="_blank" rel="noopener">
            <img src="<?= e(url('/files/verification/' . $c['id_photo_file_id'])) ?>" alt="School ID photo of <?= e($c['first_name']) ?>" class="img-fluid rounded border mb-3" style="max-height: 220px" loading="lazy">
          </a>
          <?php if ($c['verification_status'] === 'unverified'): ?>
            <div class="d-flex flex-wrap gap-2 align-items-start">
              <form method="post" action="<?= e(url('/admin/customers/' . $c['user_id'] . '/verify')) ?>">
                <?= csrf_field() ?>
                <button class="btn btn-primary" type="submit">Verify</button>
              </form>
              <form method="post" action="<?= e(url('/admin/customers/' . $c['user_id'] . '/reject')) ?>" class="d-flex gap-2 flex-grow-1">
                <?= csrf_field() ?>
                <label class="visually-hidden" for="reason-<?= e($c['user_id']) ?>">Reason</label>
                <input class="form-control" id="reason-<?= e($c['user_id']) ?>" name="reason" maxlength="255" placeholder="Reason, e.g. photo is blurry" required>
                <button class="btn btn-outline-danger" type="submit">Reject</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
