<?php $mobTab='favorites'; ?>
<section class="mob-shell">
 <div class="mob-hero"><div><span class="cu-eyebrow">SMART MOBILITY &amp; TRANSPORT</span><h1>My favorite routes</h1><p>Keep your daily trips one click away: schedules, fares and booking.</p></div><div class="cu-hero-icon"><i class="fa-solid fa-heart"></i></div></div>
 <?php require __DIR__.'/../partials/mobility_tabs.php'; ?>
 <?php require __DIR__.'/../partials/mobility_alert_banner.php'; ?>
 <?php if(!$routes): ?><div class="mob-empty">No favorites yet. Tap the <i class="fa-regular fa-heart"></i> on a route in <a href="index.php?page=mobility">Find transport</a> to save it here.</div><?php endif; ?>
 <div class="mob-results"><?php foreach($routes as $r) require __DIR__.'/../partials/mobility_route_card.php'; ?></div>
</section>
