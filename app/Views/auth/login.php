<a class="ep-signin-head" href="<?= e(url('/')) ?>">
  <img src="<?= e(url('/assets/icons/logo.png')) ?>" alt="" width="56" height="56">
  <span>Print<span class="ep-brand-mo">Mo</span></span>
</a>
<div class="row justify-content-center">
  <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">
    <div class="card">
      <div class="card-body p-4">
        <h1 class="h5 fw-bold mb-1">Sign in</h1>
        <p class="small text-muted-ep mb-4">One sign-in for customers, shops and admins.</p>
        <form method="post" action="<?= e(url('/login')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <?php /* With demo accounts, suggest them instead of the browser's own history of typed emails. */ ?>
            <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required maxlength="255"
              <?= $demo !== [] ? 'list="demo-accounts" autocomplete="off"' : 'autocomplete="username"' ?>>
            <?php if ($demo !== []): ?>
              <datalist id="demo-accounts">
                <?php foreach ($demo as $account): ?>
                  <option value="<?= e($account['email']) ?>" label="<?= e($account['first_name'] . ' ' . $account['last_name'] . ' · ' . label($account['role'])) ?>"></option>
                <?php endforeach; ?>
              </datalist>
            <?php endif; ?>
          </div>
          <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>
          </div>
          <div class="d-flex justify-content-between align-items-center gap-2 mb-4">
            <div class="form-check mb-0">
              <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
              <label class="form-check-label small" for="remember">Remember me</label>
            </div>
            <a class="ep-signin-link small" href="<?= e(url('/forgot-password')) ?>">Forgot password?</a>
          </div>
          <?php /* Enter presses the form's first button: this one picks no role, so the account's own role decides. */ ?>
          <button class="btn btn-role w-100" type="submit">Log in</button>
          <p class="small fw-semibold text-center mt-3 mb-2" id="signin-as">Or sign in</p>
          <div class="d-flex gap-2" role="group" aria-labelledby="signin-as">
            <a class="btn btn-role flex-fill" href="<?= e(url('/login/customer')) ?>">As Customer</a>
            <a class="btn btn-role flex-fill" href="<?= e(url('/login/merchant')) ?>">As Merchant</a>
          </div>
        </form>
        <p class="small d-flex justify-content-between gap-2 mt-3 mb-1"><span class="text-muted-ep">New customer?</span><a class="ep-signin-link" href="<?= e(url('/register')) ?>">Create an account</a></p>
        <p class="small d-flex justify-content-between gap-2 mb-0"><span class="text-muted-ep">Own a print shop?</span><a class="ep-signin-link" href="<?= e(url('/shop-register')) ?>">Register your shop</a></p>
      </div>
    </div>
    <p class="small text-center text-muted-ep mt-3 mb-0"><a class="ep-signin-link" href="<?= e(url('/terms')) ?>">Terms and Conditions</a> · <a class="ep-signin-link" href="<?= e(url('/privacy')) ?>">Privacy Policy</a></p>
  </div>
</div>
