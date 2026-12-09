<?php
/** @var array $staff */
?>
<h1 class="h4 fw-bold mb-4">Staff</h1>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Staff accounts</div>
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead><tr><th>Name</th><th>Email</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($staff as $s): ?>
              <tr>
                <td><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
                <td><?= e($s['email']) ?></td>
                <td><span class="badge <?= (int) $s['is_active'] === 1 ? 'status-completed' : 'status-cancelled' ?>"><?= (int) $s['is_active'] === 1 ? 'Active' : 'Deactivated' ?></span></td>
                <td class="text-end">
                  <form method="post" action="<?= e(url('/shop/staff/' . $s['user_id'] . '/toggle')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm <?= (int) $s['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>" type="submit"><?= (int) $s['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if ($staff === []): ?>
              <tr><td colspan="4" class="text-muted-ep">No staff yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <p class="small text-muted-ep mt-2">Staff can see and process orders, confirm page counts, mark payments and view stock. They can't change services, prices, stock, staff or see earnings.</p>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Add a staff account</div>
      <div class="card-body">
        <form method="post" action="<?= e(url('/shop/staff')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-sm-6">
              <label class="form-label" for="first_name">First name</label>
              <input class="form-control<?= invalid('first_name') ?>" id="first_name" name="first_name" value="<?= e(old('first_name')) ?>" maxlength="50" required>
              <?= feedback('first_name') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="last_name">Last name</label>
              <input class="form-control<?= invalid('last_name') ?>" id="last_name" name="last_name" value="<?= e(old('last_name')) ?>" maxlength="50" required>
              <?= feedback('last_name') ?>
            </div>
            <div class="col-12">
              <label class="form-label" for="email">Email (their login)</label>
              <input class="form-control<?= invalid('email') ?>" type="email" id="email" name="email" value="<?= e(old('email')) ?>" maxlength="255" required>
              <?= feedback('email') ?>
            </div>
            <div class="col-12">
              <label class="form-label" for="phone">Mobile number <span class="text-muted-ep">(optional)</span></label>
              <input class="form-control<?= invalid('phone') ?>" id="phone" name="phone" value="<?= e(old('phone')) ?>" inputmode="tel">
              <?= feedback('phone') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="password">Starting password</label>
              <input class="form-control<?= invalid('password') ?>" type="password" id="password" name="password" required autocomplete="new-password">
              <?= feedback('password') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="password_confirm">Type it again</label>
              <input class="form-control<?= invalid('password_confirm') ?>" type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password">
              <?= feedback('password_confirm') ?>
            </div>
          </div>
          <button class="btn btn-primary mt-3" type="submit">Create staff account</button>
        </form>
      </div>
    </div>
  </div>
</div>
