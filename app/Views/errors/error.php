<?php
/** @var int $status */
/** @var string $message */
/** @var string|null $details */
?>
<div class="card mx-auto" style="max-width: 560px">
  <div class="card-body p-4 text-center">
    <p class="display-6 fw-bold text-primary mb-1"><?= e($status) ?></p>
    <p class="lead"><?= e($message) ?></p>
    <a class="btn btn-primary" href="<?= e(url('/')) ?>">Go to the home page</a>
    <?php if ($details !== null): ?>
      <pre class="text-start small mt-4 p-3 bg-body-tertiary rounded"><?= e($details) ?></pre>
    <?php endif; ?>
  </div>
</div>
