<?php
/** @var array $shop */
/** @var array $hours */
/** @var array $finishing */
/** @var array $services */
/** @var array $favorites */

use App\Controllers\Merchant\ShopController;
use App\Core\Auth;

$isCustomer = Auth::role() === 'customer';
?>
<a class="ep-back" href="<?= e(url('/shops')) ?>"><span class="ep-ico i-arrow-left" aria-hidden="true"></span>Back to all shops</a>
<?php if ($isCustomer): ?><div class="mt-3"><?= App\Core\View::capture('partials/order_steps', ['step' => 1]) ?></div><?php endif; ?>
<div class="row g-4 mt-1">
  <div class="col-lg-4 order-lg-2">
    <div class="card mb-4">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
          <h1 class="h5 fw-bold mb-0"><?= e($shop['shop_name']) ?></h1>
          <span class="badge badge-verified">Verified</span>
        </div>
        <p class="mb-2"><?= App\Core\View::capture('partials/rating', ['rating' => $shop['rating'], 'count' => $shop['rating_count']]) ?></p>
        <?php if ($shop['description']): ?><p class="small"><?= e($shop['description']) ?></p><?php endif; ?>
        <p class="small mb-1"><?= e($shop['address_line'] . ', ' . $shop['barangay'] . ', ' . $shop['city']) ?></p>
        <?php if ($shop['landmark']): ?><p class="small text-muted-ep mb-1">Landmark: <?= e($shop['landmark']) ?></p><?php endif; ?>
        <p class="small mb-1">Contact: <?= e($shop['contact_number']) ?></p>
        <?php if ($shop['maps_url']): ?><p class="small mb-1"><a href="<?= e($shop['maps_url']) ?>" target="_blank" rel="noopener noreferrer">Open in Google Maps</a></p><?php endif; ?>
        <p class="small mb-0">Pickup only · Pay at the shop</p>
      </div>
    </div>
    <div class="card mb-4">
      <div class="card-header">Opening hours</div>
      <ul class="list-group list-group-flush small">
        <?php foreach (ShopController::WEEKDAYS as $day => $name): ?>
          <li class="list-group-item d-flex justify-content-between">
            <span><?= e($name) ?></span>
            <span><?= isset($hours[$day]) ? e(date('g:i A', strtotime($hours[$day][0])) . ' – ' . date('g:i A', strtotime($hours[$day][1]))) : 'Closed' ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php if ($finishing !== []): ?>
      <div class="card">
        <div class="card-header">Finishing</div>
        <ul class="list-group list-group-flush small">
          <?php foreach ($finishing as $f): ?>
            <li class="list-group-item d-flex justify-content-between"><span><?= e($f['option_name']) ?></span><span><?= e(peso($f['unit_price'])) ?> <?= $f['price_unit'] === 'per_copy' ? 'per copy' : 'per sheet' ?></span></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-8 order-lg-1">
    <?php if ((int) $shop['is_temporarily_closed'] === 1): ?>
      <div class="alert alert-warning">This shop is temporarily closed and is not taking orders right now.</div>
    <?php endif; ?>
    <?php if ((float) $shop['student_discount_pct'] > 0 || (float) $shop['faculty_staff_discount_pct'] > 0): ?>
      <div class="alert alert-info">Verified students get <?= e((float) $shop['student_discount_pct']) ?>% off; faculty and staff get <?= e((float) $shop['faculty_staff_discount_pct']) ?>% off, applied at checkout.</div>
    <?php endif; ?>
    <h2 class="h5 fw-bold mb-3">Services</h2>
    <?php if ($services === [] && (int) $shop['is_temporarily_closed'] !== 1): ?>
      <div class="card"><div class="card-body text-muted-ep">No services can be ordered right now.</div></div>
    <?php endif; ?>
    <div class="row g-3">
      <?php foreach ($services as $s): $fav = in_array((int) $s['service_id'], $favorites, true); ?>
        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-body d-flex flex-column">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <span class="chip small mb-2"><?= e($s['category_name']) ?></span>
                  <h3 class="h6 fw-bold mb-1"><?= e($s['service_name']) ?></h3>
                </div>
                <?php if ($isCustomer): ?>
                  <form method="post" action="<?= e(url('/favorites/' . $s['service_id'])) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm <?= $fav ? 'btn-primary' : 'btn-outline-primary' ?>" type="submit" aria-pressed="<?= $fav ? 'true' : 'false' ?>" title="<?= $fav ? 'Remove from favorites' : 'Add to favorites' ?>"><?= $fav ? '♥ Favorite' : '♡ Favorite' ?></button>
                  </form>
                <?php endif; ?>
              </div>
              <?php if ($s['description']): ?><p class="small text-muted-ep"><?= e($s['description']) ?></p><?php endif; ?>
              <div class="mt-auto d-flex justify-content-between align-items-center">
                <span class="fw-semibold">from <?= e(peso($s['from_price'])) ?> / page</span>
                <a class="btn btn-primary btn-round" href="<?= e(url('/services/' . $s['service_id'])) ?>" aria-label="Order <?= e($s['service_name']) ?>">+</a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
