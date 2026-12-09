<?php
/** @var array $favorites */
?>
<h1 class="h4 fw-bold mb-4">Favorite services</h1>
<?php if ($favorites === []): ?>
  <div class="card"><div class="card-body text-muted-ep">No favorites yet. Tap "♡ Favorite" on a shop's service to save it here.</div></div>
<?php endif; ?>
<div class="row g-3">
  <?php foreach ($favorites as $f): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card h-100">
        <div class="card-body d-flex flex-column">
          <span class="chip small mb-2 align-self-start"><?= e($f['category_name']) ?></span>
          <h2 class="h6 fw-bold mb-1"><?= e($f['service_name']) ?></h2>
          <p class="small text-muted-ep"><a href="<?= e(url('/shops/' . $f['shop_id'])) ?>"><?= e($f['shop_name']) ?></a></p>
          <div class="mt-auto d-flex justify-content-between align-items-center gap-2">
            <?php if ((int) $f['orderable'] === 1): ?>
              <span class="fw-semibold">from <?= e(peso($f['from_price'])) ?> / page</span>
              <a class="btn btn-primary btn-sm" href="<?= e(url('/services/' . $f['service_id'])) ?>">Order</a>
            <?php else: ?>
              <span class="badge status-cancelled">Not available now</span>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/favorites/' . $f['service_id'])) ?>">
              <?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
