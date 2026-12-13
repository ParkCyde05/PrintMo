<?php
/** A chat: the messages, oldest first, then the form. Used by the admin conversations and both order pages. */
/** @var array $messages rows with sender_user_id, first_name, last_name, role, body, created_at */
/** @var string $action where the form posts */
/** @var string|null $heading card header; null = none */
/** @var string|null $shopName shown instead of the person's name for shop messages (the customer's view) */

use App\Core\Auth;
use App\Services\MessageService;

$heading ??= null;
$shopName ??= null;
?>
<div class="card mb-4" id="messages">
  <?php if ($heading !== null): ?><div class="card-header"><?= e($heading) ?></div><?php endif; ?>
  <div class="card-body">
    <div class="d-flex flex-column gap-2 mb-3">
      <?php if ($messages === []): ?>
        <p class="small text-muted-ep mb-0">No messages yet.</p>
      <?php endif; ?>
      <?php foreach ($messages as $m):
          $mine = (int) $m['sender_user_id'] === Auth::id();
          $who = match (true) {
              $mine                    => 'You',
              $m['role'] === 'admin'   => 'PrintMo admin',
              $shopName !== null && $m['role'] !== 'customer' => $shopName,
              default                  => $m['first_name'] . ' ' . $m['last_name'],
          }; ?>
        <div class="col-11 col-md-9 p-3 rounded-3 <?= $mine ? 'align-self-end bg-primary-subtle' : 'align-self-start bg-body-secondary' ?>">
          <div class="small text-muted-ep mb-1"><strong><?= e($who) ?></strong> · <?= e(when($m['created_at'])) ?></div>
          <div><?= nl2br(e($m['body'])) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <form method="post" action="<?= e(url($action)) ?>">
      <?= csrf_field() ?>
      <label class="form-label small" for="message-body">Your message</label>
      <textarea class="form-control" id="message-body" name="body" rows="3" maxlength="<?= MessageService::MAX_LENGTH ?>" required><?= e(old('body')) ?></textarea>
      <button class="btn btn-primary btn-sm mt-2" type="submit">Send</button>
    </form>
  </div>
</div>
