<?php
/** @var array $rows */
/** @var bool $canEdit */
/** @var array $sizes */
/** @var array $types */
/** @var array $ledger */
?>
<h1 class="h4 fw-bold mb-1">Inventory</h1>
<p class="text-muted-ep mb-4">Paper is taken from stock when an order is confirmed, and put back only if a confirmed order is cancelled before printing.</p>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card mb-4">
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead><tr><th>Paper</th><th>Sheets on hand</th><th>Warn at</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): $low = (int) $r['sheets_on_hand'] <= (int) $r['low_stock_threshold']; ?>
              <tr>
                <td><?= e($r['size_name'] . ' · ' . $r['type_name']) ?></td>
                <td class="fw-semibold"><?= e(number_format((int) $r['sheets_on_hand'])) ?></td>
                <td>
                  <?php if ($canEdit): ?>
                    <form class="d-flex gap-2" method="post" action="<?= e(url('/shop/stock/threshold')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="paper_size_id" value="<?= e($r['paper_size_id']) ?>">
                      <input type="hidden" name="paper_type_id" value="<?= e($r['paper_type_id']) ?>">
                      <input class="form-control form-control-sm" style="max-width: 6rem" name="low_stock_threshold" value="<?= e($r['low_stock_threshold']) ?>" inputmode="numeric" aria-label="Warn at">
                      <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                    </form>
                  <?php else: ?>
                    <?= e($r['low_stock_threshold']) ?>
                  <?php endif; ?>
                </td>
                <td><?php if ((int) $r['sheets_on_hand'] === 0): ?><span class="badge status-cancelled">Out of stock</span><?php elseif ($low): ?><span class="badge status-pending">Low</span><?php endif; ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if ($rows === []): ?>
              <tr><td colspan="4" class="text-muted-ep">No paper yet. Add price options to your services, then add stock here.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <?php if ($canEdit): ?>
      <div class="card mb-4">
        <div class="card-header">Add or remove stock</div>
        <div class="card-body">
          <form method="post" action="<?= e(url('/shop/stock/adjust')) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-6">
                <label class="form-label" for="paper_size_id">Size</label>
                <select class="form-select<?= invalid('paper_size_id') ?>" id="paper_size_id" name="paper_size_id">
                  <?php foreach ($sizes as $s): ?><option value="<?= e($s['paper_size_id']) ?>" <?= old('paper_size_id') === (string) $s['paper_size_id'] ? 'selected' : '' ?>><?= e($s['size_name']) ?></option><?php endforeach; ?>
                </select>
                <?= feedback('paper_size_id') ?>
              </div>
              <div class="col-6">
                <label class="form-label" for="paper_type_id">Type</label>
                <select class="form-select" id="paper_type_id" name="paper_type_id">
                  <?php foreach ($types as $t): ?><option value="<?= e($t['paper_type_id']) ?>" <?= old('paper_type_id') === (string) $t['paper_type_id'] ? 'selected' : '' ?>><?= e($t['type_name']) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label" for="change_sheets">Change in sheets</label>
                <input class="form-control<?= invalid('change_sheets') ?>" id="change_sheets" name="change_sheets" value="<?= e(old('change_sheets')) ?>" inputmode="numeric" placeholder="500 to add, -20 to remove">
                <?= feedback('change_sheets') ?>
              </div>
              <div class="col-12">
                <label class="form-label" for="reason">Reason</label>
                <input class="form-control<?= invalid('reason') ?>" id="reason" name="reason" value="<?= e(old('reason')) ?>" maxlength="255" placeholder="e.g. delivery from supplier, paper jam">
                <?= feedback('reason') ?>
              </div>
            </div>
            <button class="btn btn-primary mt-3" type="submit">Save change</button>
          </form>
        </div>
      </div>
    <?php else: ?>
      <div class="alert alert-info">Only the shop owner can change stock. Ask them to restock when paper is low.</div>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-header">Stock history (latest 30)</div>
  <div class="table-responsive">
    <table class="table mb-0 align-middle small">
      <thead><tr><th>When</th><th>Paper</th><th>Change</th><th>Why</th><th>By</th></tr></thead>
      <tbody>
        <?php foreach ($ledger as $l): ?>
          <tr>
            <td class="text-nowrap"><?= e(when($l['created_at'])) ?></td>
            <td><?= e($l['size_name'] . ' · ' . $l['type_name']) ?></td>
            <td class="<?= (int) $l['change_sheets'] < 0 ? 'text-danger' : 'text-success' ?> fw-semibold"><?= (int) $l['change_sheets'] > 0 ? '+' : '' ?><?= e($l['change_sheets']) ?></td>
            <td><?= e($l['reason']) ?><?= $l['order_number'] ? ' · ' . e($l['order_number']) : '' ?></td>
            <td><?= e($l['first_name'] . ' ' . $l['last_name']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($ledger === []): ?>
          <tr><td colspan="5" class="text-muted-ep">No stock changes yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
