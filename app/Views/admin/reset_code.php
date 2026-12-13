<?php
/** @var array $user */
/** @var string $code the 6-digit code, shown only now */
/** @var string $page the reset page's full address */
$message = 'Your PrintMo reset code is ' . $code . '. Enter it at ' . $page . ' within 1 hour.';
?>
<div class="card mx-auto" style="max-width: 720px">
  <div class="card-body p-4">
    <h1 class="h5 fw-bold">Reset code for <?= e($user['first_name'] . ' ' . $user['last_name']) ?></h1>
    <p class="text-muted-ep"><?= e($user['email']) ?><?= $user['phone'] !== null ? ' · ' . e($user['phone']) : '' ?></p>
    <p class="display-6 font-monospace fw-bold mb-3" aria-label="Code <?= e(implode(' ', str_split($code))) ?>"><?= e(substr($code, 0, 3) . ' ' . substr($code, 3)) ?></p>
    <p>Text or email it to the person. It works <strong>once</strong>, for <strong>one hour</strong>, and stops after 5 wrong tries. It is shown only now: the app keeps just a hash of it. Any older code for this account stops working.</p>
    <label class="form-label" for="reset-message">Message to send</label>
    <textarea class="form-control mb-3" id="reset-message" rows="2" readonly><?= e($message) ?></textarea>
    <a class="btn btn-primary" href="<?= e(url('/admin/users')) ?>">Back to users</a>
  </div>
</div>
