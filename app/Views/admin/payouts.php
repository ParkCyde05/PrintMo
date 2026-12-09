<?php
/** @var array $payouts */
?>
<h1 class="h4 fw-bold mb-1">Payouts</h1>
<p class="text-muted-ep mb-4">Send the money outside the app (e.g. bank transfer or GCash), then mark the request paid.</p>
<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>Shop</th><th>Requested by</th><th>Requested</th><th class="text-end">Amount</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($payouts as $p): ?>
          <tr>
            <td><?= e($p['shop_name']) ?></td>
            <td class="small"><?= e($p['first_name'] . ' ' . $p['last_name']) ?><br><span class="text-muted-ep"><?= e($p['email']) ?></span></td>
            <td class="small text-nowrap"><?= e(when($p['requested_at'])) ?></td>
            <td class="text-end fw-semibold"><?= e(peso($p['amount'])) ?></td>
            <td>
              <span class="badge <?= $p['status'] === 'paid' ? 'status-paid' : 'status-pending' ?>"><?= e(label($p['status'])) ?></span>
              <?php if ($p['paid_at']): ?><div class="small text-muted-ep"><?= e(when($p['paid_at'])) ?></div><?php endif; ?>
            </td>
            <td class="text-end">
              <?php if ($p['status'] === 'requested'): ?>
                <form method="post" action="<?= e(url('/admin/payouts/' . $p['payout_id'] . '/paid')) ?>" data-confirm="Mark <?= e(peso($p['amount'])) ?> to <?= e($p['shop_name']) ?> as paid?">
                  <?= csrf_field() ?>
                  <button class="btn btn-sm btn-primary" type="submit">Mark paid</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($payouts === []): ?>
          <tr><td colspan="6" class="text-muted-ep">No payout requests.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
