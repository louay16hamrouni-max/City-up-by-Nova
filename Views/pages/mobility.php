<?php $mobTab='transport'; ?>
<section class="mob-shell">
 <div class="mob-hero"><div><span class="cu-eyebrow">SMART MOBILITY &amp; TRANSPORT</span><h1>Find the best way to move around</h1><p>Compare buses, metro, trains, louages and taxis: schedules, fares, ratings and live service alerts in one place.</p></div><div class="cu-hero-icon"><i class="fa-solid fa-bus"></i></div></div>
 <?php require __DIR__.'/../partials/mobility_tabs.php'; ?>
 <?php require __DIR__.'/../partials/mobility_alert_banner.php'; ?>
 <?php if($error): ?><p class="auth-error"><?= h($error) ?></p><?php endif; ?>
 <form class="mob-filter" method="get" action="index.php">
  <input type="hidden" name="page" value="mobility">
  <label>From<input name="from" maxlength="80" value="<?= h($from) ?>" placeholder="e.g. Tunis"></label>
  <label>To<input name="to" maxlength="80" value="<?= h($to) ?>" placeholder="e.g. Sousse"></label>
  <label>Mode<select name="type"><option value="">All modes</option><?php foreach(Mobility::TYPES as $k=>$label): ?><option value="<?= h($k) ?>" <?= $type===$k?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
  <label>Compare by<select name="sort"><option value="fare" <?= $sort==='fare'?'selected':'' ?>>Lowest fare</option><option value="duration" <?= $sort==='duration'?'selected':'' ?>>Fastest</option><option value="distance" <?= $sort==='distance'?'selected':'' ?>>Shortest distance</option><option value="rating" <?= $sort==='rating'?'selected':'' ?>>Best rated</option></select></label>
  <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
 </form>
 <?php if(!$routes): ?><div class="mob-empty">No transport found for this search. Try fewer filters.</div><?php endif; ?>
 <div class="mob-results"><?php foreach($routes as $r) require __DIR__.'/../partials/mobility_route_card.php'; ?></div>
</section>
