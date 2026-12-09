<div class="ep-portal-head">
  <img src="<?= e(url('/assets/icons/logo.png')) ?>" alt="" width="64" height="64">
  <div>
    <div class="ep-portal-name">Print<span class="ep-brand-mo">Mo</span></div>
    <div class="ep-portal-sub">Admin Portal</div>
  </div>
</div>
<div class="row justify-content-center">
  <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">
    <div class="card">
      <div class="card-body p-4 px-md-5">
        <h1 class="h4 fw-bold text-center mb-1">Admin sign in</h1>
        <p class="small text-center text-muted-ep mb-4">Enter your credentials to access the admin dashboard.</p>
        <form method="post" action="<?= e(url('/login')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="email">Email address</label>
            <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required maxlength="255">
          </div>
          <div class="mb-4">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>
          </div>
          <button class="btn btn-primary w-100" type="submit">Sign in</button>
        </form>
      </div>
    </div>
  </div>
</div>
