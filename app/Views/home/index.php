<?php
/** @var array $categories */
/** @var array $shops */
use App\Core\Auth; ?>
<section class="hero p-4 p-md-5 mb-4">
  <div class="row align-items-center">
    <div class="col-lg-8">
      <h1 class="fw-bold mb-2">Print it online. Pick it up on campus.</h1>
      <p class="lead mb-4">Upload your files, choose a nearby printing shop, and get a price before you order. Students, faculty and staff get the shop's discount.</p>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-light text-primary fw-semibold px-4" href="<?= e(url('/shops')) ?>">Browse shops</a>
        <?php if (!Auth::check()): ?>
          <a class="btn btn-outline-light px-4" href="<?= e(url('/register')) ?>">Create a customer account</a>
          <a class="btn btn-outline-light px-4" href="<?= e(url('/shop-register')) ?>">Register your printing shop</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<div class="d-flex flex-wrap gap-2 mb-4" aria-label="Service categories">
  <?php foreach ($categories as $category): ?>
    <a class="chip" href="<?= e(url('/shops?category=' . $category['category_id'])) ?>"><?= e($category['category_name']) ?></a>
  <?php endforeach; ?>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h5 fw-bold mb-0">Printing shops</h2>
  <a href="<?= e(url('/shops')) ?>">See all</a>
</div>
<?php if ($shops === []): ?>
  <div class="card"><div class="card-body text-muted">No verified shops yet.</div></div>
<?php endif; ?>
<div class="row g-3">
  <?php foreach ($shops as $shop): ?>
    <div class="col-md-6 col-lg-4">
      <?= App\Core\View::capture('partials/shop_card', ['shop' => $shop]) ?>
    </div>
  <?php endforeach; ?>
</div>
