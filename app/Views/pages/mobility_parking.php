<?php $mobTab='parking'; ?>
<section class="mob-shell">
 <div class="mob-hero"><div><span class="cu-eyebrow">SMART MOBILITY &amp; TRANSPORT</span><h1>Check parking availability</h1><p>Find a car park with free spaces and compare hourly rates before you drive.</p></div><div class="cu-hero-icon"><i class="fa-solid fa-square-parking"></i></div></div>
 <?php require __DIR__.'/../partials/mobility_tabs.php'; ?>
 <form class="mob-filter" method="get" action="index.php">
  <input type="hidden" name="page" value="mobility-parking">
  <label>Search<input name="q" maxlength="80" value="<?= h($search) ?>" placeholder="Name or area"></label>
  <label class="mob-check"><input type="checkbox" name="available" value="1" <?= $onlyAvailable?'checked':'' ?>> Only with free spaces</label>
  <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
 </form>
 <?php if(!$parkings): ?><div class="mob-empty">No parking found.</div><?php endif; ?>
 <div class="mob-grid">
 <?php foreach($parkings as $p):
  $total=max(1,(int)$p['total_spaces']);$free=(int)$p['available_spaces'];$closed=$p['status']==='closed';
  $pct=(int)round(100*($total-$free)/$total);
  $state=$closed?'closed':($free===0?'full':($free/$total<.15?'low':'ok'));
  $label=['closed'=>'Closed','full'=>'Full','low'=>'Almost full','ok'=>'Available'][$state]; ?>
  <article class="mob-card">
   <div class="mob-card-head"><span class="cu-icon"><i class="fa-solid fa-square-parking"></i></span><div><h2><?= h($p['name']) ?></h2><small><?= h($p['address']) ?></small></div><span class="mob-badge st-<?= $state ?>"><?= $label ?></span></div>
   <div class="mob-bar" role="img" aria-label="<?= $pct ?>% occupied"><span style="width:<?= $pct ?>%"></span></div>
   <div class="mob-facts"><div><b><?= $closed?0:$free ?></b><span>Free spaces</span></div><div><b><?= (int)$p['total_spaces'] ?></b><span>Total</span></div><div><b><?= number_format((float)$p['hourly_rate'],3) ?> TND</b><span>Per hour</span></div></div>
  </article>
 <?php endforeach; ?>
 </div>
</section>
