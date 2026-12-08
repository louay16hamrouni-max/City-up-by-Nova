<?php $mobTab='bookings'; ?>
<section class="mob-shell">
 <p><a class="cu-back" href="index.php?page=mobility-bookings"><i class="fa-solid fa-arrow-left"></i> Back to my bookings</a></p>
 <div class="mob-card mob-narrow">
  <h2>Edit booking CU-<?= str_pad((string)(int)$b['id'],6,'0',STR_PAD_LEFT) ?></h2>
  <p class="mob-muted"><?= h($b['origin']) ?> → <?= h($b['destination']) ?> · <?= h($b['transport_name']) ?> · departs <?= h(substr($b['departure_time'],0,5)) ?> (<?= h(Mobility::DAYS[$b['days']]??$b['days']) ?>)</p>
  <?php if($error): ?><p class="auth-error"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="index.php?page=mobility-booking-edit" class="mob-admin-form">
   <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
   <label>Travel date<input type="date" name="travel_date" min="<?= h($minDate) ?>" max="<?= h($maxDate) ?>" value="<?= h($_POST['travel_date']??$b['travel_date']) ?>" required></label>
   <label>Seats<select name="seats"><?php for($n=1;$n<=8;$n++): ?><option value="<?= $n ?>" <?= (int)($_POST['seats']??$b['seats'])===$n?'selected':'' ?>><?= $n ?></option><?php endfor; ?></select></label>
   <p class="mob-muted" style="grid-column:1/-1">Fare: <?= number_format((float)$b['fare'],3) ?> TND per seat. The new total is recalculated when you save.</p>
   <div class="review-buttons"><button class="btn btn-primary" type="submit">Save changes</button><a class="review-link" href="index.php?page=mobility-bookings">Cancel</a></div>
  </form>
 </div>
</section>
