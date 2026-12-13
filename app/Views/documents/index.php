<?php
/** @var int $maxFiles */
/** @var int $maxMb */
/** @var array $documents */
use App\Services\DocumentService; ?>
<h1 class="h4 fw-bold mb-4">My files</h1>
<div class="card mb-4">
  <div class="card-body">
    <form method="post" action="<?= e(url('/documents')) ?>" enctype="multipart/form-data" class="row g-2 align-items-end" novalidate>
      <?= csrf_field() ?>
      <div class="col-md-9">
        <label class="form-label" for="files">Upload files (PDF, Word .docx, JPG, PNG; up to <?= e($maxFiles) ?> files, <?= e($maxMb) ?> MB each)</label>
        <input class="form-control" type="file" id="files" name="files[]" multiple data-max-files="<?= e($maxFiles) ?>" accept=".pdf,.docx,.jpg,.jpeg,.png,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,image/jpeg,image/png" required>
      </div>
      <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Upload</button></div>
    </form>
    <p class="small text-muted-ep mt-2 mb-0">Files are private: only you and the shop that prints your order can open them. Files are deleted automatically 30 days after the order is finished, or after 7 days if you never order them.</p>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>File</th><th>Type</th><th>Size</th><th>Pages</th><th>Uploaded</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($documents as $d): $expired = $d['file_deleted_at'] !== null; ?>
          <tr>
            <td class="text-break">
              <?php if ($expired): ?>
                <span class="text-muted-ep"><?= e($d['original_name']) ?></span> <span class="badge status-refunded">Expired</span>
              <?php else: ?>
                <a href="<?= e(url('/documents/' . $d['document_id'])) ?>"><?= e($d['original_name']) ?></a>
              <?php endif; ?>
              <?php if ((int) $d['in_cart'] === 1): ?><span class="badge status-confirmed">In cart</span><?php endif; ?>
              <?php if ((int) $d['order_count'] > 0): ?><span class="badge status-completed">Ordered</span><?php endif; ?>
            </td>
            <td><?= e(strtoupper($d['file_type'])) ?></td>
            <td class="text-nowrap"><?= e(number_format($d['size_bytes'] / 1048576, 2)) ?> MB</td>
            <td>
              <?= e($d['page_count']) ?>
              <?php if ((int) $d['page_count_verified'] !== 1): ?>
                <span class="badge status-pending" title="We could not count the pages. The shop will check the count.">unverified</span>
                <?php if (!$expired && (int) $d['order_count'] === 0): ?>
                  <form class="d-flex gap-1 mt-1" method="post" action="<?= e(url('/documents/' . $d['document_id'] . '/pages')) ?>">
                    <?= csrf_field() ?>
                    <label class="visually-hidden" for="pc-<?= e($d['document_id']) ?>">Number of pages</label>
                    <input class="form-control form-control-sm" style="max-width: 5rem" id="pc-<?= e($d['document_id']) ?>" name="page_count" inputmode="numeric" value="<?= e($d['page_count']) ?>" min="1" max="<?= e(DocumentService::MAX_TYPED_PAGES) ?>">
                    <button class="btn btn-sm btn-outline-primary" type="submit">Set</button>
                  </form>
                <?php endif; ?>
              <?php endif; ?>
            </td>
            <td class="text-nowrap small"><?= e(when($d['uploaded_at'])) ?></td>
            <td class="text-end">
              <?php if (!$expired): ?>
                <form method="post" action="<?= e(url('/documents/' . $d['document_id'] . '/delete')) ?>" data-confirm="Delete this file?">
                  <?= csrf_field() ?>
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($documents === []): ?>
          <tr><td colspan="6" class="text-muted-ep">No files yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
