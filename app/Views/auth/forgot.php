<a class="ep-signin-head" href="<?= e(url('/')) ?>">
  <img src="<?= e(url('/assets/icons/logo.png')) ?>" alt="" width="56" height="56">
  <span>Print<span class="ep-brand-mo">Mo</span></span>
</a>
<div class="row justify-content-center">
  <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">
    <div class="card">
      <div class="card-body p-4">
        <h1 class="h5 fw-bold mb-1">Forgot your password?</h1>
        <p class="small text-muted-ep mb-3">PrintMo doesn't send email, so the admin resets passwords.</p>
        <ol class="small ps-3 mb-4">
          <li class="mb-1">Ask the PrintMo admin for a password reset link. Tell them the email you sign in with.</li>
          <li class="mb-1">Open the link within 1 hour. It works only once.</li>
          <li>Choose a new password, then sign in.</li>
        </ol>
        <a class="ep-signin-link small" href="<?= e(url('/login')) ?>">&larr; Back to sign in</a>
      </div>
    </div>
  </div>
</div>
