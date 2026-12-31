<div class="dashboard-heading"><div><h1>Subscriptions</h1><p>Every member subscription joined with its pack. Grant, edit or delete subscriptions.</p></div><a class="review-primary" href="index.php?page=sub-create"><i class="fa-solid fa-gift"></i> Grant a pack</a></div>
<section class="panel review-admin-panel">
<form class="filter-bar" method="get" action="index.php"><input type="hidden" name="page" value="subs-admin">
<label class="filter-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" maxlength="100" placeholder="Search member…" value="<?= h($search) ?>" aria-label="Search members"></label>
<select name="pack" aria-label="Pack"><option value="">All packs</option><?php foreach ($packList as $p): ?><option value="<?= $p->getId() ?>" <?= $packId === $p->getId() ? 'selected' : '' ?>><?= h($p->getName()) ?></option><?php endforeach; ?></select>
<select name="status" aria-label="Status"><option value="">All statuses</option><?php foreach (UserSubscriptionModel::STATUSES as $s): ?><option value="<?= h($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= h(ucfirst($s)) ?></option><?php endforeach; ?></select>
<button class="review-primary" type="submit">Filter</button><?php if ($search !== '' || $status !== '' || $packId): ?><a class="review-link" href="index.php?page=subs-admin">Reset</a><?php endif; ?></form>
<div class="review-table-wrap"><table class="review-table"><thead><tr><th>ID</th><th>Member</th><th>Pack</th><th>Duration</th><th>Paid</th><th>Status</th><th>Period</th><th>Actions</th></tr></thead><tbody>
<?php if (!$items): ?><tr><td colspan="8">No subscription matches your filters.</td></tr><?php endif; ?>
<?php foreach ($items as $s): $st = $s->effectiveStatus(); ?>
<tr><td><?= $s->getId() ?></td><td><a class="review-link" href="index.php?page=user-show&amp;id=<?= $s->getUserId() ?>"><?= h($s->getUsername()) ?></a><br><small><?= h($s->getEmail()) ?></small></td>
<td><span class="fx-dot" style="background:<?= h($s->getPackAccent()) ?>"></span><?= h($s->getPackName()) ?></td><td><?= h(PackService::durationLabel($s->getDurationMonths())) ?></td><td><?= h(money($s->getPricePaid())) ?></td>
<td><span class="review-status status-<?= $st === 'active' ? 'approved' : ($st === 'cancelled' ? 'pending' : 'rejected') ?>"><?= h($st) ?></span><?= $s->isAutoRenew() && $st === 'active' ? '<br><small>auto-renew</small>' : '' ?></td>
<td><small><?= h(substr($s->getStartsAt(), 0, 10)) ?> → <?= h(substr($s->getEndsAt(), 0, 10)) ?></small></td>
<td><div class="review-admin-actions"><a class="review-action" href="index.php?page=sub-edit&amp;id=<?= $s->getId() ?>">Edit</a>
<form method="post" action="index.php?page=sub-delete" data-confirm="Delete this subscription? Payments linked to it are kept."><?= csrfField() ?><input type="hidden" name="id" value="<?= $s->getId() ?>"><button class="review-action danger" type="submit">Delete</button></form></div></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/../partials/pagination.php'; ?></section>
