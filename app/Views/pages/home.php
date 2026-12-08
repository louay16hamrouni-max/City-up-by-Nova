<div hidden id="db-businesses" data-items="<?= h(json_encode($businessItems, JSON_INVALID_UTF8_SUBSTITUTE)) ?>"></div>
<section class="hero">
<div class="hero-copy"><h1>Explore Your City</h1><p>Discover local businesses, events, activities,<br class="desktop-only"/> entertainment venues and urban services — all in one place.</p>
<form class="hero-search" id="hero-search"><i class="fa-solid fa-magnifying-glass"></i><input aria-label="Search for businesses and events" id="main-search" placeholder="Search for a business, event, activity or service..."/><button type="submit">Search</button></form>
<div class="quick-categories">
<a href="index.php?page=businesses"><i class="fa-solid fa-store" style="color:#0079ff"></i><span>Businesses</span></a>
<a data-filter="Events" href="#discover"><i class="fa-regular fa-calendar" style="color:#d12b45"></i><span>Events</span></a>
<a data-filter="Activities" href="#discover"><i class="fa-solid fa-person-running" style="color:#0b923d"></i><span>Activities</span></a>
<a data-filter="Entertainment" href="#discover"><i class="fa-solid fa-ticket" style="color:#7643c6"></i><span>Entertainment</span></a>
<a data-filter="Urban Services" href="#discover"><i class="fa-solid fa-landmark" style="color:#00839a"></i><span>Urban Services</span></a>
</div>
</div>
<div aria-label="City center of Tunis" class="hero-photo" role="img"><div class="location-pill"><i class="fa-solid fa-location-dot"></i> Tunis, Tunisia <i class="fa-solid fa-chevron-down tiny"></i></div></div>
</section>
<section class="discover" id="discover"><div class="discover-left"><h2>Discover Nearby</h2>
<div class="filter-line"><div class="filter-tabs"><button class="filter active" data-filter="Businesses"><i class="fa-solid fa-store"></i> Businesses</button><button class="filter" data-filter="Events"><i class="fa-regular fa-calendar"></i> Events</button><button class="filter" data-filter="Activities"><i class="fa-solid fa-person-running"></i> Activities</button><button class="filter" data-filter="Entertainment"><i class="fa-solid fa-ticket"></i> Entertainment</button><button class="filter" data-filter="Urban Services"><i class="fa-solid fa-landmark"></i> Urban Services</button></div><a class="view-all" href="index.php?page=businesses">View all <i class="fa-solid fa-arrow-right"></i></a></div>
<div class="business-cards" id="cards"><?php foreach($businessItems as $b): ?><article class="place-card" data-search="<?= h($b['name'].' '.$b['category_name'].' '.$b['address']) ?>"><div style="height:125px;background:#e2f1ff;display:grid;place-items:center;color:#2578cd;font-size:38px"><i class="fa-solid fa-store"></i></div><div class="place-detail"><h3><?= h($b['name']) ?></h3><p><?= h($b['category_name']) ?></p><p><?= h($b['address']) ?></p><a href="index.php?page=business-detail&amp;id=<?= (int)$b['id'] ?>">View details</a></div></article><?php endforeach; ?></div><div class="empty-message" <?= $businessItems ? 'hidden' : '' ?>>No businesses added yet.</div></div>
<aside class="map-box"><img alt="Map of Tunis showing nearby locations" src="public/assets/tunis-map.png"/><div class="map-zoom"><button aria-label="Zoom in">+</button><button aria-label="Zoom out">−</button></div><a class="map-link" href="https://www.openstreetmap.org/#map=13/36.8065/10.1815" rel="noopener" target="_blank"><i class="fa-regular fa-map"></i> View on Map</a><?php if (!$businessItems): ?><div class="map-empty">No locations added yet</div><?php endif; ?></aside>
</section>
<section class="cu-home-modules"><div><span class="cu-eyebrow">A CONNECTED CITY</span><h2>Everything your city offers, in one place</h2><p>Discover memberships, events, mobility, businesses, reviews and personalized city exploration.</p></div><a href="index.php?page=modules">Explore all City Up modules <i class="fa-solid fa-arrow-right"></i></a></section>
<section class="footer-note" id="about">Explore what makes Tunis special with City Up. <?php if (canAccessBackOffice()): ?><a href="index.php?page=dashboard">Back Office <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?></section>
