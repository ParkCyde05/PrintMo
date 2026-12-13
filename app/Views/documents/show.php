<?php
/** @var array $document */
/** @var bool $canReplace false once the file is in an order */
/** @var int $maxMb */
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
<?php if ($canReplace): ?>
  <form method="post" action="<?= e(url('/documents/' . $document['document_id'] . '/replace')) ?>" enctype="multipart/form-data" class="card mt-3" novalidate>
    <div class="card-body">
      <?= csrf_field() ?>
      <label class="form-label fw-semibold" for="replace-file">Replace this file</label>
      <div class="d-flex flex-wrap gap-2">
        <input class="form-control flex-grow-1 w-auto" type="file" id="replace-file" name="file" required aria-describedby="replace-help"
          accept=".pdf,.docx,.jpg,.jpeg,.png,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,image/jpeg,image/png">
        <button class="btn btn-outline-primary" type="submit">Replace</button>
      </div>
      <div class="form-text" id="replace-help">PDF, Word .docx, JPG or PNG, up to <?= e($maxMb) ?> MB. Cart items with this file will use the new one.</div>
    </div>
  </form>
<?php else: ?>
  <p class="small text-muted-ep mt-3 mb-0">This file is in an order, so it can't be replaced. Upload a new file on My files instead.</p>
<?php endif; ?>
