<section class="ev-hero ev-hero-slim ev-hero-video-wrap">
  <video class="ev-hero-video" autoplay muted loop playsinline preload="metadata" poster="public/assets/images/my-reservations-hero-poster.jpg" aria-hidden="true" tabindex="-1"><source src="public/assets/videos/my-reservations-hero.mp4" type="video/mp4"></video>
  <div class="ev-hero-inner"><span class="ev-eyebrow"><i class="fa-solid fa-ticket"></i> MY RESERVATIONS</span><h1>Your tickets &amp; bookings</h1><p>Manage your seats, download your calendar reminder and cancel in a click.</p></div></section>
<div class="ev-wrap">
  <nav class="ev-tabs" aria-label="Reservation tabs">
    <?php foreach (['upcoming' => ['Upcoming', 'fa-hourglass-half'], 'past' => ['Past', 'fa-clock-rotate-left'], 'cancelled' => ['Cancelled', 'fa-ban']] as $k => $t): ?>
      <a class="<?= $tab === $k ? 'on' : '' ?>" href="index.php?page=my-reservations&amp;tab=<?= $k ?>"><i class="fa-solid <?= $t[1] ?>"></i> <?= $t[0] ?> <small><?= (int) $counts[$k] ?></small></a>
    <?php endforeach; ?>
  </nav>
  <?php if (!$items): ?>
    <div class="ev-empty"><i class="fa-solid fa-ticket"></i><h3>Nothing here yet</h3><p><?= $tab === 'upcoming' ? 'Discover what is happening in the city and book your first activity.' : 'No reservation in this tab.' ?></p><a class="ev-btn ev-btn-solid" href="index.php?page=events">Browse events</a></div>
  <?php endif; ?>
  <div class="ev-res-list">
  <?php foreach ($items as $r): $ts = strtotime($r->getActivityStart()); $cat = EventModel::CATEGORIES[$r->getCategory()] ?? EventModel::CATEGORIES['culture']; ?>
    <article class="ev-res ev-res-<?= h($r->getStatus()) ?>">
      <div class="ev-res-date" style="background:linear-gradient(135deg,<?= h($cat[2]) ?>,<?= h($cat[3]) ?>)"><b><?= date('d', $ts) ?></b><small><?= strtoupper(date('M', $ts)) ?></small></div>
      <div class="ev-res-body">
        <h3><a href="index.php?page=event&amp;id=<?= $r->getEventId() ?>"><?= h($r->getEventTitle()) ?></a> <span class="ev-status ev-st-<?= h($r->getStatus()) ?>"><?= h($r->getStatusLabel()) ?></span></h3>
        <p><b><?= h($r->getActivityTitle()) ?></b> · <?= h(evWhen($r->getActivityStart(), $r->getActivityEnd())) ?></p>
        <p class="ev-muted"><i class="fa-solid fa-location-dot"></i> <?= h($r->getVenue()) ?> · <?= $r->getSeats() ?> seat<?= $r->getSeats() > 1 ? 's' : '' ?> · <?= $r->getTotalPrice() > 0 ? h(evPrice($r->getTotalPrice())) : 'Free' ?> · <code><?= h($r->getCode()) ?></code></p>
        <?php if ($r->getStatus() === 'waitlisted'): ?><p class="ev-note"><i class="fa-solid fa-hourglass-half"></i> You are <b>#<?= $r->getQueuePosition() ?></b> on the waiting list. We confirm you automatically if seats free up.</p><?php endif; ?>
      </div>
      <div class="ev-res-actions">
        <?php if (in_array($r->getStatus(), ['confirmed', 'checked_in'], true)): ?><a class="ev-btn ev-btn-solid" href="index.php?page=reservation-ticket&amp;id=<?= $r->getId() ?>"><i class="fa-solid fa-qrcode"></i> Ticket</a><a class="ev-btn ev-btn-ghost" href="index.php?page=reservation-ics&amp;id=<?= $r->getId() ?>"><i class="fa-regular fa-calendar-plus"></i> Calendar</a><?php endif; ?>
        <?php if ($r->canCancel($cancelHours)): ?>
          <form method="post" action="index.php?page=reservation-cancel" data-confirm="Cancel this reservation?"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r->getId() ?>"><button class="ev-btn ev-btn-danger" type="submit">Cancel</button></form>
        <?php elseif (in_array($r->getStatus(), ['confirmed', 'waitlisted'], true) && $r->isUpcoming()): ?><small class="ev-muted">Cancellation closed (<?= $cancelHours ?>h rule)</small><?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</div>
