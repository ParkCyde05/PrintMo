<div class="row justify-content-center">
  <div class="col-lg-9">
    <div class="card">
      <div class="card-body p-4">
        <h1 class="h4 fw-bold mb-1">Register your printing shop</h1>
        <p class="text-muted-ep mb-4">The admin checks your business permit. Customers see your shop once it is verified.</p>
        <form method="post" action="<?= e(url('/shop-register')) ?>" enctype="multipart/form-data" novalidate>
          <?= csrf_field() ?>
          <h2 class="h6 fw-bold">Owner account</h2>
          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label class="form-label" for="first_name">First name</label>
              <input class="form-control<?= invalid('first_name') ?>" id="first_name" name="first_name" value="<?= e(old('first_name')) ?>" maxlength="50" required>
              <?= feedback('first_name') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="last_name">Last name</label>
              <input class="form-control<?= invalid('last_name') ?>" id="last_name" name="last_name" value="<?= e(old('last_name')) ?>" maxlength="50" required>
              <?= feedback('last_name') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="email">Email (your login)</label>
              <input class="form-control<?= invalid('email') ?>" type="email" id="email" name="email" value="<?= e(old('email')) ?>" maxlength="255" required>
              <?= feedback('email') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="phone">Your mobile number <span class="text-muted-ep">(optional)</span></label>
              <input class="form-control<?= invalid('phone') ?>" id="phone" name="phone" value="<?= e(old('phone')) ?>" placeholder="09171234567" inputmode="tel">
              <?= feedback('phone') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="password">Password</label>
              <input class="form-control<?= invalid('password') ?>" type="password" id="password" name="password" required autocomplete="new-password">
              <?= feedback('password') ?>
              <div class="form-text">8 or more characters, with a letter and a number.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="password_confirm">Type the password again</label>
              <input class="form-control<?= invalid('password_confirm') ?>" type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password">
              <?= feedback('password_confirm') ?>
            </div>
          </div>

          <h2 class="h6 fw-bold">Shop</h2>
          <div class="row g-3 mb-4">
            <?= App\Core\View::capture('shop/_fields', ['shop' => []]) ?>
          </div>

          <h2 class="h6 fw-bold">Business permit</h2>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="permit_number">Business permit number</label>
              <input class="form-control<?= invalid('permit_number') ?>" id="permit_number" name="permit_number" value="<?= e(old('permit_number')) ?>" maxlength="50" required>
              <?= feedback('permit_number') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="permit_photo">Photo of the permit (JPG or PNG)</label>
              <input class="form-control<?= invalid('permit_photo') ?>" type="file" id="permit_photo" name="permit_photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
              <?= feedback('permit_photo') ?>
            </div>
          </div>
          <div class="form-check mt-4">
            <input class="form-check-input<?= invalid('accept_terms') ?>" type="checkbox" id="accept_terms" name="accept_terms" value="1" required<?= old('accept_terms') === '1' ? ' checked' : '' ?>>
            <label class="form-check-label small" for="accept_terms">I accept all the <a href="<?= e(url('/terms')) ?>" target="_blank" rel="noopener">Terms and Conditions</a> and the <a href="<?= e(url('/privacy')) ?>" target="_blank" rel="noopener">Privacy Policy</a>.</label>
            <?= feedback('accept_terms') ?>
          </div>
          <button class="btn btn-primary mt-3 px-4" type="submit">Register shop</button>
        </form>
      </div>
    </div>
  </div>
</div>
