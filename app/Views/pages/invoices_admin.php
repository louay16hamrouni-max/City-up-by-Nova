<div class="dashboard-heading"><div><h1>Invoices</h1><p>Invoices are issued automatically for every successful payment and voided on refund.</p></div><a class="review-link" href="index.php?page=payments-admin">&laquo; Payments</a></div>
<section class="panel review-admin-panel">
<form class="filter-bar" method="get" action="index.php"><input type="hidden" name="page" value="invoices-admin">
<label class="filter-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" maxlength="80" placeholder="Number, name or e-mail…" value="<?= h($search) ?>" aria-label="Search invoices"></label>
<select name="status" aria-label="Status"><option value="">All</option><option value="issued" <?= $status === 'issued' ? 'selected' : '' ?>>Issued</option><option value="void" <?= $status === 'void' ? 'selected' : '' ?>>Void</option></select>
<button class="review-primary" type="submit">Filter</button><?php if ($search !== '' || $status !== ''): ?><a class="review-link" href="index.php?page=invoices-admin">Reset</a><?php endif; ?></form>
<div class="review-table-wrap"><table class="review-table"><thead><tr><th>Number</th><th>Date</th><th>Customer</th><th>Details</th><th>Excl. VAT</th><th>VAT</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
<?php if (!$items): ?><tr><td colspan="9">No invoice found.</td></tr><?php endif; ?>
<?php foreach ($items as $i): ?>
<tr><td><code><?= h($i->getNumber()) ?></code></td><td><?= h(substr($i->getIssuedAt(), 0, 10)) ?></td><td><?= h($i->getCustomerName()) ?><br><small><?= h($i->getCustomerEmail()) ?></small></td><td><?= h($i->getDescription()) ?></td><td><?= h(money($i->getSubtotalHt())) ?></td><td><?= h(money($i->getVatAmount())) ?></td><td><?= h(money($i->getTotal())) ?></td><td><span class="review-status status-<?= $i->getStatus() === 'issued' ? 'approved' : 'rejected' ?>"><?= h($i->getStatus()) ?></span></td><td><a class="review-action" href="index.php?page=invoice&amp;id=<?= $i->getId() ?>">Open</a></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/../partials/pagination.php'; ?></section>
