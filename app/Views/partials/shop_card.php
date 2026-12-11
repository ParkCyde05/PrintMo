<?php
/** @var array $shop */
?>
<a class="card h-100 text-decoration-none text-reset" href="<?= e(url('/shops/' . $shop['shop_id'])) ?>">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-start mb-2 gap-2">
      <h3 class="h6 fw-bold mb-0"><?= e($shop['shop_name']) ?></h3>
      <?php if ((int) $shop['is_temporarily_closed'] === 1): ?>
        <span class="badge text-bg-secondary">Temporarily closed</span>
      <?php else: ?>
        <span class="badge badge-verified">Verified</span>
      <?php endif; ?>
    </div>
    <p class="small text-muted-ep mb-2"><?= e($shop['address_line'] . ', ' . $shop['barangay'] . ', ' . $shop['city']) ?></p>
    <p class="mb-2"><?= App\Core\View::capture('partials/rating', ['rating' => $shop['rating'], 'count' => $shop['rating_count']]) ?></p>
    <?php if (($shop['description'] ?? '') !== ''): ?>
      <p class="small mb-2"><?= e(mb_strimwidth((string) $shop['description'], 0, 120, '…')) ?></p>
    <?php endif; ?>
    <?php if ((float) $shop['student_discount_pct'] > 0 || (float) $shop['faculty_staff_discount_pct'] > 0): ?>
      <span class="chip small">Student <?= e(rtrim(rtrim($shop['student_discount_pct'], '0'), '.')) ?>% off · Faculty/staff <?= e(rtrim(rtrim($shop['faculty_staff_discount_pct'], '0'), '.')) ?>% off</span>
    <?php endif; ?>
  </div>
</a>
