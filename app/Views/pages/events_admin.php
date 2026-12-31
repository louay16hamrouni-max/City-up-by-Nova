<div class="dashboard-heading"><div><h1>Events</h1><p>Create and manage the events of the city. Each event owns its activities (sessions with capacity and price).</p></div>
<a class="review-primary" href="index.php?page=event-form"><i class="fa-solid fa-plus"></i> New event</a></div>
<section class="panel review-admin-panel">
<form class="filter-bar" method="get" action="index.php" data-validate novalidate><input type="hidden" name="page" value="events-admin">
<label class="filter-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" maxlength="100" placeholder="Title, venue, address or city…" value="<?= h($search) ?>" aria-label="Search"></label>
<select name="status" aria-label="Status"><option value="">All statuses</option><?php foreach (EventModel::STATUSES as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
<select name="category" aria-label="Category"><option value="">All categories</option><?php foreach (EventModel::CATEGORIES as $k => $c): ?><option value="<?= $k ?>" <?= $category === $k ? 'selected' : '' ?>><?= h($c[0]) ?></option><?php endforeach; ?></select>
<button class="review-primary" type="submit">Filter</button><?php if ($search !== '' || $status !== '' || $category !== ''): ?><a class="review-link" href="index.php?page=events-admin">Reset</a><?php endif; ?></form>
<div class="review-table-wrap"><table class="review-table ev-table"><thead><tr><th>Event</th><th>Dates</th><th>Category</th><th>Activities</th><th>Fill rate</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if (!$items): ?><tr><td colspan="7">No event matches your filters.</td></tr><?php endif; ?>
<?php foreach ($items as $e): ?>
<tr><td><div class="ev-cell"><span class="ev-thumb" style="<?= h(evCoverStyle($e)) ?>"><?php if (!$e->getCoverImage()): ?><i class="fa-solid <?= h($e->getCategoryIcon()) ?>"></i><?php endif; ?></span><div><b><?= h($e->getTitle()) ?></b><?= $e->isFeatured() ? ' <i class="fa-solid fa-star ev-star" title="Featured"></i>' : '' ?><br><small><?= h($e->getAddress()) ?></small></div></div></td>
<td><?= h(evWhen($e->getStartsAt(), $e->getEndsAt())) ?></td><td><?= h($e->getCategoryLabel()) ?></td>
<td><a class="review-link" href="index.php?page=activities-admin&amp;event_id=<?= $e->getId() ?>"><?= $e->getActivityCount() ?> activit<?= $e->getActivityCount() === 1 ? 'y' : 'ies' ?></a></td>
<td><div class="ev-meter small"><span style="width:<?= min(100, $e->getFillRate()) ?>%"></span></div><small><?= $e->getBooked() ?>/<?= $e->getCapacity() ?> seats</small></td>
<td><span class="ev-status ev-ev-<?= h($e->getStatus()) ?>"><?= h($e->getStatus()) ?></span></td>
<td><div class="review-admin-actions"><a class="review-action" href="index.php?page=event&amp;id=<?= $e->getId() ?>">View</a><a class="review-action" href="index.php?page=activity-form&amp;event_id=<?= $e->getId() ?>">+ Activity</a><a class="review-action" href="index.php?page=event-form&amp;id=<?= $e->getId() ?>">Edit</a>
<?php if (hasRole('admin')): ?><form method="post" action="index.php?page=event-delete" data-confirm="Delete « <?= h($e->getTitle()) ?> » and all its activities?"><?= csrfField() ?><input type="hidden" name="id" value="<?= $e->getId() ?>"><button class="review-action danger" type="submit">Delete</button></form><?php endif; ?></div></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php require __DIR__ . '/../partials/pagination.php'; ?></section>
