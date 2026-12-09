<?php
/** @var array $balance */
/** @var array $months */
/** @var array $payouts */
$available = $balance['available_balance'] ?? '0.00'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <h1 class="h4 fw-bold mb-0">Earnings</h1>
  <a class="small" href="<?= e(url('/shop/transactions')) ?>">All transactions</a>
</div>
<div class="row g-3 mb-4">
  <?php foreach ([['Net earnings', 'net_earnings'], ['Paid out', 'paid_out'], ['Requested', 'requested'], ['Available', 'available_balance']] as [$text, $key]): ?>
    <div class="col-6 col-lg-3">
      <div class="card h-100"><div class="card-body">
        <div class="small text-muted-ep"><?= e($text) ?></div>
        <div class="h5 fw-bold mb-0"><?= e(peso(ltrim((string) ($balance[$key] ?? '0.00'), '-'))) ?><?= str_starts_with((string) ($balance[$key] ?? ''), '-') ? ' (negative)' : '' ?></div>
      </div></div>
    </div>
  <?php endforeach; ?>
</div>
<p class="small text-muted-ep">Earnings count completed, paid orders only, minus the platform commission saved on each order.</p>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card mb-4">
      <div class="card-header">Per month</div>
      <div class="table-responsive">
        <table class="table mb-0 align-middle small">
          <thead><tr><th>Month</th><th>Completed orders</th><th class="text-end">Sales</th><th class="text-end">Commission</th><th class="text-end">Net</th></tr></thead>
          <tbody>
            <?php foreach ($months as $m): ?>
              <tr>
                <td><?= e(date('F Y', strtotime($m['month'] . '-01'))) ?></td>
                <td><?= e($m['completed_orders']) ?></td>
                <td class="text-end"><?= e(peso($m['gross_sales'])) ?></td>
                <td class="text-end">− <?= e(peso($m['commission'])) ?></td>
                <td class="text-end fw-semibold"><?= e(peso($m['net_earnings'])) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if ($months === []): ?>
              <tr><td colspan="5" class="text-muted-ep">No completed, paid orders yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card mb-4">
      <div class="card-header">Request a payout</div>
      <div class="card-body">
        <form method="post" action="<?= e(url('/shop/payouts')) ?>" novalidate>
          <?= csrf_field() ?>
          <label class="form-label" for="amount">Amount (₱)</label>
          <input class="form-control<?= invalid('amount') ?>" id="amount" name="amount" inputmode="decimal" value="<?= e(old('amount')) ?>" placeholder="e.g. 500.00">
          <?= feedback('amount') ?>
          <div class="form-text">Up to your available balance. The admin marks it paid when the money is sent.</div>
          <button class="btn btn-primary mt-2" type="submit"<?= str_starts_with($available, '-') || (float) $available <= 0 ? ' disabled' : '' ?>>Request payout</button>
        </form>
      </div>
    </div>
    <div class="card">
      <div class="card-header">Payout requests</div>
      <ul class="list-group list-group-flush small">
        <?php foreach ($payouts as $p): ?>
          <li class="list-group-item d-flex justify-content-between gap-2">
            <span><?= e(peso($p['amount'])) ?> · requested <?= e(when($p['requested_at'])) ?><?= $p['paid_at'] ? ' · paid ' . e(when($p['paid_at'])) : '' ?></span>
            <span class="badge <?= $p['status'] === 'paid' ? 'status-paid' : 'status-pending' ?>"><?= e(label($p['status'])) ?></span>
          </li>
        <?php endforeach; ?>
        <?php if ($payouts === []): ?>
          <li class="list-group-item text-muted-ep">No payout requests yet.</li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</div>
