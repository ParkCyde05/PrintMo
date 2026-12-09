<?php
/** @var string $search */
/** @var array $shops */
/** @var int|null $categoryId */
/** @var array $categories */
// Figma "Style 2 · Customer Home": filters on the left, shops as a table.
$q = $search !== '' ? 'q=' . rawurlencode($search) : '';
$discount = static fn (string $pct): string => rtrim(rtrim($pct, '0'), '.');
?>
<div class="ep-page-head">
  <div>
    <h1 class="h4 fw-bold mb-1">Printing shops</h1>
    <div class="text-muted-ep"><?= e(count($shops)) ?> <?= count($shops) === 1 ? 'shop' : 'shops' ?><?= $search !== '' ? ' matching “' . e($search) . '”' : '' ?></div>
  </div>
  <?php if (App\Core\Auth::role() === 'customer'): ?>
    <a class="btn btn-primary" href="<?= e(url('/documents')) ?>"><span class="ep-ico i-upload" aria-hidden="true"></span>Start a print job</a>
  <?php endif; ?>
</div>
<div class="row g-3">
  <div class="col-lg-3 order-2 order-lg-1">
    <div class="card">
      <div class="card-body">
        <h2 class="h6 fw-bold mb-3">Filters</h2>
        <form class="mb-3" method="get" action="<?= e(url('/shops')) ?>" role="search">
          <label class="ep-overline" for="q">Search</label>
          <div class="ep-search mb-2">
            <span class="ep-ico i-search" aria-hidden="true"></span>
            <input class="form-control" id="q" name="q" value="<?= e($search) ?>" placeholder="Shop, barangay or city">
          </div>
          <?php if ($categoryId !== null): ?><input type="hidden" name="category" value="<?= e($categoryId) ?>"><?php endif; ?>
          <button class="btn btn-outline-primary btn-sm w-100" type="submit">Search</button>
        </form>
        <div class="ep-overline" id="services-label">Services</div>
        <nav class="ep-filter-list mb-2" aria-labelledby="services-label">
          <a class="<?= $categoryId === null ? 'active' : '' ?>" href="<?= e(url('/shops' . ($q !== '' ? '?' . $q : ''))) ?>"<?= $categoryId === null ? ' aria-current="page"' : '' ?>>All services</a>
          <?php foreach ($categories as $c): $on = $categoryId === (int) $c['category_id']; ?>
            <a class="<?= $on ? 'active' : '' ?>" href="<?= e(url('/shops?category=' . $c['category_id'] . ($q !== '' ? '&' . $q : ''))) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e($c['category_name']) ?></a>
          <?php endforeach; ?>
        </nav>
        <?php if ($search !== '' || $categoryId !== null): ?>
          <a class="small fw-semibold" href="<?= e(url('/shops')) ?>">Clear filters</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-9 order-1 order-lg-2">
    <div class="card">
      <?php if ($shops === []): ?>
        <div class="card-body text-muted-ep">No shops found.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Shop</th><th>Status</th><th class="d-none d-md-table-cell">Discounts</th><th><span class="visually-hidden">Open</span></th></tr></thead>
            <tbody>
              <?php foreach ($shops as $shop): $closed = (int) $shop['is_temporarily_closed'] === 1; $href = url('/shops/' . $shop['shop_id']); ?>
                <tr>
                  <td class="text-wrap" style="min-width: 14rem">
                    <div class="d-flex align-items-center gap-3">
                      <span class="ep-tile"><span class="ep-ico i-store" aria-hidden="true"></span></span>
                      <div>
                        <a class="fw-bold text-reset text-decoration-none" href="<?= e($href) ?>"><?= e($shop['shop_name']) ?></a>
                        <div class="small text-muted-ep"><?= e($shop['address_line'] . ', ' . $shop['barangay'] . ', ' . $shop['city']) ?></div>
                        <?= App\Core\View::capture('partials/rating', ['rating' => $shop['rating'], 'count' => $shop['rating_count']]) ?>
                      </div>
                    </div>
                  </td>
                  <td class="text-nowrap">
                    <span class="badge ep-dot <?= $closed ? 'status-closed' : 'status-verified' ?>"><?= $closed ? 'Temporarily closed' : 'Verified' ?></span>
                  </td>
                  <td class="small d-none d-md-table-cell">
                    <?php if ((float) $shop['student_discount_pct'] > 0 || (float) $shop['faculty_staff_discount_pct'] > 0): ?>
                      Student <?= e($discount($shop['student_discount_pct'])) ?>% · Faculty/staff <?= e($discount($shop['faculty_staff_discount_pct'])) ?>%
                    <?php else: ?>
                      <span class="text-muted-ep">None</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <a class="btn btn-sm <?= $closed ? 'btn-outline-primary' : 'btn-primary' ?>" href="<?= e($href) ?>">View<span class="visually-hidden"> <?= e($shop['shop_name']) ?></span></a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
