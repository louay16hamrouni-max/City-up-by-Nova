<div class="dashboard-heading"><div><h1>Payments</h1><p>Cards, wallet and subscription payments. Refunds reverse cashback, points and the linked pack.</p></div><div class="fx-head-actions"><a class="review-link" href="index.php?page=finance-stats"><i class="fa-solid fa-chart-line"></i> Analytics</a><a class="review-link" href="index.php?page=invoices-admin">All invoices &raquo;</a></div></div>
<div class="live-grid fx-admin-kpis">
<div class="panel"><span>Sales volume</span><strong><?= h(money($stats['volume'])) ?></strong><small>rides, stays, bookings, packs</small></div>
<div class="panel"><span>Pack revenue</span><strong><?= h(money($stats['subscriptions'])) ?></strong><small>MRR <?= h(money($stats['mrr'])) ?> · <?= (int) $stats['subscribers'] ?> subscriber(s)</small></div>
<div class="panel"><span>Wallet float</span><strong><?= h(money($stats['float'])) ?></strong><small>top-ups <?= h(money($stats['topups'])) ?></small></div>
<div class="panel"><span>Paid · Failed</span><strong><?= (int) $stats['paid'] ?> · <?= (int) $stats['failed'] ?></strong><small>refunded <?= h(money($stats['refunded'])) ?></small></div>
</div>
<section class="panel review-admin-panel">
<form class="filter-bar" method="get" action="index.php"><input type="hidden" name="page" value="payments-admin">
<label class="filter-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" maxlength="80" placeholder="Reference, member, details…" value="<?= h($search) ?>" aria-label="Search payments"></label>
<select name="purpose" aria-label="Type"><option value="">All types</option><?php foreach (PaymentModel::PURPOSES as $k => $v): ?><option value="<?= h($k) ?>" <?= $purpose === $k ? 'selected' : '' ?>><?= h($v[0]) ?></option><?php endforeach; ?></select>
<select name="status" aria-label="Status"><option value="">All statuses</option><?php foreach (PaymentModel::STATUSES as $s): ?><option value="<?= h($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= h(ucfirst($s)) ?></option><?php endforeach; ?></select>
<button class="review-primary" type="submit">Filter</button><a class="review-link" href="index.php?page=payments-export&amp;q=<?= h(urlencode($search)) ?>&amp;purpose=<?= h(urlencode($purpose)) ?>&amp;status=<?= h(urlencode($status)) ?>"><i class="fa-solid fa-file-csv"></i> Export CSV</a><?php if ($search !== '' || $purpose !== '' || $status !== ''): ?><a class="review-link" href="index.php?page=payments-admin">Reset</a><?php endif; ?></form>
<div class="review-table-wrap"><table class="review-table"><thead><tr><th>Date</th><th>Reference</th><th>Member</th><th>Details</th><th>Method</th><th>Amount</th><th>Cashback</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if (!$items): ?><tr><td colspan="9">No payment matches your filters.</td></tr><?php endif; ?>
<?php foreach ($items as $p): ?>
<tr><td><?= h(substr($p->getCreatedAt(), 0, 16)) ?></td><td><code><?= h($p->getReference()) ?></code></td><td><?= h($p->getUsername()) ?></td><td><i class="fa-solid <?= h($p->purposeIcon()) ?>"></i> <?= h($p->getDescription()) ?><?= $p->getFailureReason() !== '' ? '<br><small class="fx-bad">' . h($p->getFailureReason()) . '</small>' : '' ?></td><td><?= h($p->sourceLabel()) ?></td><td><?= h(money($p->getAmount())) ?><?= $p->isHighValue() ? ' <span class="fx-flag" title="High-value payment"><i class="fa-solid fa-flag"></i></span>' : '' ?><?= $p->getPromoCode() !== '' ? '<br><small class="fx-promo-tag"><i class="fa-solid fa-tag"></i> ' . h($p->getPromoCode()) . '</small>' : '' ?></td><td><?= $p->getCashback() > 0 ? h(money($p->getCashback())) : '—' ?></td>
<td><span class="review-status status-<?= $p->getStatus() === 'paid' ? 'approved' : ($p->getStatus() === 'failed' ? 'rejected' : 'pending') ?>"><?= h($p->getStatus()) ?></span></td>
<td><div class="review-admin-actions"><?php if ($p->getInvoiceId()): ?><a class="review-action" href="index.php?page=invoice&amp;id=<?= $p->getInvoiceId() ?>">Invoice</a><?php endif; ?>
<?php if ($p->getStatus() === 'paid'): ?><form method="post" action="index.php?page=payment-refund" data-confirm="Refund <?= h($p->getReference()) ?> (<?= h(money($p->getAmount())) ?>)?"><?= csrfField() ?><input type="hidden" name="id" value="<?= $p->getId() ?>"><button class="review-action danger" type="submit">Refund</button></form><?php endif; ?></div></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/../partials/pagination.php'; ?></section>
