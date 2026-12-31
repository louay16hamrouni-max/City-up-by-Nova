<?php
$prefix = 'index.php?page=modules';
$adminSuffix = $adminArea ? '&amp;area=admin' : '';
$heading = $selected ? $modules[$selected]['title'] : 'Explore City Up Modules';
$shown = $selected ? [$selected=>$modules[$selected]] : $modules;
?>
<div class="cu-module-shell <?= $adminArea?'cu-in-admin':'cu-in-front' ?> <?= $selected?'cu-module-detail':'cu-module-overview' ?>">
 <div class="cu-module-hero">
  <div><span class="cu-eyebrow">CITY UP · SMART CITY PLATFORM</span><h1><?= h($heading) ?></h1><p><?= $selected ? h($modules[$selected]['description']) : 'One city. One platform. Explore the services that connect your urban life.' ?></p></div>
  <div class="cu-hero-icon"><i class="fa-solid <?= h($selected ? $modules[$selected]['icon'] : 'fa-city') ?>"></i></div>
 </div>
 <div class="cu-module-bar"><a href="<?= $prefix.$adminSuffix ?>" class="cu-back"><i class="fa-solid fa-layer-group"></i> All modules</a><div class="cu-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="cuModuleSearch" placeholder="Search modules and features…" aria-label="Search modules and features"></div></div>
 <div class="cu-module-grid">
 <?php foreach($shown as $key=>$module): ?>
 <article class="cu-module-card" data-module-search="<?= h(strtolower($module['title'].' '.implode(' ',$module['features']).' '.implode(' ',$module['entities']))) ?>">
  <div class="cu-module-card-top"><span class="cu-icon"><i class="fa-solid <?= h($module['icon']) ?>"></i></span><span class="cu-category"><?= $adminArea?'BACK OFFICE':'FRONT OFFICE' ?></span></div>
  <h2><?= h($module['title']) ?></h2><p><?= h($module['description']) ?></p>
  <?php if(!$selected): ?><a class="cu-open" href="<?= ($key==='mobility' ? 'index.php?page='.($adminArea && hasRole('admin')?'mobility-admin':'mobility') : ($key==='business' ? 'index.php?page='.($adminArea && hasRole('admin')?'business-admin':'businesses') : $prefix.'&amp;module='.urlencode($key).$adminSuffix)) ?>">Explore module <i class="fa-solid fa-arrow-right"></i></a><?php else: ?>
   <h3>Features &amp; screens</h3><div class="cu-feature-grid">
   <?php foreach($module['features'] as $i=>$feature): ?><div class="cu-feature"><i class="fa-solid fa-check"></i><span><?= h($feature) ?></span></div><?php endforeach; ?>
   </div><h3>Related entities</h3><div class="cu-tags"><?php foreach($module['entities'] as $entity): ?><span><?= h($entity) ?></span><?php endforeach; ?></div>
   <?php if($key==='events'): ?>
    <section class="cu-events-live-panel" aria-label="Events and activities actions">
     <h3><?= $adminArea ? 'Events management · Back Office' : 'Explore events' ?></h3>
     <p><?= $adminArea ? 'Manage the event catalogue, activities, reservations and reporting.' : 'Browse published events and manage your reservations.' ?></p>
     <div class="cu-user-actions cu-events-actions">
      <?php if($adminArea): ?>
       <a class="cu-event-action" href="index.php?page=events-admin"><i class="fa-solid fa-list"></i> Manage events (CRUD)</a>
       <a class="cu-event-action" href="index.php?page=event-form"><i class="fa-solid fa-plus"></i> Create event</a>
       <a class="cu-event-action" href="index.php?page=activities-admin"><i class="fa-solid fa-calendar-check"></i> Manage activities</a>
       <a class="cu-event-action" href="index.php?page=reservations-admin"><i class="fa-solid fa-ticket"></i> View bookings</a>
       <a class="cu-event-action" href="index.php?page=events-stats"><i class="fa-solid fa-chart-line"></i> Events statistics</a>
      <?php else: ?>
       <a class="cu-event-action" href="index.php?page=events"><i class="fa-solid fa-magnifying-glass"></i> Browse events</a>
       <?php if(AuthController::isAuthenticated()): ?><a class="cu-event-action" href="index.php?page=my-reservations"><i class="fa-solid fa-ticket"></i> My bookings</a><?php else: ?><a class="cu-event-action" href="index.php?page=login"><i class="fa-solid fa-right-to-bracket"></i> Sign in to reserve</a><?php endif; ?>
      <?php endif; ?>
     </div>
    </section>
   <?php elseif($key==='reviews'): ?><a class="cu-action" href="index.php?page=<?= $adminArea?'moderation':'reviews' ?>">Open <?= $adminArea?'review moderation':'reviews' ?> <i class="fa-solid fa-arrow-right"></i></a>
   <?php elseif($key==='mobility'): ?><a class="cu-action" href="index.php?page=<?= $adminArea && hasRole('admin')?'mobility-admin':'mobility' ?>">Open mobility</a>
   <?php elseif($key==='business'): ?><a class="cu-action" href="index.php?page=<?= $adminArea && hasRole('admin')?'business-admin':'businesses' ?>">Open businesses</a><?php elseif($key==='finance'): ?><div class="cu-user-actions"><?php if($adminArea): ?><a class="cu-action" href="index.php?page=packs-admin">Premium packs</a> <a class="cu-action" href="index.php?page=subs-admin">Subscriptions</a> <a class="cu-action" href="index.php?page=payments-admin">Payments</a> <a class="cu-action" href="index.php?page=invoices-admin">Invoices</a><?php else: ?><a class="cu-action" href="index.php?page=premium">Premium packs</a> <a class="cu-action" href="index.php?page=wallet">City Wallet</a> <a class="cu-action" href="index.php?page=cards">My cards</a> <a class="cu-action" href="index.php?page=pay">Pay &amp; Book</a> <a class="cu-action" href="index.php?page=payments">Payments</a><?php endif; ?></div>
   <?php elseif($key==='users'): ?><div class="cu-user-actions"><a class="cu-action" href="index.php?page=account">My account</a> <a class="cu-action" href="index.php?page=profile">Edit profile</a> <a class="cu-action" href="index.php?page=preferences">Preferences</a> <a class="cu-action" href="index.php?page=favorites">Favorites</a> <a class="cu-action" href="index.php?page=suggestions">Suggestions</a> <?php if($adminArea): ?><a class="cu-action" href="index.php?page=users-admin">Manage users</a><?php endif; ?></div>
   <?php else: ?><div class="cu-notice"><i class="fa-solid fa-circle-info"></i> Template ready for database and controller integration. This module is not yet connected to live data.</div><?php endif; ?>
  <?php endif; ?>
 </article>
 <?php endforeach; ?>
 </div>
 <a class="hub-shortcut" href="index.php?page=cityhub">Explore the Smart Hub →</a><div id="cuNoResults" class="cu-no-results" hidden>No matching modules found.</div>

</div>
