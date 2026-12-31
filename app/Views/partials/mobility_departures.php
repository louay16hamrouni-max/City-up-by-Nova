<?php /* expects: $r, $logged, $minDate, $maxDate */ ?>
<?php if(!$r['departures']): ?><p class="mob-muted">No departure scheduled yet.</p><?php endif; ?>
<?php foreach($r['departures'] as $d): $arr=(new DateTimeImmutable('1970-01-01 '.$d['departure_time']))->modify('+'.(int)$r['duration_min'].' minutes'); ?>
 <div class="mob-dep">
  <div class="mob-time"><b><?= h(substr($d['departure_time'],0,5)) ?></b> → <?= h($arr->format('H:i')) ?><small><?= h(Mobility::DAYS[$d['days']]??$d['days']) ?> · <?= (int)$d['capacity'] ?> seats</small></div>
  <?php if($logged): ?>
   <form method="post" action="index.php?page=mobility-book" class="mob-book">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="departure_id" value="<?= (int)$d['id'] ?>">
    <input type="date" name="travel_date" min="<?= h($minDate) ?>" max="<?= h($maxDate) ?>" value="<?= h($minDate) ?>" required aria-label="Travel date">
    <select name="seats" aria-label="Seats"><?php for($n=1;$n<=8;$n++): ?><option value="<?= $n ?>"><?= $n ?> seat<?= $n>1?'s':'' ?></option><?php endfor; ?></select>
    <button class="btn btn-primary" type="submit">Book</button>
   </form>
  <?php else: ?><a class="btn btn-outline" href="index.php?page=login">Sign in to book</a><?php endif; ?>
 </div>
<?php endforeach; ?>
