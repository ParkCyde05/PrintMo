<?php
/** @var array $user */
/** @var array|null $profile */
/** @var array $types */
?>
<h1 class="h4 fw-bold mb-4">Profile</h1>
<div class="row g-4">
  <div class="col-lg-6">
    <div class="card mb-4">
      <div class="card-header">Your details</div>
      <div class="card-body">
        <form method="post" action="<?= e(url('/profile')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="email">Email (login name, cannot be changed)</label>
            <input class="form-control" id="email" value="<?= e($user['email']) ?>" disabled>
          </div>
          <div class="row g-3">
            <div class="col-sm-6">
              <label class="form-label" for="first_name">First name</label>
              <input class="form-control<?= invalid('first_name') ?>" id="first_name" name="first_name" value="<?= e(old('first_name', $user['first_name'])) ?>" maxlength="50" required>
              <?= feedback('first_name') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="last_name">Last name</label>
              <input class="form-control<?= invalid('last_name') ?>" id="last_name" name="last_name" value="<?= e(old('last_name', $user['last_name'])) ?>" maxlength="50" required>
              <?= feedback('last_name') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="phone">Mobile number</label>
              <input class="form-control<?= invalid('phone') ?>" id="phone" name="phone" value="<?= e(old('phone', (string) $user['phone'])) ?>" placeholder="09171234567" inputmode="tel">
              <?= feedback('phone') ?>
            </div>
          </div>
          <button class="btn btn-primary mt-3" type="submit">Save details</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Change password</div>
      <div class="card-body">
        <form method="post" action="<?= e(url('/profile/password')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="current_password">Current password</label>
            <input class="form-control<?= invalid('current_password') ?>" type="password" id="current_password" name="current_password" required autocomplete="current-password">
            <?= feedback('current_password') ?>
          </div>
          <div class="row g-3">
            <div class="col-sm-6">
              <label class="form-label" for="password">New password</label>
              <input class="form-control<?= invalid('password') ?>" type="password" id="password" name="password" required autocomplete="new-password">
              <?= feedback('password') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="password_confirm">Type it again</label>
              <input class="form-control<?= invalid('password_confirm') ?>" type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password">
              <?= feedback('password_confirm') ?>
            </div>
          </div>
          <div class="form-text">8 or more characters, with a letter and a number.</div>
          <button class="btn btn-primary mt-3" type="submit">Change password</button>
        </form>
      </div>
    </div>
  </div>

  <?php if ($profile !== null): ?>
    <div class="col-lg-6">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          School ID verification
          <span class="badge status-<?= e($profile['verification_status']) ?>"><?= e(label($profile['verification_status'])) ?></span>
        </div>
        <div class="card-body">
          <dl class="row mb-3">
            <dt class="col-5">Account type</dt><dd class="col-7"><?= e(label($profile['customer_type'])) ?></dd>
            <dt class="col-5">School ID number</dt><dd class="col-7"><?= e($profile['school_id_number']) ?></dd>
            <dt class="col-5">ID photo</dt><dd class="col-7"><a href="<?= e(url('/files/verification/' . $profile['id_photo_file_id'])) ?>" target="_blank" rel="noopener">View photo</a></dd>
          </dl>
          <?php if ($profile['verification_status'] === 'unverified'): ?>
            <p class="alert alert-warning small">The admin has not checked your ID yet. You can browse and fill your cart, but you can't place orders until you are verified.</p>
          <?php elseif ($profile['verification_status'] === 'rejected'): ?>
            <p class="alert alert-danger small">Your ID was not accepted. Reason: <?= e($profile['rejection_reason']) ?></p>
          <?php else: ?>
            <p class="alert alert-success small">Verified. You get the shop's <?= e($profile['customer_type'] === 'student' ? 'student' : 'faculty and staff') ?> discount at checkout.</p>
          <?php endif; ?>

          <h2 class="h6 fw-bold mt-4">Send a new ID</h2>
          <p class="small text-muted-ep">Changing your type, number or photo sends your account back to the admin for checking.</p>
          <form method="post" action="<?= e(url('/profile/school-id')) ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-sm-6">
                <label class="form-label" for="customer_type">I am a</label>
                <select class="form-select<?= invalid('customer_type') ?>" id="customer_type" name="customer_type">
                  <?php foreach ($types as $type): ?>
                    <option value="<?= e($type) ?>" <?= old('customer_type', $profile['customer_type']) === $type ? 'selected' : '' ?>><?= e(label($type)) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-sm-6">
                <label class="form-label" for="school_id_number">School ID number</label>
                <input class="form-control<?= invalid('school_id_number') ?>" id="school_id_number" name="school_id_number" value="<?= e(old('school_id_number', $profile['school_id_number'])) ?>" maxlength="20">
                <?= feedback('school_id_number') ?>
              </div>
              <div class="col-12">
                <label class="form-label" for="id_photo">New ID photo (JPG or PNG)</label>
                <input class="form-control<?= invalid('id_photo') ?>" type="file" id="id_photo" name="id_photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                <?= feedback('id_photo') ?>
              </div>
            </div>
            <button class="btn btn-outline-primary mt-3" type="submit">Send for verification</button>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>
