<?php
/** @var int $step where the customer is in placing an order: 1 shop, 2 print setup, 3 cart, 4 checkout */
$steps = ['Choose a service', 'Set up your print', 'Review cart', 'Check out'];
?>
<ol class="ep-steps" aria-label="Order progress">
  <?php foreach ($steps as $i => $label): $n = $i + 1; ?>
    <li class="<?= $n < $step ? 'done' : ($n === $step ? 'current' : '') ?>"<?= $n === $step ? ' aria-current="step"' : '' ?>>
      <span class="ep-step-dot" aria-hidden="true"><?= $n < $step ? '&#10003;' : e($n) ?></span>
      <span><?= e($label) ?><?php if ($n < $step): ?><span class="visually-hidden"> (done)</span><?php endif; ?></span>
    </li>
  <?php endforeach; ?>
</ol>
