<section class="ev-hero ev-hero-slim ev-hero-video-wrap">
  <video class="ev-hero-video" autoplay muted loop playsinline preload="metadata" poster="public/assets/images/activities-hero-poster.jpg" aria-hidden="true" tabindex="-1"><source src="public/assets/videos/activities-hero.mp4" type="video/mp4"></video>
  <div class="ev-hero-inner">
    <span class="ev-eyebrow"><i class="fa-solid fa-person-running"></i> CITY ACTIVITIES</span>
    <h1>Choose an <em>activity</em></h1>
    <p>Browse upcoming sessions, check available seats and reserve directly. Every booking is saved to your CityUp account.</p>
    <div class="ev-hero-stats">
      <a class="ev-btn ev-btn-solid" href="index.php?page=events"><i class="fa-solid fa-calendar-days"></i> Browse events</a>
      <?php if (AuthController::isAuthenticated()): ?><a class="ev-btn ev-btn-ghost" href="index.php?page=my-reservations"><i class="fa-solid fa-ticket"></i> My bookings</a><?php else: ?><a class="ev-btn ev-btn-ghost" href="index.php?page=login"><i class="fa-solid fa-right-to-bracket"></i> Sign in to book</a><?php endif; ?>
    </div>
  </div>
</section>

<div class="ev-wrap">
  <section class="ev-section">
    <div class="ev-section-head"><div><h2>Upcoming activities</h2><p>Choose a session and reserve your seats.</p></div><span class="ev-count"><?= count($items) ?> available</span></div>
    <form class="ev-search" method="get" action="index.php" style="max-width:100%;margin:0 0 22px;">
      <input type="hidden" name="page" value="activities">
      <i class="fa-solid fa-magnifying-glass"></i>
      <input type="search" name="q" maxlength="100" value="<?= h($search) ?>" placeholder="Search an activity, event or city…" aria-label="Search activities">
      <button type="submit">Search</button>
      <?php if ($search !== ''): ?><a class="ev-reset" href="index.php?page=activities">Reset</a><?php endif; ?>
    </form>

    <?php if (!$items): ?>
      <div class="ev-empty"><i class="fa-solid fa-person-running"></i><h3>No upcoming activities found</h3><p>Try another search or browse all published events.</p><a class="ev-btn ev-btn-solid" href="index.php?page=events">Browse events</a></div>
    <?php else: ?>
      <div class="ev-activities">
      <?php foreach ($items as $a):
        $capacity = max(0, (int) $a['capacity']);
        $booked = max(0, (int) $a['booked']);
        $left = max(0, $capacity - $booked);
        $fill = $capacity > 0 ? (int) min(100, round($booked * 100 / $capacity)) : 0;
        $level = $fill >= 100 ? 'full' : ($fill >= 80 ? 'warn' : 'ok');
        $mine = $a['my_status'] ?? null;
      ?>
        <article class="ev-activity">
          <div class="ev-activity-time"><b><?= h(date('H:i', strtotime($a['starts_at']))) ?></b><small><?= h(date('D j M', strtotime($a['starts_at']))) ?></small><span><?= h(date('H:i', strtotime($a['ends_at']))) ?></span></div>
          <div class="ev-activity-body">
            <h3><?= h($a['title']) ?></h3>
            <p><a href="index.php?page=event&amp;id=<?= (int) $a['event_id'] ?>"><?= h($a['event_title']) ?></a> · <?= h($a['venue']) ?>, <?= h($a['city']) ?></p>
            <?php if (!empty($a['description'])): ?><p><?= h($a['description']) ?></p><?php endif; ?>
            <div class="ev-seatbar ev-<?= $level ?>" title="<?= $booked ?> of <?= $capacity ?> seats booked"><span style="width:<?= $fill ?>%"></span></div>
            <small class="ev-seatline"><?= $left ?> of <?= $capacity ?> seats left<?= (int) $a['waiting'] ? ' · ' . (int) $a['waiting'] . ' on the waiting list' : '' ?> · max <?= (int) $a['max_per_booking'] ?> per booking</small>
          </div>
          <div class="ev-activity-act">
            <div class="ev-price-big"><?= h(evPrice((float) $a['price'])) ?><small><?= (float) $a['price'] > 0 ? 'per seat' : '' ?></small></div>
            <?php if ($mine): ?>
              <a class="ev-btn ev-btn-solid" href="index.php?page=reservation-ticket&amp;id=<?= (int) $a['my_id'] ?>"><i class="fa-solid fa-ticket"></i> View my ticket</a>
            <?php elseif (!AuthController::isAuthenticated()): ?>
              <a class="ev-btn ev-btn-solid" href="index.php?page=login">Sign in to reserve</a>
            <?php else: ?>
              <form class="ev-reserve" method="post" action="index.php?page=reserve" data-validate novalidate data-unit-price="<?= h(number_format((float) $a['price'], 3, '.', '')) ?>" data-currency="<?= h(config('currency', 'TND')) ?>">
                <?= csrfField() ?><input type="hidden" name="activity_id" value="<?= (int) $a['id'] ?>">
                <div class="ev-stepper" role="group" aria-label="Seats"><button type="button" data-step="-1" aria-label="Fewer seats">−</button><input type="number" name="seats" value="1" min="1" max="<?= (int) $a['max_per_booking'] ?>" required data-label="Seats" inputmode="numeric" aria-label="Number of seats"><button type="button" data-step="1" aria-label="More seats">+</button></div>
                <button class="ev-btn <?= $level === 'full' ? 'ev-btn-wait' : 'ev-btn-solid' ?>" type="submit"><?= $level === 'full' ? '<i class="fa-solid fa-hourglass-half"></i> Join waiting list' : 'Reserve' ?></button>
                <?php if ((float) $a['price'] > 0): ?><small class="ev-total" data-total>Total: <?= h(evPrice((float) $a['price'])) ?></small><?php endif; ?>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
