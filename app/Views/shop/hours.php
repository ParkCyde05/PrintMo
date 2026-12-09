<?php
/** @var array $weekdays */
/** @var array $hours */
?>
<h1 class="h4 fw-bold mb-1">Opening hours</h1>
<p class="text-muted-ep mb-4">Days without a tick are closed. The estimated completion time counts only open hours.</p>
<form method="post" action="<?= e(url('/shop/hours')) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="card mb-3">
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead><tr><th>Day</th><th>Open</th><th>Opens at</th><th>Closes at</th></tr></thead>
        <tbody>
          <?php foreach ($weekdays as $day => $name):
              $open = isset($hours[$day]);
              $opens = $open ? substr($hours[$day][0], 0, 5) : '08:00';
              $closes = $open ? substr($hours[$day][1], 0, 5) : '17:00';
          ?>
            <tr>
              <td><?= e($name) ?></td>
              <td><input class="form-check-input" type="checkbox" name="open_<?= e($day) ?>" value="1" aria-label="Open on <?= e($name) ?>" <?= $open ? 'checked' : '' ?>></td>
              <td>
                <input class="form-control<?= invalid('opens_' . $day) ?>" type="time" name="opens_<?= e($day) ?>" value="<?= e(old('opens_' . $day, $opens)) ?>" aria-label="<?= e($name) ?> opens at">
                <?= feedback('opens_' . $day) ?>
              </td>
              <td>
                <input class="form-control<?= invalid('closes_' . $day) ?>" type="time" name="closes_<?= e($day) ?>" value="<?= e(old('closes_' . $day, $closes)) ?>" aria-label="<?= e($name) ?> closes at">
                <?= feedback('closes_' . $day) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <button class="btn btn-primary px-4" type="submit">Save hours</button>
</form>
