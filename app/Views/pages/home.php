<link rel="stylesheet" href="public/business-photo.css?v=2">
<div hidden id="db-businesses" data-items="<?= h(json_encode($businessItems, JSON_INVALID_UTF8_SUBSTITUTE)) ?>"></div>
<div hidden id="db-events-template"><?php foreach (($discoverEvents ?? []) as $ev) { require __DIR__ . '/../partials/ev_card.php'; } ?></div>
<section class="hero">
<div class="hero-copy"><h1>Explore Your City</h1><p>Discover local businesses, events, activities,<br class="desktop-only"/> community reviews and transport services — all in one place.</p>
<form class="hero-search" id="hero-search"><i class="fa-solid fa-magnifying-glass"></i><input aria-label="Search for businesses and events" id="main-search" placeholder="Search for a business, event, activity or service..."/><button type="submit">Search</button></form>
<div class="quick-categories">
<a href="index.php?page=businesses"><i class="fa-solid fa-store" style="color:#0079ff"></i><span>Businesses</span></a>
<a href="index.php?page=events"><i class="fa-regular fa-calendar" style="color:#d12b45"></i><span>Events</span></a>
<a href="index.php?page=activities"><i class="fa-solid fa-person-running" style="color:#0b923d"></i><span>Activities</span></a>
<a href="index.php?page=reviews"><i class="fa-solid fa-star" style="color:#f2b632"></i><span>Reviews</span></a>
<a href="index.php?page=mobility"><i class="fa-solid fa-bus" style="color:#00839a"></i><span>Transport</span></a>
</div>
</div>
<div aria-label="City center of Tunis" class="hero-photo" role="img"><div class="location-pill"><i class="fa-solid fa-location-dot"></i> Tunis, Tunisia <i class="fa-solid fa-chevron-down tiny"></i></div></div>
</section>
<section class="discover" id="discover"><div class="discover-left"><h2>Discover Nearby</h2>
<div class="filter-line"><div class="filter-tabs" role="tablist" aria-label="Discover category"><button type="button" class="filter active" data-filter="Businesses" aria-selected="true"><i class="fa-solid fa-store"></i> Businesses</button><button type="button" class="filter" data-filter="Events" aria-selected="false"><i class="fa-regular fa-calendar"></i> Events</button><button type="button" class="filter" data-filter="Activities" aria-selected="false"><i class="fa-solid fa-person-running"></i> Activities</button><button type="button" class="filter" data-filter="Reviews" aria-selected="false"><i class="fa-solid fa-star"></i> Reviews</button><button type="button" class="filter" data-filter="Transport" aria-selected="false"><i class="fa-solid fa-bus"></i> Transport</button></div><a class="view-all" id="discover-view-all" href="index.php?page=businesses">View all businesses <i class="fa-solid fa-arrow-right"></i></a></div>
<div class="business-cards discover-content" id="cards" aria-live="polite"><?php foreach($businessItems as $b): ?><article class="place-card" data-search="<?= h($b['name'].' '.$b['category_name'].' '.$b['address']) ?>"><?=BusinessPhoto::markup($b)?><div class="place-detail"><h3><?= h($b['name']) ?></h3><p><?= h($b['category_name']) ?></p><p><?= h($b['address']) ?></p><a href="index.php?page=business-detail&amp;id=<?= (int)$b['id'] ?>">View details</a></div></article><?php endforeach; ?></div><div class="empty-message" <?= $businessItems ? 'hidden' : '' ?>>No businesses added yet.</div></div>
<aside class="map-box"><img alt="Map of Tunis showing nearby locations" src="public/assets/tunis-map.png"/><div class="map-zoom"><button aria-label="Zoom in">+</button><button aria-label="Zoom out">−</button></div><a class="map-link" href="https://www.openstreetmap.org/#map=13/36.8065/10.1815" rel="noopener" target="_blank"><i class="fa-regular fa-map"></i> View on Map</a><?php if (!$businessItems): ?><div class="map-empty">No locations added yet</div><?php endif; ?></aside>
</section>
<?php $hs = $homeStats ?? []; $upcoming = array_slice(array_values(array_filter(($discoverEvents ?? []), static fn($e) => !$e->isPast())), 0, 3); ?>
<?php if ($hs): ?>
<section class="cu-stats" aria-label="CityUp in numbers" data-reveal>
<div><b data-count="<?= (int) $hs['businesses'] ?>">0</b><span>Local businesses</span></div>
<div><b data-count="<?= (int) $hs['events'] ?>">0</b><span>Upcoming events</span></div>
<div><b data-count="<?= (int) $hs['routes'] ?>">0</b><span>Transport routes</span></div>
<div><b data-count="<?= (int) $hs['reviews'] ?>">0</b><span>Community reviews</span></div>
</section>
<?php endif; ?>
<?php if ($upcoming): ?>
<section class="cu-section" data-reveal><div class="cu-section-head"><div><span class="cu-eyebrow">HAPPENING SOON</span><h2>Events you should not miss</h2></div><a class="cu-link" href="index.php?page=events">All events <i class="fa-solid fa-arrow-right"></i></a></div>
<div class="ev-grid cu-home-events"><?php foreach ($upcoming as $ev) { require __DIR__ . '/../partials/ev_card.php'; } ?></div></section>
<?php endif; ?>
<section class="cu-section" data-reveal><div class="cu-section-head"><div><span class="cu-eyebrow">ONE PLATFORM</span><h2>Everything your city offers, in one place</h2></div><a class="cu-link" href="index.php?page=modules">All modules <i class="fa-solid fa-arrow-right"></i></a></div>
<div class="cu-modules">
<a class="cu-mod" href="index.php?page=businesses" style="--c:#0868f7"><i class="fa-solid fa-store"></i><h3>Local businesses</h3><p>Restaurants, cafes and shops with menus, photos and bookings.</p></a>
<a class="cu-mod" href="index.php?page=events" style="--c:#d12b45"><i class="fa-regular fa-calendar-check"></i><h3>Events &amp; activities</h3><p>Pick your seats, join a waiting list and keep your e-ticket.</p></a>
<a class="cu-mod" href="index.php?page=mobility" style="--c:#00839a"><i class="fa-solid fa-bus"></i><h3>Urban mobility</h3><p>Routes, parking and tickets for getting around the city.</p></a>
<a class="cu-mod" href="index.php?page=reviews" style="--c:#e09a00"><i class="fa-solid fa-star"></i><h3>Reviews</h3><p>Honest ratings, photos and replies from the community.</p></a>
<a class="cu-mod" href="index.php?page=cityhub" style="--c:#6d3fd1"><i class="fa-solid fa-wand-magic-sparkles"></i><h3>Smart Hub</h3><p>One search, a day planner, favourites and city rewards.</p></a>
<a class="cu-mod" href="index.php?page=premium" style="--c:#0b923d"><i class="fa-solid fa-crown"></i><h3>Premium</h3><p>Memberships, wallet and invoices for the full experience.</p></a>
</div></section>
<?php if (!empty($topReviews)): ?>
<section class="cu-section" data-reveal><div class="cu-section-head"><div><span class="cu-eyebrow">COMMUNITY FAVOURITES</span><h2>Top rated by visitors</h2></div><a class="cu-link" href="index.php?page=reviews">Read all reviews <i class="fa-solid fa-arrow-right"></i></a></div>
<div class="cu-top"><?php foreach ($topReviews as $i => $t): ?><article class="cu-top-card"><span class="cu-rank"><?= $i + 1 ?></span><h3><?= h($t['name']) ?></h3><p class="cu-top-meta"><span class="stars" style="--v:<?= h((string) $t['avg_rating']) ?>" aria-hidden="true">★★★★★</span> <b><?= h((string) $t['avg_rating']) ?></b> · <?= (int) $t['n'] ?> review<?= (int) $t['n'] === 1 ? '' : 's' ?> · <?= h(ucfirst((string) $t['type'])) ?></p><?php if (!empty($t['quote'])): ?><blockquote>“<?= h(mb_strimwidth((string) $t['quote'], 0, 120, '…')) ?>”</blockquote><?php endif; ?></article><?php endforeach; ?></div></section>
<?php endif; ?>
<?php if (!empty($homeRoutes)): ?>
<section class="cu-section cu-mobility" data-reveal><div class="cu-mobility-copy"><span class="cu-eyebrow">MOVE SMARTER</span><h2>Get around Tunis without the guesswork</h2><p>Compare routes, check parking availability and book your ticket in a few taps.</p><a class="btn btn-primary" href="index.php?page=mobility">Plan a trip</a></div>
<ul class="cu-routes"><?php foreach ($homeRoutes as $r): ?><li><span><i class="fa-solid fa-route"></i> <?= h($r['origin']) ?> <i class="fa-solid fa-arrow-right-long"></i> <?= h($r['destination']) ?></span><small><?= (int) $r['duration_min'] ?> min · <?= h(number_format((float) $r['fare'], 3)) ?> TND</small></li><?php endforeach; ?></ul></section>
<?php endif; ?>
<?php if (!AuthController::isAuthenticated()): ?>
<section class="cu-cta" data-reveal><div><h2>Make the city yours</h2><p>Create a free account to save favourites, book events and share your reviews.</p></div><div class="cu-cta-actions"><a class="btn btn-primary" href="index.php?page=register">Create an account</a><a class="btn btn-outline" href="index.php?page=login">Sign in</a></div></section>
<?php endif; ?>
<section class="footer-note" id="about">Explore what makes Tunis special with City Up. <?php if (canAccessBackOffice()): ?><a href="index.php?page=dashboard">Back Office <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?></section>
