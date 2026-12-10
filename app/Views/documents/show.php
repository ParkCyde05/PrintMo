<?php
/** @var array $document */
$fileUrl = url('/files/documents/' . $document['document_id']); ?>
<a class="ep-back" href="<?= e(url('/documents')) ?>"><span class="ep-ico i-arrow-left" aria-hidden="true"></span>Back to my files</a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 mb-3">
  <h1 class="h5 fw-bold mb-0 text-break"><?= e($document['original_name']) ?></h1>
  <?php if ($document['file_deleted_at'] === null): ?>
    <a class="btn btn-outline-primary btn-sm" href="<?= e($fileUrl . '?download=1') ?>">Download</a>
  <?php endif; ?>
</div>
<p class="small text-muted-ep">
  <?= e(strtoupper($document['file_type'])) ?> · <?= e(number_format($document['size_bytes'] / 1048576, 2)) ?> MB ·
  <?= e($document['page_count']) ?> page(s)<?= (int) $document['page_count_verified'] !== 1 ? ' (unverified)' : '' ?> ·
  uploaded <?= e(when($document['uploaded_at'])) ?>
</p>
<div class="card">
  <div class="card-body">
    <?php if ($document['file_deleted_at'] !== null): ?>
      <p class="mb-0">This file expired and was deleted on <?= e(when($document['file_deleted_at'])) ?>. Upload it again to print it.</p>
    <?php elseif (in_array($document['file_type'], ['jpg', 'png'], true)): ?>
      <img src="<?= e($fileUrl) ?>" alt="Preview of <?= e($document['original_name']) ?>" class="img-fluid rounded">
    <?php elseif ($document['file_type'] === 'pdf'): ?>
      <iframe class="preview-frame" src="<?= e($fileUrl) ?>" title="Preview of <?= e($document['original_name']) ?>"></iframe>
    <?php else: ?>
      <p class="mb-0">Word files can't be previewed in the browser. Use Download to open it on your device.</p>
    <?php endif; ?>
  </div>
</div>
