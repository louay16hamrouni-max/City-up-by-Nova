<?php
$hasFilter = $f['q'] !== '' || $f['category'] !== '' || $f['when'] !== 'upcoming' || $f['free'] || $f['saved'] || $f['sort'] !== 'soon';
?>
<section class="ev-hero ev-hero-video-wrap">
  <video class="ev-hero-video" autoplay muted loop playsinline preload="metadata" poster="public/assets/videos/events-hero-poster.jpg" aria-hidden="true">
    <source src="public/assets/videos/events-hero.mp4" type="video/mp4">
  </video>
  <div class="ev-hero-inner">
    <span class="ev-eyebrow"><i class="fa-solid fa-calendar-days"></i> EVENTS &amp; ACTIVITIES</span>
    <h1>Find your next <em>city moment</em></h1>
    <p>Concerts, food walks, workshops and races across Tunisia. Pick an activity, choose your seats, get your ticket instantly.</p>
    <form class="ev-search" method="get" action="index.php" data-validate novalidate>
      <input type="hidden" name="page" value="events">
      <?php foreach (['category', 'when', 'sort'] as $keep): if ($f[$keep] !== '' && $f[$keep] !== 'upcoming' && $f[$keep] !== 'soon'): ?><input type="hidden" name="<?= $keep ?>" value="<?= h($f[$keep]) ?>"><?php endif; endforeach; ?>
      <i class="fa-solid fa-magnifying-glass"></i>
      <input type="search" name="q" maxlength="100" value="<?= h($f['q']) ?>" placeholder="Search an event, a venue, a city…" aria-label="Search events" data-label="Search">
      <button type="submit">Search</button>
    </form>
    <div class="ev-hero-stats"><span><b><?= (int) $pager['total'] ?></b> event<?= $pager['total'] === 1 ? '' : 's' ?> found</span><span><i class="fa-solid fa-bolt"></i> Instant e-ticket</span><span><i class="fa-solid fa-hourglass-half"></i> Smart waiting list</span><?php if (AuthController::isAuthenticated()): ?><a class="ev-btn ev-btn-ghost" href="index.php?page=my-reservations"><i class="fa-solid fa-ticket"></i> My bookings</a><?php endif; ?></div>
  </div>
</section>

<div class="ev-wrap">
<?php if ($next): ?>
  <aside class="ev-reminder" role="status"><i class="fa-solid fa-bell"></i>
    <div><b>Coming up soon:</b> <?= h($next->getActivityTitle()) ?> · <?= h($next->getEventTitle()) ?><br><small><?= h(evWhen($next->getActivityStart(), $next->getActivityEnd())) ?> · <?= h($next->getVenue()) ?> · starts in <span data-countdown="<?= h(date('c', strtotime($next->getActivityStart()))) ?>">…</span></small></div>
    <a class="ev-btn ev-btn-solid" href="index.php?page=reservation-ticket&amp;id=<?= $next->getId() ?>">Open ticket</a></aside>
<?php endif; ?>

<?php if ($featured): ?>
  <section class="ev-section"><div class="ev-section-head"><h2><i class="fa-solid fa-star"></i> Featured</h2><p>Hand-picked by the CityUp team</p></div>
    <div class="ev-feature-grid n<?= count($featured) ?>"><?php foreach ($featured as $i => $ev): $ts = strtotime($ev->getStartsAt()); ?>
      <a class="ev-feature <?= $i === 0 ? 'ev-feature-main' : '' ?>" href="index.php?page=event&amp;id=<?= $ev->getId() ?>" style="<?= h(evCoverStyle($ev)) ?>">
        <span class="ev-chip"><i class="fa-solid <?= h($ev->getCategoryIcon()) ?>"></i> <?= h($ev->getCategoryLabel()) ?></span>
        <div><h3><?= h($ev->getTitle()) ?></h3><p><?= date('D j M', $ts) ?> · <?= h($ev->getVenue()) ?></p><span class="ev-feature-cta">View activities <i class="fa-solid fa-arrow-right"></i></span></div></a>
    <?php endforeach; ?></div></section>
<?php endif; ?>

<section class="ev-section" id="event-list">
  <div class="ev-cats" role="tablist" aria-label="Categories">
    <a class="<?= $f['category'] === '' ? 'on' : '' ?>" href="<?= h(pageUrl(['category' => '', 'p' => ''])) ?>">All</a>
    <?php foreach (EventModel::CATEGORIES as $key => $c): ?><a class="<?= $f['category'] === $key ? 'on' : '' ?>" href="<?= h(pageUrl(['category' => $key, 'p' => ''])) ?>"><i class="fa-solid <?= h($c[1]) ?>"></i> <?= h($c[0]) ?><?php if (!empty($counts[$key])): ?><small><?= (int) $counts[$key] ?></small><?php endif; ?></a><?php endforeach; ?>
  </div>
  <form class="ev-filters" method="get" action="index.php">
    <input type="hidden" name="page" value="events"><input type="hidden" name="q" value="<?= h($f['q']) ?>"><input type="hidden" name="category" value="<?= h($f['category']) ?>">
    <label>When<select name="when" data-autosubmit><?php foreach (['upcoming' => 'All upcoming', 'week' => 'Next 7 days', 'month' => 'Next 30 days', 'past' => 'Past events'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['when'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <label>Sort by<select name="sort" data-autosubmit><?php foreach (['soon' => 'Soonest', 'popular' => 'Most booked', 'cheap' => 'Cheapest', 'new' => 'Newest'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['sort'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <label class="ev-check"><input type="checkbox" name="free" value="1" data-autosubmit <?= $f['free'] ? 'checked' : '' ?>> Free only</label>
    <?php if (AuthController::isAuthenticated()): ?><label class="ev-check"><input type="checkbox" name="saved" value="1" data-autosubmit <?= $f['saved'] ? 'checked' : '' ?>> My favourites</label><?php endif; ?>
    <noscript><button class="ev-btn ev-btn-solid" type="submit">Apply</button></noscript>
    <?php if ($hasFilter): ?><a class="ev-reset" href="index.php?page=events"><i class="fa-solid fa-rotate-left"></i> Reset</a><?php endif; ?>
  </form>

  <?php if (!$events): ?>
    <div class="ev-empty"><i class="fa-regular fa-calendar-xmark"></i><h3>No event matches your search</h3><p>Try another keyword, a wider date range or remove some filters.</p><a class="ev-btn ev-btn-solid" href="index.php?page=events">Show all events</a></div>
  <?php else: ?>
    <div class="ev-grid"><?php foreach ($events as $ev) { require __DIR__ . '/../partials/ev_card.php'; } ?></div>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
  <?php endif; ?>
</section>
</div>
