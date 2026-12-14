<?php
/** @var array $shop */
?>
<h1 class="h4 fw-bold mb-4">Shop settings</h1>
<form method="post" action="<?= e(url('/shop/details')) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="card mb-4">
    <div class="card-header">Information and location</div>
    <div class="card-body">
      <div class="row g-3">
        <?= App\Core\View::capture('shop/_fields', ['shop' => $shop]) ?>
      </div>
    </div>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header">Availability and discounts</div>
        <div class="card-body">
          <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="is_temporarily_closed" name="is_temporarily_closed" value="1" <?= (int) $shop['is_temporarily_closed'] === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_temporarily_closed">Temporarily closed (customers can't order)</label>
          </div>
          <div class="row g-3">
            <div class="col-sm-6">
              <label class="form-label" for="student_discount_pct">Student discount (%)</label>
              <input class="form-control<?= invalid('student_discount_pct') ?>" id="student_discount_pct" name="student_discount_pct" value="<?= e(old('student_discount_pct', $shop['student_discount_pct'])) ?>" inputmode="decimal">
              <?= feedback('student_discount_pct') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="faculty_staff_discount_pct">Faculty and staff discount (%)</label>
              <input class="form-control<?= invalid('faculty_staff_discount_pct') ?>" id="faculty_staff_discount_pct" name="faculty_staff_discount_pct" value="<?= e(old('faculty_staff_discount_pct', $shop['faculty_staff_discount_pct'])) ?>" inputmode="decimal">
              <?= feedback('faculty_staff_discount_pct') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="gcash_fee_pct">GCash fee (%)</label>
              <input class="form-control<?= invalid('gcash_fee_pct') ?>" id="gcash_fee_pct" name="gcash_fee_pct" value="<?= e(old('gcash_fee_pct', $shop['gcash_fee_pct'])) ?>" inputmode="decimal" aria-describedby="gcash-fee-help">
              <?= feedback('gcash_fee_pct') ?>
            </div>
          </div>
          <p class="form-text mb-0">Discounts are applied at checkout to verified customers. Use 0 for no discount.</p>
          <p class="form-text mb-0" id="gcash-fee-help">The GCash fee, at most 10%, is added to the total after the discount, only when the customer pays by GCash. Use 0 for no fee.</p>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header">Estimated completion time</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-sm-6">
              <label class="form-label" for="prep_minutes">Preparation (minutes per order)</label>
              <input class="form-control<?= invalid('prep_minutes') ?>" id="prep_minutes" name="prep_minutes" value="<?= e(old('prep_minutes', (string) $shop['prep_minutes'])) ?>" inputmode="numeric">
              <?= feedback('prep_minutes') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="minutes_per_100_pages">Minutes per 100 printed pages</label>
              <input class="form-control<?= invalid('minutes_per_100_pages') ?>" id="minutes_per_100_pages" name="minutes_per_100_pages" value="<?= e(old('minutes_per_100_pages', (string) $shop['minutes_per_100_pages'])) ?>" inputmode="numeric">
              <?= feedback('minutes_per_100_pages') ?>
            </div>
          </div>
          <p class="form-text mb-0">Customers see "ready at about …", counted only inside your opening hours.</p>
        </div>
      </div>
    </div>
  </div>
  <button class="btn btn-primary px-4" type="submit">Save shop details</button>
  <a class="btn btn-outline-primary ms-2" href="<?= e(url('/shop/hours')) ?>">Opening hours</a>
</form>
