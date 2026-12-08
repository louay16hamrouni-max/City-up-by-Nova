<?php /* expects: $r, $cheapest, $fastest, $favIds, $alertsByTransport, $logged, $minDate, $maxDate, $favBack, optional $hideDetails */
$isFav=in_array((int)$r['id'],$favIds,true);$tAlerts=$alertsByTransport[(int)$r['transport_id']]??[]; ?>
<article class="mob-card">
 <div class="mob-card-head">
  <span class="cu-icon"><i class="fa-solid <?= h(Mobility::ICONS[$r['type']]??'fa-bus') ?>"></i></span>
  <div><h2><?= h($r['origin']) ?> <i class="fa-solid fa-arrow-right-long"></i> <?= h($r['destination']) ?></h2><small><?= h(Mobility::TYPES[$r['type']]??$r['type']) ?> · <?= h($r['transport_name']) ?> · <?= h($r['operator']) ?></small></div>
  <div class="mob-badges">
   <?php if($cheapest!==null&&(float)$r['fare']===$cheapest): ?><span class="mob-badge green">Cheapest</span><?php endif; ?>
   <?php if($fastest!==null&&(int)$r['duration_min']===$fastest): ?><span class="mob-badge blue">Fastest</span><?php endif; ?>
   <?php if($logged): ?>
    <form method="post" action="index.php?page=mobility-favorite"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="route_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="<?= h($favBack) ?>">
     <button class="mob-fav <?= $isFav?'on':'' ?>" type="submit" aria-label="<?= $isFav?'Remove from favorites':'Add to favorites' ?>" title="<?= $isFav?'Remove from favorites':'Add to favorites' ?>"><i class="<?= $isFav?'fa-solid':'fa-regular' ?> fa-heart"></i></button></form>
   <?php endif; ?>
  </div>
 </div>
 <?php foreach($tAlerts as $a): ?><div class="mob-alert sev-<?= h($a['severity']) ?>"><i class="fa-solid fa-triangle-exclamation"></i><div><b><?= h($a['title']) ?></b> — <?= h($a['message']) ?></div></div><?php endforeach; ?>
 <p class="mob-rating"><?php if((int)$r['review_count']>0): ?><span class="review-stars"><?= h(Mobility::stars((float)$r['avg_rating'])) ?></span> <b><?= number_format((float)$r['avg_rating'],1) ?></b> (<?= (int)$r['review_count'] ?> review<?= (int)$r['review_count']>1?'s':'' ?>)<?php else: ?><span class="mob-muted">No reviews yet</span><?php endif; ?>
  <?php if(empty($hideDetails)): ?> · <a class="cu-action mob-inline" href="index.php?page=mobility-route&amp;id=<?= (int)$r['id'] ?>">Details &amp; reviews</a><?php endif; ?></p>
 <div class="mob-facts"><div><b><?= number_format((float)$r['fare'],3) ?> TND</b><span>Fare / seat</span></div><div><b><?= (int)$r['duration_min'] ?> min</b><span>Travel time</span></div><div><b><?= number_format((float)$r['distance_km'],1) ?> km</b><span>Distance</span></div></div>
 <h3>Schedules &amp; booking</h3>
 <?php require __DIR__.'/mobility_departures.php'; ?>
</article>
