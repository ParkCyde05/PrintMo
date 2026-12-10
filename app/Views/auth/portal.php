<div class="ep-portal-head">
  <img src="<?= e(url('/assets/icons/logo.png')) ?>" alt="" width="64" height="64">
  <div>
    <div class="ep-portal-name">Print<span class="ep-brand-mo">Mo</span></div>
    <div class="ep-portal-sub"><?= e($name) ?> Portal</div>
  </div>
</div>
<div class="row justify-content-center">
  <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">
    <div class="card">
      <div class="card-body p-4 px-md-5">
        <h1 class="h4 fw-bold text-center mb-1"><?= e($name) ?> sign in</h1>
        <p class="small text-center text-muted-ep mb-4"><?= e($lead) ?></p>
        <form method="post" action="<?= e(url('/login')) ?>" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="as" value="<?= e($as) ?>">
          <div class="mb-3">
            <label class="form-label" for="email">Email address</label>
            <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required maxlength="255">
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
            <a class="ep-portal-link small" href="<?= e(url('/forgot-password')) ?>">Forgot password?</a>
          </div>
          <button class="btn btn-primary w-100" type="submit">Sign in</button>
        </form>
        <?php if ($signup !== null): ?>
          <p class="small d-flex justify-content-between gap-2 mt-3 mb-0"><span class="text-muted-ep"><?= e($signup[0]) ?></span><a class="ep-portal-link" href="<?= e(url($signup[2])) ?>"><?= e($signup[1]) ?></a></p>
        <?php endif; ?>
        <p class="small text-center mt-3 mb-0"><a class="ep-portal-link" href="<?= e(url('/login')) ?>">&larr; Other sign-in options</a></p>
      </div>
    </div>
  </div>
</div>
