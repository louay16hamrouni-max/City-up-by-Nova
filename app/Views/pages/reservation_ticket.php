<?php
$cat = EventModel::CATEGORIES[$r->getCategory()] ?? EventModel::CATEGORIES['culture'];
$valid = in_array($r->getStatus(), ['confirmed', 'checked_in'], true);
// deterministic pseudo-QR drawn as inline SVG from the ticket code (visual only; the code is what staff check)
$seed = hash('sha256', $r->getCode(), true);
$cells = [];
for ($y = 0; $y < 21; $y++) { for ($x = 0; $x < 21; $x++) {
    $finder = ($x < 7 && $y < 7) || ($x > 13 && $y < 7) || ($x < 7 && $y > 13);
    if ($finder) { $lx = $x % 14 > 6 ? $x - 14 : $x; $ly = $y > 13 ? $y - 14 : $y; $on = ($lx === 0 || $lx === 6 || $ly === 0 || $ly === 6 || ($lx >= 2 && $lx <= 4 && $ly >= 2 && $ly <= 4)); }
    else { $byte = ord($seed[($y * 21 + $x) % 32]); $on = (($byte >> (($x + $y) % 8)) & 1) === 1; }
    if ($on) { $cells[] = '<rect x="' . $x . '" y="' . $y . '" width="1" height="1"/>'; }
} }
?>
<div class="ev-wrap ev-ticket-wrap">
  <a class="ev-back dark" href="index.php?page=my-reservations"><i class="fa-solid fa-arrow-left"></i> My reservations</a>
  <article class="ev-ticket <?= $valid ? '' : 'is-void' ?>">
    <div class="ev-ticket-main" style="background:linear-gradient(135deg,<?= h($cat[2]) ?>,<?= h($cat[3]) ?>)">
      <span class="ev-eyebrow light"><i class="fa-solid <?= h($cat[1]) ?>"></i> <?= h($cat[0]) ?> · CITYUP E-TICKET</span>
      <h1><?= h($r->getEventTitle()) ?></h1>
      <h2><?= h($r->getActivityTitle()) ?></h2>
      <dl>
        <div><dt>Date</dt><dd><?= date('D j M Y', strtotime($r->getActivityStart())) ?></dd></div>
        <div><dt>Time</dt><dd><?= date('H:i', strtotime($r->getActivityStart())) ?> – <?= date('H:i', strtotime($r->getActivityEnd())) ?></dd></div>
        <div><dt>Venue</dt><dd><?= h($r->getVenue()) ?></dd></div>
        <div><dt>Seats</dt><dd><?= $r->getSeats() ?></dd></div>
        <div><dt>Holder</dt><dd><?= h($r->getUsername()) ?></dd></div>
        <div><dt>To pay at venue</dt><dd><?= $r->getTotalPrice() > 0 ? h(evPrice($r->getTotalPrice())) : 'Free' ?></dd></div>
      </dl>
      <span class="ev-status ev-st-<?= h($r->getStatus()) ?> big"><?= h($r->getStatusLabel()) ?><?= $r->getStatus() === 'waitlisted' ? ' · #' . $r->getQueuePosition() : '' ?></span>
    </div>
    <div class="ev-ticket-stub">
      <svg viewBox="-1 -1 23 23" class="ev-qr" role="img" aria-label="Ticket pattern" shape-rendering="crispEdges"><rect x="-1" y="-1" width="23" height="23" fill="#fff"/><g fill="#07163d"><?= implode('', $cells) ?></g></svg>
      <code class="ev-code" id="ticket-code"><?= h($r->getCode()) ?></code>
      <small>Show this code at the entrance</small>
      <button class="ev-btn ev-btn-ghost" type="button" data-copy="#ticket-code"><i class="fa-regular fa-copy"></i> Copy code</button>
    </div>
  </article>
  <div class="ev-ticket-actions">
    <?php if ($valid): ?><a class="ev-btn ev-btn-solid" href="index.php?page=reservation-ics&amp;id=<?= $r->getId() ?>"><i class="fa-regular fa-calendar-plus"></i> Add to calendar</a><?php endif; ?>
    <button class="ev-btn ev-btn-ghost" type="button" data-print><i class="fa-solid fa-print"></i> Print</button>
    <?php if ($r->getUserId() === (int) $_SESSION['user_id'] && $r->canCancel($cancelHours)): ?>
      <form method="post" action="index.php?page=reservation-cancel" data-confirm="Cancel this reservation?"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r->getId() ?>"><button class="ev-btn ev-btn-danger" type="submit">Cancel reservation</button></form>
    <?php endif; ?>
  </div>
  <?php if ($r->getNote() !== ''): ?><p class="ev-note"><i class="fa-regular fa-comment"></i> Your note: <?= h($r->getNote()) ?></p><?php endif; ?>
</div>
