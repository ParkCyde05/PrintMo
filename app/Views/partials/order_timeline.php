<?php
/** @var array $history */
// The status history of one order (M2-08). $history from Orders::history(). ?>
<div class="card mb-4">
  <div class="card-header">Timeline</div>
  <ul class="list-group list-group-flush small">
    <?php foreach ($history as $h): ?>
      <li class="list-group-item">
        <span class="badge status-<?= e($h['to_status']) ?>"><?= e(label($h['to_status'])) ?></span>
        <span class="text-muted-ep ms-1"><?= e(when($h['created_at'])) ?></span>
        <span class="text-muted-ep">· <?= $h['changed_by_user_id'] === null ? 'automatic' : e($h['first_name'] . ' ' . $h['last_name'] . ' (' . ($h['role'] === 'shop_staff' ? 'shop staff' : $h['role']) . ')') ?></span>
        <?php if ($h['note'] !== null): ?><div><?= e($h['note']) ?></div><?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
