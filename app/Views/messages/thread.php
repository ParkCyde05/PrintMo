<?php
/** One conversation with the admins; the owner's page and the admin's reply page share it. */
/** @var string $title */
/** @var string $intro */
/** @var array $messages */
/** @var string $action where the form posts */
/** @var string|null $back the inbox link (admin only) */
?>
<?php if ($back !== null): ?>
  <a class="ep-back" href="<?= e(url($back)) ?>"><span class="ep-ico i-arrow-left" aria-hidden="true"></span>Back to messages</a>
<?php endif; ?>
<h1 class="h4 fw-bold mb-1<?= $back !== null ? ' mt-2' : '' ?>"><?= e($title) ?></h1>
<p class="small text-muted-ep mb-4"><?= e($intro) ?></p>
<?= App\Core\View::capture('partials/messages', ['messages' => $messages, 'action' => $action]) ?>
