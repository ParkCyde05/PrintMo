<?php
/** @var array $threads */
?>
<h1 class="h4 fw-bold mb-3">Messages</h1>
<?php if ($threads === []): ?>
  <div class="card"><div class="card-body text-muted-ep">No messages yet. Customers and merchants write to you from their Messages page.</div></div>
<?php else: ?>
  <div class="card">
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead><tr><th>From</th><th>Last message</th><th>When</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($threads as $t): ?>
            <tr>
              <td>
                <a class="fw-semibold" href="<?= e(url('/admin/messages/' . $t['user_id'])) ?>"><?= e($t['first_name'] . ' ' . $t['last_name']) ?></a>
                <div class="small text-muted-ep"><?= e(label($t['role'])) ?> · <?= e($t['email']) ?></div>
              </td>
              <td class="small"><?= e(mb_strimwidth($t['body'], 0, 120, '…')) ?></td>
              <td class="small text-nowrap"><?= e(when($t['created_at'])) ?></td>
              <td><?= (int) $t['waiting'] === 1 ? '<span class="badge text-bg-warning">Needs a reply</span>' : '<span class="badge text-bg-light">Answered</span>' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
