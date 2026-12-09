<?php
/** @var array $shop */
// Shop info and address fields, shared by the sign-up form and the shop details form.
// $shop: the current values (empty array on sign-up).
$val = static fn (string $field): string => old($field, (string) ($shop[$field] ?? ''));
?>
<div class="col-md-6">
  <label class="form-label" for="shop_name">Shop name</label>
  <input class="form-control<?= invalid('shop_name') ?>" id="shop_name" name="shop_name" value="<?= e($val('shop_name')) ?>" maxlength="100" required>
  <?= feedback('shop_name') ?>
</div>
<div class="col-md-6">
  <label class="form-label" for="contact_number">Shop contact number</label>
  <input class="form-control<?= invalid('contact_number') ?>" id="contact_number" name="contact_number" value="<?= e($val('contact_number')) ?>" placeholder="09171234567" inputmode="tel" required>
  <?= feedback('contact_number') ?>
</div>
<div class="col-12">
  <label class="form-label" for="description">Short description <span class="text-muted-ep">(optional)</span></label>
  <textarea class="form-control<?= invalid('description') ?>" id="description" name="description" rows="2" maxlength="500"><?= e($val('description')) ?></textarea>
  <?= feedback('description') ?>
</div>
<div class="col-md-6">
  <label class="form-label" for="address_line">Street address</label>
  <input class="form-control<?= invalid('address_line') ?>" id="address_line" name="address_line" value="<?= e($val('address_line')) ?>" maxlength="150" required>
  <?= feedback('address_line') ?>
</div>
<div class="col-md-3">
  <label class="form-label" for="barangay">Barangay</label>
  <input class="form-control<?= invalid('barangay') ?>" id="barangay" name="barangay" value="<?= e($val('barangay')) ?>" maxlength="100" required>
  <?= feedback('barangay') ?>
</div>
<div class="col-md-3">
  <label class="form-label" for="city">City</label>
  <input class="form-control<?= invalid('city') ?>" id="city" name="city" value="<?= e($val('city')) ?>" maxlength="100" required>
  <?= feedback('city') ?>
</div>
<div class="col-md-6">
  <label class="form-label" for="landmark">Landmark <span class="text-muted-ep">(optional)</span></label>
  <input class="form-control<?= invalid('landmark') ?>" id="landmark" name="landmark" value="<?= e($val('landmark')) ?>" maxlength="150" placeholder="e.g. across the main gate">
  <?= feedback('landmark') ?>
</div>
<div class="col-md-6">
  <label class="form-label" for="maps_url">Google Maps link <span class="text-muted-ep">(optional)</span></label>
  <input class="form-control<?= invalid('maps_url') ?>" id="maps_url" name="maps_url" value="<?= e($val('maps_url')) ?>" maxlength="500" placeholder="https://maps.app.goo.gl/...">
  <?= feedback('maps_url') ?>
</div>
