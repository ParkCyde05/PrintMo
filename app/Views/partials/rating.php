<?php
/** @var string|null $rating average stars from Shops (r.rating); null = nobody rated the shop yet */
/** @var string|int|null $count how many customers rated it */
?>
<?php if ($rating === null): ?>
  <span class="small text-muted-ep">No ratings yet</span>
<?php else: ?>
  <span class="small"><span class="ep-star" aria-hidden="true">&#9733;</span> <span class="fw-semibold"><?= e(number_format((float) $rating, 1)) ?></span><span class="visually-hidden"> out of 5 stars</span> <span class="text-muted-ep">(<?= e((int) $count) ?> <?= (int) $count === 1 ? 'rating' : 'ratings' ?>)</span></span>
<?php endif; ?>
