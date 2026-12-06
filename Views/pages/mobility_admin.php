<?php
$val=fn(string $k,mixed $default='')=>$old[$k]??($edit[$k]??$default);
$tabs=['transports'=>['Transports','fa-bus'],'routes'=>['Routes','fa-route'],'schedules'=>['Schedules','fa-clock'],'parkings'=>['Parkings','fa-square-parking'],'alerts'=>['Alerts','fa-triangle-exclamation'],'bookings'=>['Bookings','fa-ticket'],'reviews'=>['Reviews','fa-star'],'analytics'=>['Analytics','fa-chart-column']];
$sel=fn(string $k,string $v)=>(string)$val($k)===$v?'selected':'';
?>
<div class="dashboard-heading"><div><h1>Smart Mobility &amp; Transport</h1><p>Manage transports, routes, schedules, parkings and bookings.</p></div><div><a class="review-link" href="index.php?page=mobility">View Front Office</a> &nbsp; <a class="review-link" href="index.php?page=mobility-export"><i class="fa-solid fa-file-csv"></i> Export bookings (CSV)</a></div></div>
<div class="mob-admin-stats">
 <div class="panel"><span>Active transports</span><strong><?= (int)$stats['lines'] ?></strong></div>
 <div class="panel"><span>Routes</span><strong><?= (int)$stats['routes'] ?></strong></div>
 <div class="panel"><span>Free parking spaces</span><strong><?= (int)$stats['spaces'] ?></strong></div>
 <div class="panel"><span>Upcoming bookings</span><strong><?= (int)$stats['bookings'] ?></strong></div>
</div>
<nav class="mob-tabs"><?php foreach($tabs as $k=>[$label,$icon]): ?><a class="<?= $tab===$k?'active':'' ?>" href="index.php?page=mobility-admin&amp;tab=<?= $k ?>"><i class="fa-solid <?= $icon ?>"></i> <?= $label ?></a><?php endforeach; ?></nav>
<?php if($notice): ?><p class="cu-success"><?= h($notice) ?></p><?php endif; ?>
<?php foreach($errors as $er): ?><p class="auth-error"><?= h($er) ?></p><?php endforeach; ?>

<?php if(in_array($tab,Mobility::entities(),true)): ?>
<section class="panel review-admin-panel">
 <h2><?= $edit?'Edit':'Add' ?> <?= h(rtrim($tabs[$tab][0],'s')) ?></h2>
 <form method="post" action="index.php?page=mobility-save" class="mob-admin-form">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="entity" value="<?= h($tab) ?>"><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>">
  <?php if($tab==='transports'): ?>
   <label>Name<input name="name" maxlength="80" required value="<?= h($val('name')) ?>"></label>
   <label>Type<select name="type"><?php foreach(Mobility::TYPES as $k=>$l): ?><option value="<?= h($k) ?>" <?= $sel('type',$k) ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
   <label>Operator<input name="operator" maxlength="80" required value="<?= h($val('operator')) ?>"></label>
   <label>Status<select name="status"><option value="active" <?= $sel('status','active') ?>>Active</option><option value="inactive" <?= $sel('status','inactive') ?>>Inactive</option></select></label>
  <?php elseif($tab==='routes'): ?>
   <label>Transport<select name="transport_id" required><?php foreach($transportOptions as $o): ?><option value="<?= (int)$o['id'] ?>" <?= $sel('transport_id',(string)$o['id']) ?>><?= h($o['name']) ?></option><?php endforeach; ?></select></label>
   <label>Origin<input name="origin" maxlength="80" required value="<?= h($val('origin')) ?>"></label>
   <label>Destination<input name="destination" maxlength="80" required value="<?= h($val('destination')) ?>"></label>
   <label>Distance (km)<input name="distance_km" type="number" step="0.1" min="0.1" required value="<?= h($val('distance_km')) ?>"></label>
   <label>Duration (min)<input name="duration_min" type="number" min="1" max="1440" required value="<?= h($val('duration_min')) ?>"></label>
   <label>Fare (TND)<input name="fare" type="number" step="0.001" min="0" required value="<?= h($val('fare')) ?>"></label>
  <?php elseif($tab==='schedules'): ?>
   <label>Route<select name="route_id" required><?php foreach($routeOptions as $o): ?><option value="<?= (int)$o['id'] ?>" <?= $sel('route_id',(string)$o['id']) ?>><?= h($o['name']) ?></option><?php endforeach; ?></select></label>
   <label>Departure time<input name="departure_time" type="time" required value="<?= h(substr((string)$val('departure_time'),0,5)) ?>"></label>
   <label>Days<select name="days"><?php foreach(Mobility::DAYS as $k=>$l): ?><option value="<?= h($k) ?>" <?= $sel('days',$k) ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
   <label>Capacity (seats)<input name="capacity" type="number" min="1" max="1000" required value="<?= h($val('capacity')) ?>"></label>
  <?php elseif($tab==='alerts'): ?>
   <label>Transport<select name="transport_id"><option value="">All transports (general alert)</option><?php foreach($transportOptions as $o): ?><option value="<?= (int)$o['id'] ?>" <?= $sel('transport_id',(string)$o['id']) ?>><?= h($o['name']) ?></option><?php endforeach; ?></select></label>
   <label>Title<input name="title" maxlength="100" required value="<?= h($val('title')) ?>"></label>
   <label>Severity<select name="severity"><?php foreach(Mobility::SEVERITY as $k=>$l): ?><option value="<?= h($k) ?>" <?= $sel('severity',$k) ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
   <label>Status<select name="status"><option value="active" <?= $sel('status','active') ?>>Active</option><option value="resolved" <?= $sel('status','resolved') ?>>Resolved</option></select></label>
   <label style="grid-column:1/-1">Message<input name="message" maxlength="300" required value="<?= h($val('message')) ?>"></label>
  <?php else: ?>
   <label>Name<input name="name" maxlength="80" required value="<?= h($val('name')) ?>"></label>
   <label>Address<input name="address" maxlength="150" required value="<?= h($val('address')) ?>"></label>
   <label>Total spaces<input name="total_spaces" type="number" min="1" required value="<?= h($val('total_spaces')) ?>"></label>
   <label>Available spaces<input name="available_spaces" type="number" min="0" required value="<?= h($val('available_spaces')) ?>"></label>
   <label>Hourly rate (TND)<input name="hourly_rate" type="number" step="0.001" min="0" required value="<?= h($val('hourly_rate')) ?>"></label>
   <label>Status<select name="status"><option value="open" <?= $sel('status','open') ?>>Open</option><option value="closed" <?= $sel('status','closed') ?>>Closed</option></select></label>
  <?php endif; ?>
  <div class="review-buttons"><button class="review-primary" type="submit"><?= $edit?'Save changes':'Add' ?></button><?php if($edit): ?><a class="review-link" href="index.php?page=mobility-admin&amp;tab=<?= h($tab) ?>">Cancel</a><?php endif; ?></div>
 </form>
</section>
<?php endif; ?>

<?php if($tab==='analytics'): $maxRev=max(0.001,...array_map(fn($x)=>(float)$x['revenue'],$analytics['perTransport']?:[['revenue'=>0]])); ?>
<section class="panel review-admin-panel"><h2>Bookings by status</h2>
 <div class="mob-admin-stats" style="margin-left:0"><?php foreach($analytics['status'] as $st=>$n): ?><div class="panel"><span><?= h(ucfirst($st)) ?></span><strong><?= (int)$n ?></strong></div><?php endforeach; ?><div class="panel"><span>Average rating</span><strong><?= $analytics['reviewCount']?number_format($analytics['avgRating'],1).' ★':'—' ?></strong><small><?= (int)$analytics['reviewCount'] ?> reviews</small></div></div></section>
<section class="panel review-admin-panel"><h2>Revenue &amp; bookings per transport</h2>
 <?php if(!$analytics['perTransport']): ?><p>No data yet.</p><?php endif; ?>
 <?php foreach($analytics['perTransport'] as $t): ?>
  <div class="mob-stat-row"><div class="mob-stat-name"><i class="fa-solid <?= h(Mobility::ICONS[$t['type']]??'fa-bus') ?>"></i> <?= h($t['name']) ?></div>
   <div class="mob-bar"><span style="width:<?= (int)round(100*(float)$t['revenue']/$maxRev) ?>%"></span></div>
   <div class="mob-stat-val"><b><?= number_format((float)$t['revenue'],3) ?> TND</b><small><?= (int)$t['bookings'] ?> bookings · <?= (int)$t['seats'] ?> seats</small></div></div>
 <?php endforeach; ?></section>
<?php else: ?>
<section class="panel review-admin-panel"><h2><?= h($tabs[$tab][0]) ?> (<?= count($rows) ?>)</h2>
<div class="review-table-wrap"><table class="review-table"><thead><tr>
<?php foreach(match($tab){
 'transports'=>['Name','Type','Operator','Status'],'routes'=>['Transport','Route','Distance','Duration','Fare'],
 'schedules'=>['Route','Departure','Days','Capacity'],'parkings'=>['Name','Address','Spaces','Rate','Status'],
 'alerts'=>['Scope','Title','Message','Severity','Status'],'bookings'=>['User','Trip','Date','Seats','Total','Status'],
 'reviews'=>['User','Route','Rating','Comment','Date']} as $th): ?><th><?= $th ?></th><?php endforeach; ?><th>Actions</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="8">Nothing here yet.</td></tr><?php endif; ?>
<?php foreach($rows as $r): ?><tr>
 <?php if($tab==='transports'): ?>
  <td><?= h($r['name']) ?></td><td><?= h(Mobility::TYPES[$r['type']]??$r['type']) ?></td><td><?= h($r['operator']) ?></td><td><span class="review-status status-<?= $r['status']==='active'?'approved':'rejected' ?>"><?= h($r['status']) ?></span></td>
 <?php elseif($tab==='routes'): ?>
  <td><?= h($r['transport_name']) ?></td><td><?= h($r['origin']) ?> → <?= h($r['destination']) ?></td><td><?= h($r['distance_km']) ?> km</td><td><?= (int)$r['duration_min'] ?> min</td><td><?= number_format((float)$r['fare'],3) ?> TND</td>
 <?php elseif($tab==='schedules'): ?>
  <td><?= h($r['origin']) ?> → <?= h($r['destination']) ?><br><small><?= h($r['transport_name']) ?></small></td><td><?= h(substr($r['departure_time'],0,5)) ?></td><td><?= h(Mobility::DAYS[$r['days']]??$r['days']) ?></td><td><?= (int)$r['capacity'] ?></td>
 <?php elseif($tab==='parkings'): ?>
  <td><?= h($r['name']) ?></td><td><?= h($r['address']) ?></td><td><?= (int)$r['available_spaces'] ?> / <?= (int)$r['total_spaces'] ?></td><td><?= number_format((float)$r['hourly_rate'],3) ?> TND</td><td><span class="review-status status-<?= $r['status']==='open'?'approved':'rejected' ?>"><?= h($r['status']) ?></span></td>
 <?php elseif($tab==='alerts'): ?>
  <td><?= h($r['transport_name']??'All transports') ?></td><td><?= h($r['title']) ?></td><td><?= h($r['message']) ?></td><td><span class="review-status status-<?= $r['severity']==='critical'?'rejected':($r['severity']==='warning'?'pending':'approved') ?>"><?= h($r['severity']) ?></span></td><td><?= h($r['status']) ?></td>
 <?php elseif($tab==='reviews'): ?>
  <td><?= h($r['username']) ?></td><td><?= h($r['origin']) ?> → <?= h($r['destination']) ?></td><td class="review-stars"><?= h(Mobility::stars((float)$r['rating'])) ?></td><td class="review-comment"><?= h($r['comment']) ?></td><td><?= h(substr((string)$r['updated_at'],0,10)) ?></td>
 <?php else: ?>
  <td><?= h($r['username']) ?></td><td><?= h($r['origin']) ?> → <?= h($r['destination']) ?><br><small><?= h(substr($r['departure_time'],0,5)) ?></small></td><td><?= h($r['travel_date']) ?></td><td><?= (int)$r['seats'] ?></td><td><?= number_format((float)$r['total_price'],3) ?> TND</td><td><span class="review-status status-<?= $r['status']==='cancelled'?'rejected':($r['status']==='completed'?'pending':'approved') ?>"><?= h($r['status']) ?></span></td>
 <?php endif; ?>
 <td><div class="review-admin-actions">
 <?php if($tab==='bookings'): foreach(Mobility::BOOKING_STATUS as $s): if($s===$r['status'])continue; ?>
  <form method="post" action="index.php?page=mobility-booking-status"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="status" value="<?= h($s) ?>"><button class="review-action" type="submit"><?= h(ucfirst($s)) ?></button></form>
 <?php endforeach; else: ?>
  <?php if(in_array($tab,Mobility::entities(),true)): ?><a class="review-action" href="index.php?page=mobility-admin&amp;tab=<?= h($tab) ?>&amp;edit=<?= (int)$r['id'] ?>">Edit</a><?php endif; ?>
  <form method="post" action="index.php?page=mobility-delete" onsubmit="return confirm('Delete this item and everything linked to it (routes, schedules, bookings)?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="entity" value="<?= h($tab) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="review-action danger" type="submit">Delete</button></form>
 <?php endif; ?>
 </div></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endif; ?>
