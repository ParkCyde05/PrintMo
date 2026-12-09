<div class="row justify-content-center pt-md-4">
  <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">
    <div class="card">
      <div class="card-body p-4">
        <h1 class="h4 fw-bold mb-1">Log in</h1>
        <p class="text-muted-ep mb-4">Customers, shop owners, shop staff and the admin all log in here.</p>
        <form method="post" action="<?= e(url('/login')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required maxlength="255">
          </div>
          <div class="mb-4">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>
          </div>
          <button class="btn btn-primary w-100" type="submit">Log in</button>
        </form>
        <hr>
        <p class="small mb-1">New customer? <a href="<?= e(url('/register')) ?>">Create an account</a></p>
        <p class="small mb-1">Own a printing shop? <a href="<?= e(url('/shop-register')) ?>">Register your shop</a></p>
        <p class="small text-muted-ep mb-0">Forgot your password? Ask the admin for a reset link.</p>
      </div>
    </div>
  </div>
</div>
