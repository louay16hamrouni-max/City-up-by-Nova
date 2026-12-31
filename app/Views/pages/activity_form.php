<?php
$g = static fn(string $k, string $d) => $old !== null ? (string) ($old[$k] ?? $d) : $d;
$val = [
  'title' => $g('title', $activity?->getTitle() ?? ''), 'description' => $g('description', $activity?->getDescription() ?? ''),
  'capacity' => $g('capacity', (string) ($activity?->getCapacity() ?? 20)), 'price' => $g('price', $activity ? rtrim(rtrim(number_format($activity->getPrice(), 3, '.', ''), '0'), '.') ?: '0' : '0'),
  'max_per_booking' => $g('max_per_booking', (string) ($activity?->getMaxPerBooking() ?? 4)), 'status' => $g('status', $activity?->getStatus() ?? 'open'),
  'starts_at' => $old !== null ? (string) ($old['starts_at'] ?? '') : evInputDt($activity?->getStartsAt()),
  'ends_at' => $old !== null ? (string) ($old['ends_at'] ?? '') : evInputDt($activity?->getEndsAt()),
];
$bounds = [];
foreach ($eventOptions as $o) { $bounds[(int) $o['id']] = [date('Y-m-d\TH:i', strtotime($o['starts_at'])), date('Y-m-d\TH:i', strtotime($o['ends_at']))]; }
$cur = $bounds[$eventId] ?? ['', ''];
?>
<div class="dashboard-heading"><div><h1><?= $activity ? 'Edit activity' : 'New activity' ?></h1><p>An activity must take place within the dates of its event. Capacity cannot go below the seats already booked.</p></div><a class="review-link" href="index.php?page=activities-admin<?= $eventId ? '&amp;event_id=' . $eventId : '' ?>">&laquo; Back to activities</a></div>
<section class="panel review-admin-panel form-panel ev-form-panel">
<?php foreach ($errors as $err): ?><p class="auth-error"><?= h($err) ?></p><?php endforeach; ?>
<?php if ($activity && $activity->getBooked() > 0): ?><p class="ev-alert ev-alert-info"><i class="fa-solid fa-circle-info"></i> <?= $activity->getBooked() ?> seat(s) already booked, <?= $activity->getWaiting() ?> on the waiting list.</p><?php endif; ?>
<form method="post" class="admin-form ev-form" action="index.php?page=activity-form<?= $activity ? '&amp;id=' . $activity->getId() : '' ?>" data-validate novalidate data-bounds='<?= h(json_encode($bounds)) ?>'><?= csrfField() ?><input type="hidden" name="id" value="<?= $activity ? $activity->getId() : 0 ?>">
<label class="span2">Event<select name="event_id" id="ac-event" required data-label="Event"><option value="">— Choose an event —</option><?php foreach ($eventOptions as $o): ?><option value="<?= (int) $o['id'] ?>" <?= $eventId === (int) $o['id'] ? 'selected' : '' ?>><?= h($o['title']) ?> (<?= date('d/m/Y', strtotime($o['starts_at'])) ?>)<?= $o['status'] === 'cancelled' ? ' - cancelled' : '' ?></option><?php endforeach; ?></select></label>
<label class="span2">Title<input name="title" required minlength="3" maxlength="120" data-label="Title" value="<?= h($val['title']) ?>" placeholder="Opening concert"></label>
<label>Starts<input id="ac-start" type="datetime-local" name="starts_at" required data-label="Start" data-min="<?= h($cur[0]) ?>" data-max="<?= h($cur[1]) ?>" value="<?= h($val['starts_at']) ?>"></label>
<label>Ends<input id="ac-end" type="datetime-local" name="ends_at" required data-label="End" data-after="#ac-start" data-min="<?= h($cur[0]) ?>" data-max="<?= h($cur[1]) ?>" value="<?= h($val['ends_at']) ?>"></label>
<label>Capacity (seats)<input id="ac-cap" type="number" name="capacity" required min="1" max="5000" step="1" data-label="Capacity" value="<?= h($val['capacity']) ?>"></label>
<label>Max seats per booking<input type="number" name="max_per_booking" required min="1" max="10" step="1" data-label="Max seats" data-lte="#ac-cap" value="<?= h($val['max_per_booking']) ?>"></label>
<label>Price per seat (<?= h(config('currency', 'TND')) ?>)<input type="text" name="price" inputmode="decimal" required pattern="\d{1,5}([.,]\d{1,3})?" data-pattern-message="Price must be a number like 25 or 12.500 (0 = free)." data-label="Price" value="<?= h($val['price']) ?>"></label>
<label>Status<select name="status" data-label="Status"><?php foreach (ActivityModel::STATUSES as $s): ?><option value="<?= $s ?>" <?= $val['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select><small class="ev-hint">Closed = no new bookings. Cancelled = hidden from booking.</small></label>
<label class="span2">Description <small class="ev-hint">optional, max 500</small><textarea name="description" rows="3" maxlength="500" data-label="Description" data-counter><?= h($val['description']) ?></textarea></label>
<div class="form-actions span2"><button class="review-primary" type="submit"><?= $activity ? 'Save changes' : 'Create activity' ?></button><a class="review-link" href="index.php?page=activities-admin<?= $eventId ? '&amp;event_id=' . $eventId : '' ?>">Cancel</a></div>
</form></section>
