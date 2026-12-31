<?php $exportUrl = 'index.php?' . http_build_query(array_filter(['page' => 'reservations-export', 'q' => $f['q'], 'status' => $f['status'], 'event' => $f['event'], 'activity' => $f['activity']])); ?>
<div class="dashboard-heading"><div><h1>Reservations desk</h1><p>Check guests in at the entrance, cancel bookings, follow the waiting lists.</p></div><a class="review-primary" href="<?= h($exportUrl) ?>"><i class="fa-solid fa-file-csv"></i> Export CSV</a></div>
<section class="panel review-admin-panel">
<form class="filter-bar" method="get" action="index.php" data-validate novalidate><input type="hidden" name="page" value="reservations-admin">
<label class="filter-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" maxlength="100" placeholder="Ticket code, user, email, activity…" value="<?= h($f['q']) ?>" aria-label="Search"></label>
<select name="status" aria-label="Status"><option value="">All statuses</option><?php foreach (ReservationModel::LABELS as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
<select name="event" aria-label="Event"><option value="">All events</option><?php foreach ($eventOptions as $o): ?><option value="<?= (int) $o['id'] ?>" <?= $f['event'] === (int) $o['id'] ? 'selected' : '' ?>><?= h($o['title']) ?></option><?php endforeach; ?></select>
<?php if ($f['activity']): ?><input type="hidden" name="activity" value="<?= (int) $f['activity'] ?>"><?php endif; ?>
<button class="review-primary" type="submit">Filter</button><?php if ($f['q'] !== '' || $f['status'] !== '' || $f['event'] || $f['activity']): ?><a class="review-link" href="index.php?page=reservations-admin">Reset</a><?php endif; ?></form>
<div class="review-table-wrap"><table class="review-table ev-table"><thead><tr><th>Ticket</th><th>Guest</th><th>Activity</th><th>When</th><th>Seats</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if (!$items): ?><tr><td colspan="8">No reservation found.</td></tr><?php endif; ?>
<?php foreach ($items as $r): $now = time(); $start = strtotime($r->getActivityStart()); $end = strtotime($r->getActivityEnd()); ?>
<tr><td><code><?= h($r->getCode()) ?></code><br><small><?= h(substr($r->getCreatedAt(), 0, 16)) ?></small></td>
<td><b><?= h($r->getUsername()) ?></b><br><small><?= h($r->getEmail()) ?></small></td>
<td><?= h($r->getActivityTitle()) ?><br><small><?= h($r->getEventTitle()) ?></small></td>
<td><?= h(evWhen($r->getActivityStart(), $r->getActivityEnd())) ?></td><td><?= $r->getSeats() ?></td><td><?= $r->getTotalPrice() > 0 ? h(evPrice($r->getTotalPrice())) : 'Free' ?></td>
<td><span class="ev-status ev-st-<?= h($r->getStatus()) ?>"><?= h($r->getStatusLabel()) ?></span><?= $r->getStatus() === 'waitlisted' ? '<br><small>#' . $r->getQueuePosition() . ' in queue</small>' : '' ?><?= $r->getCheckedInAt() ? '<br><small>' . h(substr($r->getCheckedInAt(), 11, 5)) . '</small>' : '' ?></td>
<td><div class="review-admin-actions">
<?php if ($r->getStatus() === 'confirmed' && $now >= $start - 7200 && $now <= $end): ?><form method="post" action="index.php?page=reservation-action"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r->getId() ?>"><input type="hidden" name="action" value="checkin"><input type="hidden" name="return_status" value="<?= h($f['status']) ?>"><input type="hidden" name="return_q" value="<?= h($f['q']) ?>"><button class="review-action ok" type="submit"><i class="fa-solid fa-right-to-bracket"></i> Check in</button></form><?php endif; ?>
<?php if ($r->getStatus() === 'confirmed' && $now > $end): ?><form method="post" action="index.php?page=reservation-action"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r->getId() ?>"><input type="hidden" name="action" value="noshow"><button class="review-action" type="submit">No-show</button></form><?php endif; ?>
<?php if (in_array($r->getStatus(), ['confirmed', 'waitlisted'], true)): ?><form method="post" action="index.php?page=reservation-action" data-confirm="Cancel reservation <?= h($r->getCode()) ?>? <?= $r->getStatus() === 'confirmed' ? 'The next person on the waiting list will be confirmed.' : '' ?>"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r->getId() ?>"><input type="hidden" name="action" value="cancel"><button class="review-action danger" type="submit">Cancel</button></form><?php endif; ?>
<a class="review-action" href="index.php?page=reservation-ticket&amp;id=<?= $r->getId() ?>">Ticket</a></div></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php require __DIR__ . '/../partials/pagination.php'; ?></section>
