<?php
$v = static function (string $k, string $d = '') use ($old, $event) {
    if ($old !== null) { return (string) ($old[$k] ?? $d); }
    return $d;
};
$val = [
  'title' => $v('title', $event?->getTitle() ?? ''), 'category' => $v('category', $event?->getCategory() ?? 'culture'),
  'description' => $v('description', $event?->getDescription() ?? ''), 'venue' => $v('venue', $event?->getVenue() ?? ''),
  'city' => $v('city', $event?->getCity() ?? 'Tunis'),
  'address' => $v('address', $event?->getAddress() ?? ''),
  'latitude' => $v('latitude', $event?->getLatitude() !== null ? (string) $event->getLatitude() : ''),
  'longitude' => $v('longitude', $event?->getLongitude() !== null ? (string) $event->getLongitude() : ''), 'status' => $v('status', $event?->getStatus() ?? 'published'),
  'starts_at' => $old !== null ? (string) ($old['starts_at'] ?? '') : evInputDt($event?->getStartsAt()),
  'ends_at' => $old !== null ? (string) ($old['ends_at'] ?? '') : evInputDt($event?->getEndsAt()),
  'featured' => $old !== null ? !empty($old['featured']) : ($event?->isFeatured() ?? false),
];
?>
<div class="dashboard-heading"><div><h1><?= $event ? 'Edit event' : 'New event' ?></h1><p><?= $event ? 'Changing the status to « cancelled » cancels every reservation of the event.' : 'After saving you will add the activities (sessions) of this event.' ?></p></div><a class="review-link" href="index.php?page=events-admin">&laquo; Back to events</a></div>
<section class="panel review-admin-panel form-panel ev-form-panel">
<?php foreach ($errors as $err): ?><p class="auth-error"><?= h($err) ?></p><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="admin-form ev-form" action="index.php?page=event-form<?= $event ? '&amp;id=' . $event->getId() : '' ?>" data-validate novalidate><?= csrfField() ?><input type="hidden" name="id" value="<?= $event ? $event->getId() : 0 ?>">
<label class="span2">Title<input name="title" required minlength="3" maxlength="120" data-label="Title" value="<?= h($val['title']) ?>" placeholder="Carthage Jazz Nights"></label>
<label>Category<select name="category" required data-label="Category"><?php foreach (EventModel::CATEGORIES as $k => $c): ?><option value="<?= $k ?>" <?= $val['category'] === $k ? 'selected' : '' ?>><?= h($c[0]) ?></option><?php endforeach; ?></select></label>
<label>Status<select name="status" data-label="Status"><?php foreach (EventModel::STATUSES as $s): ?><option value="<?= $s ?>" <?= $val['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select><small class="ev-hint">Draft = visible to staff only.</small></label>
<label>Venue<input name="venue" required minlength="2" maxlength="120" data-label="Venue" value="<?= h($val['venue']) ?>" placeholder="Carthage Amphitheatre"></label>
<label>City<input name="city" required minlength="2" maxlength="80" data-label="City" value="<?= h($val['city']) ?>"></label>
<label class="span2">Full address<input name="address" required minlength="5" maxlength="255" data-label="Full address" value="<?= h($val['address']) ?>" placeholder="Street, area, landmark, city"></label>
<label>Latitude <small class="ev-hint">Optional GPS coordinate</small><input type="number" name="latitude" min="-90" max="90" step="0.0000001" value="<?= h($val['latitude']) ?>" placeholder="36.8781"></label>
<label>Longitude <small class="ev-hint">Enter together with latitude</small><input type="number" name="longitude" min="-180" max="180" step="0.0000001" value="<?= h($val['longitude']) ?>" placeholder="10.3247"></label>
<label>Starts<input id="ev-start" type="datetime-local" name="starts_at" required data-label="Start" <?= $event ? '' : 'data-future' ?> value="<?= h($val['starts_at']) ?>"></label>
<label>Ends<input id="ev-end" type="datetime-local" name="ends_at" required data-label="End" data-after="#ev-start" value="<?= h($val['ends_at']) ?>"></label>
<label class="span2">Description <small class="ev-hint">20 to 2000 characters</small><textarea name="description" rows="6" required minlength="20" maxlength="2000" data-label="Description" data-counter><?= h($val['description']) ?></textarea></label>
<div class="span2 ev-cover-field"><label>Cover image <small class="ev-hint">JPG, PNG or WebP, max 2 MB (optional, a category gradient is used otherwise)</small>
  <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-label="Cover image" data-max-mb="2" data-cover-input></label>
  <div class="ev-cover-preview" data-cover-preview <?= $event && $event->getCoverImage() ? 'style="background-image:url(public/uploads/events/' . h(rawurlencode($event->getCoverImage())) . ')"' : '' ?>><?= $event && $event->getCoverImage() ? '' : '<span>No cover</span>' ?></div></div>
<label class="ev-check span2"><input type="checkbox" name="featured" value="1" <?= $val['featured'] ? 'checked' : '' ?>> Feature this event on the home of the events page</label>
<div class="form-actions span2"><button class="review-primary" type="submit"><?= $event ? 'Save changes' : 'Create event' ?></button><a class="review-link" href="index.php?page=events-admin">Cancel</a></div>
</form></section>
