<?php
/** @var array $types */
?>
<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-body p-4">
        <h1 class="h4 fw-bold mb-1">Create a customer account</h1>
        <p class="text-muted-ep mb-4">For students, faculty and school staff. The admin checks your school ID photo before your first order.</p>
        <form method="post" action="<?= e(url('/register')) ?>" enctype="multipart/form-data" novalidate>
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="first_name">First name</label>
              <input class="form-control<?= invalid('first_name') ?>" id="first_name" name="first_name" value="<?= e(old('first_name')) ?>" maxlength="50" required autocomplete="given-name">
              <?= feedback('first_name') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="last_name">Last name</label>
              <input class="form-control<?= invalid('last_name') ?>" id="last_name" name="last_name" value="<?= e(old('last_name')) ?>" maxlength="50" required autocomplete="family-name">
              <?= feedback('last_name') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="email">Email</label>
              <input class="form-control<?= invalid('email') ?>" type="email" id="email" name="email" value="<?= e(old('email')) ?>" maxlength="255" required autocomplete="email">
              <?= feedback('email') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="phone">Mobile number <span class="text-muted-ep">(optional)</span></label>
              <input class="form-control<?= invalid('phone') ?>" id="phone" name="phone" value="<?= e(old('phone')) ?>" placeholder="09171234567" inputmode="tel" autocomplete="tel">
              <?= feedback('phone') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="customer_type">I am a</label>
              <select class="form-select<?= invalid('customer_type') ?>" id="customer_type" name="customer_type" required>
                <?php foreach ($types as $type): ?>
                  <option value="<?= e($type) ?>" <?= old('customer_type', 'student') === $type ? 'selected' : '' ?>><?= e(label($type)) ?></option>
                <?php endforeach; ?>
              </select>
              <?= feedback('customer_type') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="school_id_number">School ID number</label>
              <input class="form-control<?= invalid('school_id_number') ?>" id="school_id_number" name="school_id_number" value="<?= e(old('school_id_number')) ?>" maxlength="20" required>
              <?= feedback('school_id_number') ?>
            </div>
            <div class="col-12">
              <label class="form-label" for="id_photo">Photo of your school ID (JPG or PNG, up to 20 MB)</label>
              <input class="form-control<?= invalid('id_photo') ?>" type="file" id="id_photo" name="id_photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
              <?= feedback('id_photo') ?>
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
          <div class="form-check mt-4">
            <input class="form-check-input<?= invalid('accept_terms') ?>" type="checkbox" id="accept_terms" name="accept_terms" value="1" required<?= old('accept_terms') === '1' ? ' checked' : '' ?>>
            <label class="form-check-label small" for="accept_terms">I accept all the <a href="<?= e(url('/terms')) ?>" target="_blank" rel="noopener">Terms and Conditions</a> and the <a href="<?= e(url('/privacy')) ?>" target="_blank" rel="noopener">Privacy Policy</a>.</label>
            <?= feedback('accept_terms') ?>
          </div>
          <button class="btn btn-primary mt-3 px-4" type="submit">Create account</button>
        </form>
      </div>
    </div>
  </div>
</div>
