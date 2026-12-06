<?php

use App\Core\Session;

foreach (Session::flashed('messages') ?? [] as [$type, $text]): ?>
  <div class="alert alert-<?= e($type) ?> alert-dismissible fade show" role="alert">
    <?= e($text) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endforeach;
