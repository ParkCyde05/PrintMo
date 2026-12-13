<?php
/** One conversation with the admins; the owner's page and the admin's reply page share it. */
/** @var string $title */
/** @var string $intro */
/** @var array $messages */
/** @var string $action where the form posts */
/** @var string|null $back the inbox link (admin only) */

use App\Core\Auth;
use App\Services\MessageService;
?>
<?php if ($back !== null): ?>
  <a class="ep-back" href="<?= e(url($back)) ?>"><span class="ep-ico i-arrow-left" aria-hidden="true"></span>Back to messages</a>
<?php endif; ?>
<h1 class="h4 fw-bold mb-1<?= $back !== null ? ' mt-2' : '' ?>"><?= e($title) ?></h1>
<p class="small text-muted-ep mb-4"><?= e($intro) ?></p>

<div class="card mb-3">
  <div class="card-body d-flex flex-column gap-2">
    <?php if ($messages === []): ?>
      <p class="text-muted-ep mb-0">No messages yet.</p>
    <?php endif; ?>
    <?php foreach ($messages as $m): $mine = (int) $m['sender_user_id'] === Auth::id(); ?>
      <div class="col-11 col-md-8 p-3 rounded-3 <?= $mine ? 'align-self-end bg-primary-subtle' : 'align-self-start bg-body-secondary' ?>">
        <div class="small text-muted-ep mb-1">
          <strong><?= e($mine ? 'You' : ($m['role'] === 'admin' ? 'PrintMo admin' : $m['first_name'] . ' ' . $m['last_name'])) ?></strong>
          · <?= e(when($m['created_at'])) ?>
        </div>
        <div><?= nl2br(e($m['body'])) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<form method="post" action="<?= e(url($action)) ?>" class="card">
  <div class="card-body">
    <?= csrf_field() ?>
    <label class="form-label" for="body">Your message</label>
    <textarea class="form-control" id="body" name="body" rows="3" maxlength="<?= MessageService::MAX_LENGTH ?>" required><?= e(old('body')) ?></textarea>
    <button class="btn btn-primary mt-2" type="submit">Send</button>
  </div>
</form>
