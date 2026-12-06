<h1 class="h4 fw-bold mb-3">Printing shops</h1>
<form class="row g-2 mb-3" method="get" action="<?= e(url('/shops')) ?>">
  <div class="col-md-8">
    <label class="visually-hidden" for="q">Search</label>
    <input class="form-control" id="q" name="q" value="<?= e($search) ?>" placeholder="Search by shop name, barangay or city">
  </div>
  <?php if ($categoryId !== null): ?><input type="hidden" name="category" value="<?= e($categoryId) ?>"><?php endif; ?>
  <div class="col-md-4"><button class="btn btn-primary w-100" type="submit">Search</button></div>
</form>
<div class="d-flex flex-wrap gap-2 mb-4">
  <a class="chip<?= $categoryId === null ? ' active' : '' ?>" href="<?= e(url('/shops' . ($search !== '' ? '?q=' . rawurlencode($search) : ''))) ?>">All services</a>
  <?php foreach ($categories as $c): ?>
    <a class="chip<?= $categoryId === (int) $c['category_id'] ? ' active' : '' ?>" href="<?= e(url('/shops?category=' . $c['category_id'] . ($search !== '' ? '&q=' . rawurlencode($search) : ''))) ?>"><?= e($c['category_name']) ?></a>
  <?php endforeach; ?>
</div>
<?php if ($shops === []): ?>
  <div class="card"><div class="card-body text-muted-ep">No shops found.</div></div>
<?php endif; ?>
<div class="row g-3">
  <?php foreach ($shops as $shop): ?>
    <div class="col-md-6 col-lg-4"><?= App\Core\View::capture('partials/shop_card', ['shop' => $shop]) ?></div>
  <?php endforeach; ?>
</div>
