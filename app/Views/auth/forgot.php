<a class="ep-signin-head" href="<?= e(url('/')) ?>">
  <img src="<?= e(url('/assets/icons/logo.png')) ?>" alt="" width="56" height="56">
  <span>Print<span class="ep-brand-mo">Mo</span></span>
</a>
<div class="row justify-content-center">
  <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">
    <div class="card">
      <div class="card-body p-4">
        <h1 class="h5 fw-bold mb-1">Forgot your password?</h1>
        <p class="small text-muted-ep mb-4">Enter your email or the mobile number on your account. We'll send you a 6-digit code by email, and by text if your account has a mobile number.</p>
        <form method="post" action="<?= e(url('/forgot-password')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="mb-4">
            <label class="form-label" for="account">Email or mobile number</label>
            <input class="form-control<?= invalid('account') ?>" type="text" id="account" name="account" value="<?= e(old('account')) ?>" required maxlength="255" autocomplete="username" placeholder="you@email.com or 09171234567">
            <?= feedback('account') ?>
          </div>
          <button class="btn btn-role w-100" type="submit">Send code</button>
        </form>
        <p class="small d-flex justify-content-between gap-2 mt-3 mb-0">
          <a class="ep-signin-link" href="<?= e(url('/login')) ?>">&larr; Back to sign in</a>
          <a class="ep-signin-link" href="<?= e(url('/reset-password')) ?>">I have a code</a>
        </p>
      </div>
    </div>
  </div>
</div>
