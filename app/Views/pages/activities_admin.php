<div class="dashboard-heading"><div><h1>Activities</h1><p>Sessions of each event: schedule, capacity, price and seat limits.</p></div>
<a class="review-primary" href="index.php?page=activity-form<?= $eventId ? '&amp;event_id=' . $eventId : '' ?>"><i class="fa-solid fa-plus"></i> New activity</a></div>
<section class="panel review-admin-panel">
<form class="filter-bar" method="get" action="index.php" data-validate novalidate><input type="hidden" name="page" value="activities-admin">
<label class="filter-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" maxlength="100" placeholder="Activity or event…" value="<?= h($search) ?>" aria-label="Search"></label>
<select name="event_id" aria-label="Event"><option value="">All events</option><?php foreach ($eventOptions as $o): ?><option value="<?= (int) $o['id'] ?>" <?= $eventId === (int) $o['id'] ? 'selected' : '' ?>><?= h($o['title']) ?></option><?php endforeach; ?></select>
<select name="status" aria-label="Status"><option value="">All statuses</option><?php foreach (ActivityModel::STATUSES as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
<button class="review-primary" type="submit">Filter</button><?php if ($search !== '' || $status !== '' || $eventId): ?><a class="review-link" href="index.php?page=activities-admin">Reset</a><?php endif; ?></form>
<div class="review-table-wrap"><table class="review-table ev-table"><thead><tr><th>Activity</th><th>Event</th><th>When</th><th>Seats</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if (!$items): ?><tr><td colspan="7">No activity yet. Create the first one.</td></tr><?php endif; ?>
<?php foreach ($items as $a): ?>
<tr><td><b><?= h($a->getTitle()) ?></b><br><small>max <?= $a->getMaxPerBooking() ?> / booking</small></td>
<td><a class="review-link" href="index.php?page=event-form&amp;id=<?= $a->getEventId() ?>"><?= h($a->getEventTitle()) ?></a></td>
<td><?= h(evWhen($a->getStartsAt(), $a->getEndsAt())) ?></td>
<td><div class="ev-meter small <?= $a->getFillRate() >= 100 ? 'full' : '' ?>"><span style="width:<?= $a->getFillRate() ?>%"></span></div><small><?= $a->getBooked() ?>/<?= $a->getCapacity() ?><?= $a->getWaiting() ? ' · ' . $a->getWaiting() . ' waiting' : '' ?></small></td>
<td><?= h(evPrice($a->getPrice())) ?></td><td><span class="ev-status ev-ac-<?= h($a->getStatus()) ?>"><?= h($a->getStatus()) ?></span></td>
<td><div class="review-admin-actions"><a class="review-action" href="index.php?page=reservations-admin&amp;activity=<?= $a->getId() ?>">Bookings</a><a class="review-action" href="index.php?page=activity-form&amp;id=<?= $a->getId() ?>">Edit</a>
<?php if (hasRole('admin')): ?><form method="post" action="index.php?page=activity-delete" data-confirm="Delete this activity?"><?= csrfField() ?><input type="hidden" name="id" value="<?= $a->getId() ?>"><button class="review-action danger" type="submit">Delete</button></form><?php endif; ?></div></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php require __DIR__ . '/../partials/pagination.php'; ?></section>
