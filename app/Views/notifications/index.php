<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <h1 class="h4 fw-bold mb-0">Notifications</h1>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <a class="chip<?= $unreadOnly ? '' : ' active' ?>" href="<?= e(url('/notifications')) ?>">All</a>
    <a class="chip<?= $unreadOnly ? ' active' : '' ?>" href="<?= e(url('/notifications?show=unread')) ?>">Unread</a>
    <form method="post" action="<?= e(url('/notifications/read-all')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn-sm btn-outline-primary" type="submit">Mark all read</button>
    </form>
  </div>
</div>
<?php if ($notifications === []): ?>
  <div class="card"><div class="card-body text-muted-ep"><?= $unreadOnly ? 'No unread notifications.' : 'No notifications yet.' ?></div></div>
<?php else: ?>
  <div class="list-group">
    <?php foreach ($notifications as $n): $unread = (int) $n['is_read'] === 0; ?>
      <form method="post" action="<?= e(url('/notifications/' . $n['notification_id'] . '/read')) ?>" class="list-group-item list-group-item-action p-0<?= $unread ? ' border-start border-4 border-primary' : '' ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn w-100 text-start p-3">
          <div class="d-flex justify-content-between gap-3">
            <span class="<?= $unread ? 'fw-bold' : 'fw-semibold' ?>"><?= e($n['title']) ?></span>
            <span class="small text-muted-ep text-nowrap"><?= e(when($n['created_at'])) ?></span>
          </div>
          <div class="small"><?= e($n['message']) ?></div>
          <?php if ($unread): ?><span class="visually-hidden">Unread.</span><?php endif; ?>
        </button>
      </form>
    <?php endforeach; ?>
  </div>
  <p class="small text-muted-ep mt-2">Showing the latest 100.</p>
<?php endif; ?>
