<?php
/** @var array $logs */
?>
<h1 class="h4 fw-bold mb-4">Account history</h1>
<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>When</th><th>What happened</th><th>Details</th><th>IP address</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td class="text-nowrap"><?= e(when($log['created_at'])) ?></td>
            <td><?= e(label($log['action'])) ?></td>
            <td><?= e($log['detail'] ?? '') ?></td>
            <td class="small text-muted-ep"><?= e($log['ip_address'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($logs === []): ?>
          <tr><td colspan="4" class="text-muted-ep">Nothing yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
