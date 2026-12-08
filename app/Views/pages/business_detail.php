<section class="cu-user-shell"><div class="cu-user-head"><span>LOCAL BUSINESSES</span><h1><?=h($business['name']??'Business unavailable')?></h1></div><div class="cu-user-card business-detail-card">
<?php if($business):?><p><strong>Category:</strong> <?=h($business['category_name'])?></p><p><strong>Address:</strong> <?=h($business['address'])?></p><p><?=nl2br(h($business['description']))?></p>

<?php if($joined):?><p class="cu-success">You follow this business.</p><a class="btn btn-outline" href="index.php?page=business-registrations">Businesses I follow</a>
<?php elseif(AuthController::isAuthenticated()):?><form method="post" action="index.php?page=business-join"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="business_id" value="<?=(int)$business['id']?>"><button class="btn btn-primary" type="submit">Follow business</button></form>
<?php else:?><a class="btn btn-primary" href="index.php?page=login">Sign in to follow</a><?php endif;?>
<?php else:?><p>This business is not publicly available.</p><?php endif;?><p class="business-back-row"><a class="business-back-link" href="index.php?page=businesses"><i class="fa-solid fa-arrow-left"></i> Back to businesses</a></p></div></section>
<?php if($business): $now=BusinessAdvanced::now();$open=$now->format('H:i:s') >= $settings['opens'] && $now->format('H:i:s') < $settings['closes'];?><section class="cu-user-shell"><div class="cu-user-card"><h2 style="margin-bottom:16px">Book a visit</h2><p><strong><?=$open?'Open now':'Closed now'?></strong> · Daily <?=h(substr($settings['opens'],0,5))?>–<?=h(substr($settings['closes'],0,5))?> · Capacity <?=h($settings['capacity'])?> per hour</p><?php if($discount=BusinessAdvanced::discount($settings)):?><p>Special offer: <?=h($discount)?>% off</p><?php endif;?><?php if(AuthController::isAuthenticated()):?><link rel="stylesheet" href="public/business-booking.css?v=pricing1">
<form method="post" action="index.php?page=business-reserve" class="bb-form" id="business-booking" data-business="<?=(int)$business['id']?>" data-capacity="<?=(int)$settings['capacity']?>" data-discount="<?=BusinessAdvanced::discount($settings)?>">
 <?=csrfField()?>
 <input type="hidden" name="business_id" value="<?=(int)$business['id']?>">
 <input type="hidden" name="slot" id="bb-slot">
 <input type="hidden" name="allow_waiting" id="bb-wait" value="0">
 <div class="bb-grid">
  <div class="bb-main">
   <div class="bb-step"><span>1</span><label for="bb-date">Choose your date</label></div>
   <div class="bb-date-row"><input id="bb-date" type="date" min="<?=h($now->format('Y-m-d'))?>" max="<?=h($now->modify('+90 days')->format('Y-m-d'))?>" value="<?=h(($now->format('H:i:s') >= $settings['closes'] ? $now->modify('+1 day') : $now)->format('Y-m-d'))?>" required><button type="button" id="bb-refresh" class="bb-secondary">Refresh availability</button></div>
   <div class="bb-step"><span>2</span><strong>Choose a time slot</strong></div>
   <p class="bb-hint">One-hour visits · Tunisia local time</p>
   <div id="bb-slots" class="bb-slots" role="group" aria-label="Available time slots"></div>
   <p id="bb-status" role="status" aria-live="polite" class="bb-hint"></p>
   <div class="bb-step"><span>3</span><strong>Choose your tickets</strong></div>
   <div class="bb-ticket"><div><label for="bb-adults"><strong>Adult</strong></label><small>15.000 DT / ticket</small></div><div class="bb-quantity"><button type="button" id="bb-adults-minus" aria-label="Remove adult">−</button><input id="bb-adults" name="adults" type="number" min="0" max="<?=(int)$settings['capacity']?>" value="1" required><button type="button" id="bb-adults-plus" aria-label="Add adult">+</button></div></div>
   <div class="bb-ticket"><div><label for="bb-children"><strong>Child</strong></label><small>10.000 DT / ticket</small></div><div class="bb-quantity"><button type="button" id="bb-children-minus" aria-label="Remove child">−</button><input id="bb-children" name="children" type="number" min="0" max="<?=(int)$settings['capacity']?>" value="0" required><button type="button" id="bb-children-plus" aria-label="Add child">+</button></div></div>
  </div>
  <aside class="bb-summary"><h3>Your visit</h3><p><?=h($business['name'])?></p><dl><dt>Date</dt><dd id="bb-summary-date">—</dd><dt>Time</dt><dd id="bb-summary-time">—</dd><dt>Adults × 15 DT</dt><dd id="bb-summary-adults">15.000 DT</dd><dt>Children × 10 DT</dt><dd id="bb-summary-children">0.000 DT</dd><dt>Guests</dt><dd id="bb-summary-seats">1</dd><dt>Capacity remaining</dt><dd id="bb-summary-free">—</dd><dt>Discount</dt><dd id="bb-summary-discount">0%</dd><dt class="bb-total">Total</dt><dd class="bb-total" id="bb-summary-total">15.000 DT</dd></dl><p id="bb-notice" aria-live="polite" class="bb-notice">Select a date and time to continue.</p><button type="submit" id="bb-submit" class="btn btn-primary" disabled>Confirm reservation</button><small>Price and availability are checked again when you submit. No online payment is collected.</small></aside>
 </div>
 <noscript><p>Please enable JavaScript to select a reservation slot.</p></noscript>
</form>
<script src="public/js/business-booking.js?v=20261208pricing1" defer></script>
<a style="display:inline-block;margin:20px 0" href="index.php?page=business-bookings">My reservations and notifications</a><?php endif;?><?php if($settings['latitude']!==null):?><?php $lat=(float)$settings['latitude'];$lon=(float)$settings['longitude'];$bbox=implode(',', [max(-180,$lon-.015),max(-90,$lat-.01),min(180,$lon+.015),min(90,$lat+.01)]);?><iframe title="Business location map" loading="lazy" style="width:100%;height:300px;border:0;border-radius:12px;margin-top:20px" src="https://www.openstreetmap.org/export/embed.html?bbox=<?=h(rawurlencode($bbox))?>&amp;layer=mapnik&amp;marker=<?=h(rawurlencode($lat.','.$lon))?>"></iframe><p><a class="btn btn-outline" target="_blank" rel="noopener noreferrer" href="https://www.openstreetmap.org/?mlat=<?=h($settings['latitude'])?>&amp;mlon=<?=h($settings['longitude'])?>#map=16/<?=h($settings['latitude'])?>/<?=h($settings['longitude'])?>">View on map</a></p><?php endif;?></div></section><?php endif;?>
