<?php
/** @var array $statuses */
/** @var string $status */
/** @var array $customers */
?>
<h1 class="h4 fw-bold mb-3">Verifications</h1>
<nav class="ep-tabs mb-4" aria-label="Filter by status">
  <?php foreach ($statuses as $s): ?>
    <a class="<?= $status === $s ? 'active' : '' ?>" href="<?= e(url('/admin/customers?status=' . $s)) ?>"<?= $status === $s ? ' aria-current="page"' : '' ?>><?= e(label($s)) ?></a>
  <?php endforeach; ?>
  <a class="<?= $status === '' ? 'active' : '' ?>" href="<?= e(url('/admin/customers?status=all')) ?>"<?= $status === '' ? ' aria-current="page"' : '' ?>>All</a>
</nav>

<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>Applicant</th><th>Submitted</th><th>Details</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></div>
              <div class="small text-muted-ep"><?= e($c['email']) ?><?= $c['phone'] ? ' · ' . e($c['phone']) : '' ?></div>
            </td>
            <td><?= e(when($c['registered_at'])) ?></td>
            <td>
              <details class="ep-review">
                <summary class="btn btn-sm btn-outline-primary">Review</summary>
                <dl class="small mt-2 mb-2">
                  <dt>Type</dt><dd><?= e(label($c['customer_type'])) ?></dd>
                  <dt>School ID number</dt><dd><?= e($c['school_id_number']) ?></dd>
                  <?php if ($c['rejection_reason']): ?>
                    <dt>Rejection reason</dt><dd class="text-wrap"><?= e($c['rejection_reason']) ?></dd>
                  <?php endif; ?>
                </dl>
                <a href="<?= e(url('/files/verification/' . $c['id_photo_file_id'])) ?>" target="_blank" rel="noopener">
                  <img src="<?= e(url('/files/verification/' . $c['id_photo_file_id'])) ?>" alt="School ID photo of <?= e($c['first_name']) ?>" class="img-fluid rounded border" style="max-height: 220px" loading="lazy">
                </a>
              </details>
            </td>
            <td>
              <?php if ($c['verification_status'] === 'unverified'): ?>
                <div class="d-flex flex-wrap gap-2 align-items-start">
                  <form method="post" action="<?= e(url('/admin/customers/' . $c['user_id'] . '/verify')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-approve" type="submit">Approve</button>
                  </form>
                  <form method="post" action="<?= e(url('/admin/customers/' . $c['user_id'] . '/reject')) ?>" class="d-flex gap-2">
                    <?= csrf_field() ?>
                    <label class="visually-hidden" for="reason-<?= e($c['user_id']) ?>">Reason</label>
                    <input class="form-control form-control-sm" id="reason-<?= e($c['user_id']) ?>" name="reason" maxlength="255" placeholder="Reason, e.g. photo is blurry" required>
                    <button class="btn btn-sm btn-danger" type="submit">Reject</button>
                  </form>
                </div>
              <?php else: ?>
                <span class="badge status-<?= e($c['verification_status']) ?>"><?= e(label($c['verification_status'])) ?></span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($customers === []): ?>
          <tr><td colspan="4" class="text-muted-ep">No customers here.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
