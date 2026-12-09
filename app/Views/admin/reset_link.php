<?php
/** @var array $user */
/** @var string $link */
?>
<div class="card mx-auto" style="max-width: 720px">
  <div class="card-body p-4">
    <h1 class="h5 fw-bold">Password reset link for <?= e($user['email']) ?></h1>
    <p>Give this link to the person in person or by message. It works <strong>once</strong> and only for <strong>one hour</strong>. It is shown only now: the app keeps just a hash of it. Any older link for this account stops working.</p>
    <label class="form-label" for="reset-link">Reset link</label>
    <input class="form-control font-monospace mb-3" id="reset-link" value="<?= e($link) ?>" readonly onclick="this.select()">
    <a class="btn btn-primary" href="<?= e(url('/admin/users')) ?>">Back to users</a>
  </div>
</div>
