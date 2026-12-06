<?php $mobTab='bookings'; ?>
<section class="mob-shell">
 <p class="mob-noprint"><a class="cu-back" href="index.php?page=mobility-bookings"><i class="fa-solid fa-arrow-left"></i> Back to my bookings</a> &nbsp; <button class="btn btn-primary" type="button" onclick="window.print()"><i class="fa-solid fa-print"></i> Print ticket</button></p>
 <div class="mob-ticket">
  <div class="mob-ticket-head"><span><i class="fa-solid <?= h(Mobility::ICONS[$b['type']]??'fa-bus') ?>"></i> CityUp · Mobility ticket</span><b><?= h($ref) ?></b></div>
  <div class="mob-ticket-route"><div><small>FROM</small><strong><?= h($b['origin']) ?></strong></div><i class="fa-solid fa-arrow-right-long"></i><div><small>TO</small><strong><?= h($b['destination']) ?></strong></div></div>
  <div class="mob-ticket-grid">
   <div><small>Passenger</small><b><?= h($b['username']) ?></b></div>
   <div><small>Date</small><b><?= h($b['travel_date']) ?></b></div>
   <div><small>Departure</small><b><?= h(substr($b['departure_time'],0,5)) ?></b></div>
   <div><small>Seats</small><b><?= (int)$b['seats'] ?></b></div>
   <div><small>Service</small><b><?= h($b['transport_name']) ?></b></div>
   <div><small>Operator</small><b><?= h($b['operator']) ?></b></div>
   <div><small>Total paid</small><b><?= number_format((float)$b['total_price'],3) ?> TND</b></div>
   <div><small>Status</small><b><?= h(ucfirst($b['status'])) ?></b></div>
  </div>
  <p class="mob-ticket-foot">Show this reference at boarding. Keep a printed or digital copy.</p>
 </div>
</section>
