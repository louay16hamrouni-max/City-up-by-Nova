<?php $tab = 'payments'; ?>
<section class="fx-hero fx-hero-slim"><div class="fx-hero-copy"><span class="fx-eyebrow"><i class="fa-solid fa-receipt"></i> PAYMENTS</span><h1>Your payments and invoices</h1><p>Every payment, with its invoice, in one place.</p></div></section>
<div class="fx-container">
<?php require __DIR__ . '/../partials/finance_tabs.php'; ?>
<div class="fx-kpis fx-kpis-row"><div class="fx-panel"><strong><?= h(money($totals['spent'])) ?></strong><span>spent in total</span></div><div class="fx-panel"><strong><?= h(money($totals['saved'])) ?></strong><span>saved with your pack</span></div><div class="fx-panel"><strong><?= h(money($totals['cashback'])) ?></strong><span>cashback earned</span></div></div>
<section class="fx-panel">
<form class="filter-bar" method="get" action="index.php"><input type="hidden" name="page" value="payments">
<select name="purpose" aria-label="Type"><option value="">All types</option><?php foreach (PaymentModel::PURPOSES as $k => $v): ?><option value="<?= h($k) ?>" <?= $purpose === $k ? 'selected' : '' ?>><?= h($v[0]) ?></option><?php endforeach; ?></select>
<select name="status" aria-label="Status"><option value="">All statuses</option><?php foreach (PaymentModel::STATUSES as $s): ?><option value="<?= h($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= h(ucfirst($s)) ?></option><?php endforeach; ?></select>
<button class="fx-btn fx-btn-accent" style="--accent:#1667e8" type="submit">Filter</button><?php if ($purpose !== '' || $status !== ''): ?><a class="review-link" href="index.php?page=payments">Reset</a><?php endif; ?><a class="fx-btn fx-btn-outline" href="index.php?page=payments-mine-export"><i class="fa-solid fa-file-csv"></i> Export CSV</a></form>
<div class="fx-table-wrap"><table class="fx-table"><thead><tr><th>Date</th><th>Reference</th><th>Details</th><th>Paid with</th><th class="fx-num">Amount</th><th>Status</th><th></th></tr></thead><tbody>
<?php if (!$payments): ?><tr><td colspan="7">No payment found.</td></tr><?php endif; ?>
<?php foreach ($payments as $p): ?>
<tr><td><?= h(substr($p->getCreatedAt(), 0, 16)) ?></td><td><code><?= h($p->getReference()) ?></code></td><td><i class="fa-solid <?= h($p->purposeIcon()) ?>"></i> <?= h($p->getDescription()) ?><?php if ($p->getFailureReason() !== ''): ?><small class="fx-bad"><?= h($p->getFailureReason()) ?></small><?php endif; ?></td><td><?= h($p->sourceLabel()) ?></td><td class="fx-num"><?= h(money($p->getAmount())) ?></td><td><span class="fx-status fx-status-<?= h($p->getStatus()) ?>"><?= h($p->getStatus()) ?></span></td><td><?php if ($p->getInvoiceId()): ?><a class="review-link" href="index.php?page=invoice&amp;id=<?= $p->getInvoiceId() ?>">Invoice</a><?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/../partials/pagination.php'; ?>
</section>
</div>
