<?php
/** @var array $months */
?>
<h1 class="h4 fw-bold mb-1">Reports</h1>
<p class="small text-muted-ep mb-4">Completed, paid orders of all shops per month. Commission is the platform's share, saved on each order.</p>
<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>Month</th><th>Completed orders</th><th>Shops</th><th class="text-end">Sales</th><th class="text-end">Commission</th><th class="text-end">To shops</th></tr></thead>
      <tbody>
        <?php foreach ($months as $m): ?>
          <tr>
            <td><?= e(date('F Y', strtotime($m['month'] . '-01'))) ?></td>
            <td><?= e($m['completed_orders']) ?></td>
            <td><?= e($m['shops']) ?></td>
            <td class="text-end"><?= e(peso($m['gross_sales'])) ?></td>
            <td class="text-end fw-semibold"><?= e(peso($m['commission'])) ?></td>
            <td class="text-end"><?= e(peso($m['shop_earnings'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($months === []): ?>
          <tr><td colspan="6" class="text-muted-ep">No completed, paid orders yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
