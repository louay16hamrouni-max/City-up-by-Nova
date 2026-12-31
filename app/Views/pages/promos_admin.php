<div class="dashboard-heading"><div><h1>Promo codes</h1><p>One-time discount codes members can enter at checkout. A code can be used once per member.</p></div><a class="review-primary" href="index.php?page=promo-create"><i class="fa-solid fa-plus"></i> New code</a></div>
<section class="panel review-admin-panel">
<form class="filter-bar" method="get" action="index.php"><input type="hidden" name="page" value="promos-admin">
<label class="filter-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" maxlength="40" placeholder="Search code or label…" value="<?= h($search) ?>" aria-label="Search promo codes"></label>
<select name="state" aria-label="State"><option value="">All states</option><?php foreach (['live' => 'Live', 'scheduled' => 'Scheduled', 'expired' => 'Expired', 'exhausted' => 'Used up', 'archived' => 'Archived'] as $k => $v): ?><option value="<?= $k ?>" <?= $state === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
<button class="review-primary" type="submit">Filter</button><?php if ($search !== '' || $state !== ''): ?><a class="review-link" href="index.php?page=promos-admin">Reset</a><?php endif; ?></form>
<div class="review-table-wrap"><table class="review-table"><thead><tr><th>Code</th><th>Discount</th><th>Applies to</th><th>Window</th><th>Used</th><th>State</th><th>Actions</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="7">No promo code matches your filters.</td></tr><?php endif; ?>
<?php foreach ($list as $p): $st = $p->state(); ?>
<tr><td><code class="fx-code"><?= h($p->getCode()) ?></code><br><small><?= h($p->getLabel()) ?></small></td>
<td><strong><?= h($p->valueLabel()) ?></strong><?= $p->getMinAmount() > 0 ? '<br><small>min ' . h(money($p->getMinAmount())) . '</small>' : '' ?></td>
<td><?= h($p->scopeLabel()) ?></td>
<td><small><?= $p->getStartsAt() ? h(substr($p->getStartsAt(), 0, 10)) : 'now' ?> → <?= $p->getEndsAt() ? h(substr($p->getEndsAt(), 0, 10)) : 'no end' ?></small></td>
<td><?= $p->getUsedCount() ?><?= $p->getMaxUses() > 0 ? ' / ' . $p->getMaxUses() : ' / ∞' ?></td>
<td><span class="review-status status-<?= $st === 'live' ? 'approved' : ($st === 'archived' || $st === 'scheduled' ? 'pending' : 'rejected') ?>"><?= h($st === 'exhausted' ? 'used up' : $st) ?></span></td>
<td><div class="review-admin-actions"><a class="review-action" href="index.php?page=promo-edit&amp;id=<?= $p->getId() ?>">Edit</a>
<form method="post" action="index.php?page=promo-toggle"><?= csrfField() ?><input type="hidden" name="id" value="<?= $p->getId() ?>"><button class="review-action" type="submit"><?= $p->isActive() ? 'Archive' : 'Activate' ?></button></form>
<form method="post" action="index.php?page=promo-delete" data-confirm="Delete code <?= h($p->getCode()) ?>? This cannot be undone."><?= csrfField() ?><input type="hidden" name="id" value="<?= $p->getId() ?>"><button class="review-action danger" type="submit">Delete</button></form></div></td></tr>
<?php endforeach; ?>
</tbody></table></div>
</section>
