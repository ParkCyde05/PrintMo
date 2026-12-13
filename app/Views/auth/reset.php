<a class="ep-signin-head" href="<?= e(url('/')) ?>">
  <img src="<?= e(url('/assets/icons/logo.png')) ?>" alt="" width="56" height="56">
  <span>Print<span class="ep-brand-mo">Mo</span></span>
</a>
<div class="row justify-content-center">
  <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">
    <div class="card">
      <div class="card-body p-4">
        <h1 class="h5 fw-bold mb-1">Reset your password</h1>
        <p class="small text-muted-ep mb-4">Enter the 6-digit code we sent to your email or phone, then choose a new password.</p>
        <form method="post" action="<?= e(url('/reset-password')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="account">Email or mobile number</label>
            <input class="form-control<?= invalid('account') ?>" type="text" id="account" name="account" value="<?= e(old('account')) ?>" required maxlength="255" autocomplete="username" placeholder="you@email.com or 09171234567">
            <?= feedback('account') ?>
          </div>
          <div class="mb-3">
            <label class="form-label" for="code">Reset code</label>
            <input class="form-control font-monospace<?= invalid('code') ?>" type="text" id="code" name="code" required maxlength="7" inputmode="numeric" autocomplete="one-time-code" placeholder="123456" aria-describedby="code-help">
            <?= feedback('code') ?>
            <div class="form-text" id="code-help">Works once, within 1 hour. After 5 wrong tries, ask for a new one.</div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="password">New password</label>
            <input class="form-control<?= invalid('password') ?>" type="password" id="password" name="password" required autocomplete="new-password" aria-describedby="password-help">
            <?= feedback('password') ?>
            <div class="form-text" id="password-help">8 or more characters, with a letter and a number.</div>
          </div>
          <div class="mb-4">
            <label class="form-label" for="password_confirm">Type it again</label>
            <input class="form-control<?= invalid('password_confirm') ?>" type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password">
            <?= feedback('password_confirm') ?>
          </div>
          <button class="btn btn-role w-100" type="submit">Reset password</button>
        </form>
        <p class="small d-flex justify-content-between gap-2 mt-3 mb-0">
          <a class="ep-signin-link" href="<?= e(url('/login')) ?>">&larr; Back to sign in</a>
          <a class="ep-signin-link" href="<?= e(url('/forgot-password')) ?>">Need a code?</a>
        </p>
      </div>
    </div>
  </div>
</div>
