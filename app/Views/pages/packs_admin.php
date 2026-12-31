<div class="dashboard-heading"><div><h1>Premium packs</h1><p>Create, edit, archive and delete the packs members can buy. Higher tiers must never be cheaper than lower ones.</p></div><a class="review-primary" href="index.php?page=pack-create"><i class="fa-solid fa-plus"></i> New pack</a></div>
<section class="panel review-admin-panel">
<form class="filter-bar" method="get" action="index.php"><input type="hidden" name="page" value="packs-admin">
<label class="filter-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" maxlength="60" placeholder="Search name or code…" value="<?= h($search) ?>" aria-label="Search packs"></label>
<select name="state" aria-label="State"><option value="">All</option><option value="active" <?= $state === 'active' ? 'selected' : '' ?>>On sale</option><option value="archived" <?= $state === 'archived' ? 'selected' : '' ?>>Archived</option></select>
<button class="review-primary" type="submit">Filter</button><?php if ($search !== '' || $state !== ''): ?><a class="review-link" href="index.php?page=packs-admin">Reset</a><?php endif; ?></form>
<div class="review-table-wrap"><table class="review-table"><thead><tr><th>Rank</th><th>Pack</th><th>Price / month</th><th>Benefits</th><th>Subscribers</th><th>State</th><th>Actions</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="7">No pack matches your filters.</td></tr><?php endif; ?>
<?php foreach ($list as $p): ?>
<tr><td><?= $p->getTierRank() ?></td>
<td><span class="fx-dot" style="background:<?= h($p->getAccent()) ?>"></span><strong><?= h($p->getName()) ?></strong><?= $p->isFeatured() ? ' <span class="role-chip role-moderator">popular</span>' : '' ?><br><small><?= h($p->getCode()) ?></small></td>
<td><?= $p->isFree() ? 'Free' : h(money($p->getPriceMonthly())) ?></td>
<td><small>Rides −<?= $p->getRideDiscount() ?>% · Hotels −<?= $p->getHotelDiscount() ?>% · Cashback <?= h(rtrim(rtrim(number_format($p->getCashbackPercent(), 1), '0'), '.')) ?>% · <?= $p->getPointsMultiplier() ?>× points</small></td>
<td><?= $p->getSubscriberCount() ?></td>
<td><span class="review-status status-<?= $p->isActive() ? 'approved' : 'pending' ?>"><?= $p->isActive() ? 'on sale' : 'archived' ?></span></td>
<td><div class="review-admin-actions"><a class="review-action" href="index.php?page=pack-edit&amp;id=<?= $p->getId() ?>">Edit</a>
<form method="post" action="index.php?page=pack-toggle" data-confirm="<?= $p->isActive() ? 'Archive' : 'Put on sale' ?> this pack?"><?= csrfField() ?><input type="hidden" name="id" value="<?= $p->getId() ?>"><button class="review-action" type="submit"><?= $p->isActive() ? 'Archive' : 'Activate' ?></button></form>
<form method="post" action="index.php?page=pack-delete" data-confirm="Delete pack <?= h($p->getName()) ?>? This cannot be undone."><?= csrfField() ?><input type="hidden" name="id" value="<?= $p->getId() ?>"><button class="review-action danger" type="submit">Delete</button></form></div></td></tr>
<?php endforeach; ?>
</tbody></table></div>
</section>
