<?php $mobTab='bookings'; ?>
<section class="mob-shell">
 <div class="mob-hero"><div><span class="cu-eyebrow">SMART MOBILITY &amp; TRANSPORT</span><h1>My bookings</h1><p>Review your trips and cancel an upcoming booking if your plans change.</p></div><div class="cu-hero-icon"><i class="fa-solid fa-ticket"></i></div></div>
 <?php require __DIR__.'/../partials/mobility_tabs.php'; ?>
 <?php if($notice): ?><p class="cu-success"><?= h($notice) ?></p><?php endif; ?>
 <?php if(!$bookings): ?><div class="mob-empty">No bookings yet. <a href="index.php?page=mobility">Find a transport</a> to book your first trip.</div><?php else: ?>
 <div class="cu-table-wrap mob-panel"><table class="cu-user-table">
  <thead><tr><th>Trip</th><th>Date &amp; time</th><th>Seats</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach($bookings as $b): ?>
   <tr>
    <td><strong><?= h($b['origin']) ?> → <?= h($b['destination']) ?></strong><br><small><i class="fa-solid <?= h(Mobility::ICONS[$b['type']]??'fa-bus') ?>"></i> <?= h($b['transport_name']) ?></small></td>
    <td><?= h($b['travel_date']) ?><br><small><?= h(substr($b['departure_time'],0,5)) ?></small></td>
    <td><?= (int)$b['seats'] ?></td><td><?= number_format((float)$b['total_price'],3) ?> TND</td>
    <td><span class="mob-badge bk-<?= h($b['status']) ?>"><?= h(ucfirst($b['status'])) ?></span></td>
    <td class="mob-actions"><?php if($b['status']!=='cancelled'): ?><a class="btn btn-outline" href="index.php?page=mobility-ticket&amp;id=<?= (int)$b['id'] ?>"><i class="fa-solid fa-ticket"></i> Ticket</a><?php endif; ?>
    <?php if($b['status']==='confirmed'&&$b['travel_date']>=$today): ?>
     <a class="btn btn-outline" href="index.php?page=mobility-booking-edit&amp;id=<?= (int)$b['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>
     <form method="post" action="index.php?page=mobility-cancel" onsubmit="return confirm('Cancel this booking?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-outline" type="submit">Cancel</button></form>
    <?php endif; ?></td>
   </tr>
  <?php endforeach; ?></tbody></table></div>
 <?php endif; ?>
</section>
