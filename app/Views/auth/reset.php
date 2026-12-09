<?php
/** @var array|null $user */
/** @var string $token */
?>
<div class="row justify-content-center">
  <div class="col-md-7 col-lg-5">
    <div class="card">
      <div class="card-body p-4">
        <h1 class="h4 fw-bold mb-3">Set a new password</h1>
        <?php if ($user === null): ?>
          <p>This reset link is not valid. It may be used already or older than one hour.</p>
          <p class="mb-0">Ask the admin for a new link.</p>
        <?php else: ?>
          <p class="text-muted-ep">Account: <?= e($user['email']) ?></p>
          <form method="post" action="<?= e(url('/reset-password')) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="mb-3">
              <label class="form-label" for="password">New password</label>
              <input class="form-control<?= invalid('password') ?>" type="password" id="password" name="password" required autocomplete="new-password">
              <?= feedback('password') ?>
              <div class="form-text">8 or more characters, with a letter and a number.</div>
            </div>
            <div class="mb-4">
              <label class="form-label" for="password_confirm">Type it again</label>
              <input class="form-control<?= invalid('password_confirm') ?>" type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password">
              <?= feedback('password_confirm') ?>
            </div>
            <button class="btn btn-primary w-100" type="submit">Save new password</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
