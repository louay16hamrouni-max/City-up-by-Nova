<?php
$ts = strtotime($event->getStartsAt());
$isAuth = AuthController::isAuthenticated();
$cancelled = $event->getStatus() === 'cancelled';
?>
<section class="ev-detail-hero" style="<?= h(evCoverStyle($event)) ?>">
  <div class="ev-detail-hero-inner">
    <a class="ev-back" href="index.php?page=events"><i class="fa-solid fa-arrow-left"></i> All events</a>
    <span class="ev-chip"><i class="fa-solid <?= h($event->getCategoryIcon()) ?>"></i> <?= h($event->getCategoryLabel()) ?></span>
    <?php if ($cancelled): ?><span class="ev-badge ev-badge-full">Cancelled</span><?php elseif ($event->getStatus() === 'draft'): ?><span class="ev-badge ev-badge-warn">Draft (staff only)</span><?php elseif ($event->isLive()): ?><span class="ev-badge ev-badge-live"><i class="fa-solid fa-circle"></i> Live now</span><?php elseif ($event->isPast()): ?><span class="ev-badge">Ended</span><?php endif; ?>
    <h1><?= h($event->getTitle()) ?></h1>
    <div class="ev-facts">
      <span><i class="fa-regular fa-calendar"></i> <?= h(evWhen($event->getStartsAt(), $event->getEndsAt())) ?></span>
      <span><i class="fa-solid fa-location-dot"></i> <?= h($event->getAddress()) ?></span>
      <?php if (!$event->isPast() && !$cancelled && $ts > time()): ?><span><i class="fa-solid fa-hourglass-start"></i> Starts in <b data-countdown="<?= h(date('c', $ts)) ?>">…</b></span><?php endif; ?>
    </div>
  </div>
</section>

<div class="ev-wrap ev-detail-layout">
  <div class="ev-main">
    <?php if ($cancelled): ?><div class="ev-alert ev-alert-error"><i class="fa-solid fa-ban"></i> This event has been cancelled. All reservations were cancelled automatically.</div><?php endif; ?>
    <section class="ev-card-panel"><h2>About this event</h2><p class="ev-about"><?= nl2br(h($event->getDescription())) ?></p>
      <div class="ev-info-row"><div><small>Capacity</small><b><?= $event->getCapacity() ?> seats</b></div><div><small>Booked</small><b><?= $event->getBooked() ?></b></div><div><small>Starting price</small><b><?= $event->getMinPrice() === null ? '—' : h(evPrice($event->getMinPrice())) ?></b></div></div>
    </section>

    <section class="ev-card-panel" id="activities"><div class="ev-panel-head"><h2>Activities <span class="ev-count"><?= count($activities) ?></span></h2>
      <?php if ($isAuth): ?><form method="post" action="index.php?page=event-save"><?= csrfField() ?><input type="hidden" name="id" value="<?= $event->getId() ?>"><input type="hidden" name="return_id" value="<?= $event->getId() ?>"><button class="ev-btn ev-btn-ghost" type="submit"><i class="fa-<?= $event->isSaved() ? 'solid' : 'regular' ?> fa-heart"></i> <?= $event->isSaved() ? 'Saved' : 'Save' ?></button></form><?php endif; ?></div>
      <?php if (!$activities): ?><div class="ev-empty small"><i class="fa-regular fa-calendar-plus"></i><p>No activity has been scheduled yet. Come back soon!</p></div><?php endif; ?>
      <div class="ev-activities">
      <?php foreach ($activities as $a):
        $left = $a->getSeatsLeft();
        $level = $a->getFillRate() >= 100 ? 'full' : ($a->getFillRate() >= 80 ? 'warn' : 'ok');
        $mine = $a->getMyStatus();
      ?>
      <article class="ev-activity <?= $a->getStatus() !== 'open' || $a->isPast() ? 'is-off' : '' ?>">
        <div class="ev-activity-time"><b><?= date('H:i', strtotime($a->getStartsAt())) ?></b><small><?= date('D j M', strtotime($a->getStartsAt())) ?></small><span><?= date('H:i', strtotime($a->getEndsAt())) ?></span></div>
        <div class="ev-activity-body">
          <h3><?= h($a->getTitle()) ?>
            <?php if ($a->getStatus() === 'cancelled'): ?><span class="ev-badge ev-badge-full">Cancelled</span><?php elseif ($a->getStatus() === 'closed'): ?><span class="ev-badge">Closed</span><?php elseif ($a->isPast()): ?><span class="ev-badge">Started</span><?php elseif ($level === 'full'): ?><span class="ev-badge ev-badge-full">Full</span><?php elseif ($level === 'warn'): ?><span class="ev-badge ev-badge-warn">Almost full</span><?php endif; ?></h3>
          <?php if ($a->getDescription() !== ''): ?><p><?= h($a->getDescription()) ?></p><?php endif; ?>
          <div class="ev-seatbar ev-<?= $level ?>" title="<?= $a->getBooked() ?> of <?= $a->getCapacity() ?> seats booked"><span style="width:<?= $a->getFillRate() ?>%"></span></div>
          <small class="ev-seatline"><?= $left ?> of <?= $a->getCapacity() ?> seats left<?= $a->getWaiting() ? ' · ' . $a->getWaiting() . ' on the waiting list' : '' ?> · max <?= $a->getMaxPerBooking() ?> per booking</small>
        </div>
        <div class="ev-activity-act">
          <div class="ev-price-big"><?= h(evPrice($a->getPrice())) ?><small><?= $a->isFree() ? '' : 'per seat' ?></small></div>
          <?php if ($mine): ?>
            <a class="ev-btn ev-btn-solid" href="index.php?page=reservation-ticket&amp;id=<?= $a->getMyReservationId() ?>"><i class="fa-solid fa-ticket"></i> <?= $mine === 'waitlisted' ? 'On waiting list' : 'View my ticket' ?></a>
          <?php elseif (!$a->isBookable() || $cancelled): ?>
            <button class="ev-btn ev-btn-off" type="button" disabled>Not available</button>
          <?php elseif (!$isAuth): ?>
            <a class="ev-btn ev-btn-solid" href="index.php?page=login">Sign in to reserve</a>
          <?php else: ?>
            <form class="ev-reserve" method="post" action="index.php?page=reserve" data-validate novalidate data-unit-price="<?= h(number_format($a->getPrice(), 3, '.', '')) ?>" data-currency="<?= h(config('currency', 'TND')) ?>">
              <?= csrfField() ?><input type="hidden" name="activity_id" value="<?= $a->getId() ?>">
              <div class="ev-stepper" role="group" aria-label="Seats"><button type="button" data-step="-1" aria-label="Fewer seats">−</button>
                <input type="number" name="seats" value="1" min="1" max="<?= $a->getMaxPerBooking() ?>" required data-label="Seats" inputmode="numeric" aria-label="Number of seats"><button type="button" data-step="1" aria-label="More seats">+</button></div>
              <button class="ev-btn <?= $level === 'full' ? 'ev-btn-wait' : 'ev-btn-solid' ?>" type="submit"><?= $level === 'full' ? '<i class="fa-solid fa-hourglass-half"></i> Join waiting list' : 'Reserve' ?></button>
              <?php if (!$a->isFree()): ?><small class="ev-total" data-total>Total: <?= h(evPrice($a->getPrice())) ?></small><?php endif; ?>
            </form>
          <?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
      </div>
      <p class="ev-fineprint"><i class="fa-solid fa-circle-info"></i> Payment at the venue. Free cancellation up to <?= $cancelHours ?> hours before the activity. You cannot book two overlapping activities. When an activity is full you join a waiting list and are confirmed automatically if a seat frees up.</p>
    </section>
  </div>

  <aside class="ev-side">
    <section class="ev-card-panel ev-sticky"><h3><i class="fa-solid fa-location-dot"></i> Where &amp; when</h3>
      <dl class="ev-dl"><dt>Venue</dt><dd><?= h($event->getVenue()) ?></dd><dt>City</dt><dd><?= h($event->getCity()) ?></dd><dt>Address</dt><dd><?= h($event->getAddress()) ?></dd><dt>Starts</dt><dd><?= date('D j M Y, H:i', $ts) ?></dd><dt>Ends</dt><dd><?= date('D j M Y, H:i', strtotime($event->getEndsAt())) ?></dd></dl>
      <?php if ($event->getLatitude() !== null && $event->getLongitude() !== null): ?>
        <div class="ev-location-map"><iframe title="Map showing <?= h($event->getTitle()) ?> location" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://maps.google.com/maps?q=<?= rawurlencode((string) $event->getLatitude() . ',' . (string) $event->getLongitude()) ?>&amp;z=15&amp;output=embed"></iframe></div>
        <a class="ev-btn ev-btn-solid ev-block" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= rawurlencode((string) $event->getLatitude() . ',' . (string) $event->getLongitude()) ?>"><i class="fa-solid fa-diamond-turn-right"></i> Get directions</a>
      <?php else: ?>
        <a class="ev-btn ev-btn-solid ev-block" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode($event->getAddress()) ?>"><i class="fa-solid fa-map-location-dot"></i> Find this address on map</a>
      <?php endif; ?>
      <?php if ($isAuth): ?><a class="ev-btn ev-btn-ghost ev-block" href="index.php?page=my-reservations"><i class="fa-solid fa-ticket"></i> My reservations</a><?php endif; ?>
      <a class="ev-btn ev-btn-ghost ev-block" href="index.php?page=reviews"><i class="fa-regular fa-star"></i> Read community reviews</a>
    </section>
  </aside>
</div>

<?php if ($related): ?>
<div class="ev-wrap"><section class="ev-section"><div class="ev-section-head"><h2>You may also like</h2></div><div class="ev-grid"><?php foreach ($related as $ev) { require __DIR__ . '/../partials/ev_card.php'; } ?></div></section></div>
<?php endif; ?>
