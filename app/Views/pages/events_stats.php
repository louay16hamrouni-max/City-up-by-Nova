<?php
$max = max(1, ...array_map(static fn($t) => (int) $t['n'], $trend));
$w = 560; $hgt = 150; $n = count($trend); $pts = []; $bars = [];
foreach ($trend as $i => $t) { $x = 20 + $i * (($w - 40) / max(1, $n - 1)); $y = $hgt - 20 - ($t['n'] / $max) * ($hgt - 40); $pts[] = round($x, 1) . ',' . round($y, 1); }
$maxCat = max(1, ...array_map(static fn($c) => (int) $c['seats'], $cats ?: [['seats' => 1]]));
?>
<div class="dashboard-heading"><div><h1>Events analytics</h1><p>Bookings, occupancy and revenue to be collected at the venue.</p></div><a class="review-link" href="index.php?page=reservations-admin">Open reservations desk</a></div>
<div class="ev-kpis">
  <div class="panel"><i class="fa-solid fa-calendar-days"></i><span>Events</span><strong><?= (int) $o['events'] ?></strong><small><?= (int) $o['upcoming'] ?> upcoming · <?= (int) $o['activities'] ?> activities</small></div>
  <div class="panel"><i class="fa-solid fa-chair"></i><span>Seats booked</span><strong><?= (int) $o['seats'] ?></strong><small>out of <?= (int) $o['capacity'] ?> · <?= (int) $o['fill'] ?>% occupancy</small></div>
  <div class="panel"><i class="fa-solid fa-coins"></i><span>Expected revenue</span><strong><?= h(money((float) $o['revenue'])) ?></strong><small>payable at the venue</small></div>
  <div class="panel"><i class="fa-solid fa-hourglass-half"></i><span>On waiting lists</span><strong><?= (int) $o['waiting'] ?></strong><small><?= (int) $o['cancel_rate'] ?>% cancellation rate</small></div>
</div>
<div class="ev-stat-grid">
  <section class="panel ev-stat-panel"><h2>Reservations, last 14 days</h2>
    <svg class="ev-spark" viewBox="0 0 <?= $w ?> <?= $hgt ?>" role="img" aria-label="Reservations per day over the last 14 days">
      <polyline fill="none" stroke="#0868f7" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" points="<?= implode(' ', $pts) ?>"/>
      <?php foreach ($trend as $i => $t): [$px, $py] = explode(',', $pts[$i]); ?><circle cx="<?= $px ?>" cy="<?= $py ?>" r="4" fill="#fff" stroke="#0868f7" stroke-width="2.5"><title><?= h(date('D j M', strtotime($t['d']))) ?>: <?= (int) $t['n'] ?></title></circle><?php endforeach; ?>
      <?php foreach ([0, (int) floor($n / 2), $n - 1] as $i): [$px] = explode(',', $pts[$i]); ?><text x="<?= $px ?>" y="<?= $hgt - 2 ?>" text-anchor="middle" font-size="11" fill="#536071"><?= h(date('j M', strtotime($trend[$i]['d']))) ?></text><?php endforeach; ?>
    </svg>
    <div class="ev-outcome"><span><b><?= (int) $o['checked_in'] ?></b> checked in</span><span><b><?= (int) $o['no_show'] ?></b> no-shows</span><span><b><?= (int) $o['cancelled'] ?></b> cancelled</span><span><b><?= (int) $o['total_res'] ?></b> total</span></div></section>
  <section class="panel ev-stat-panel"><h2>Seats by category</h2>
    <?php foreach ($cats as $c): $cat = EventModel::CATEGORIES[$c['category']] ?? EventModel::CATEGORIES['culture']; ?>
    <div class="ev-bar-row"><span><i class="fa-solid <?= h($cat[1]) ?>"></i> <?= h($cat[0]) ?></span><div class="ev-bar"><i style="width:<?= round($c['seats'] * 100 / $maxCat) ?>%;background:linear-gradient(90deg,<?= h($cat[2]) ?>,<?= h($cat[3]) ?>)"></i></div><b><?= (int) $c['seats'] ?></b></div>
    <?php endforeach; ?></section>
  <section class="panel ev-stat-panel"><h2>Top events</h2>
    <ol class="ev-top"><?php foreach ($top as $t): ?><li><a class="review-link" href="index.php?page=event&amp;id=<?= (int) $t['id'] ?>"><?= h($t['title']) ?></a><span><?= (int) $t['seats'] ?> seat<?= (int) $t['seats'] === 1 ? '' : 's' ?> · <?= h(money((float) $t['revenue'])) ?></span></li><?php endforeach; ?></ol></section>
  <section class="panel ev-stat-panel"><h2>Almost full, act now</h2>
    <?php if (!$full): ?><p class="ev-muted">No upcoming activity above 70% occupancy.</p><?php endif; ?>
    <?php foreach ($full as $a): $pct = (int) min(100, round($a['booked'] * 100 / $a['capacity'])); ?>
    <div class="ev-bar-row"><span><?= h($a['title']) ?><small><?= h($a['event_title']) ?></small></span><div class="ev-bar <?= $pct >= 100 ? 'full' : 'warn' ?>"><i style="width:<?= $pct ?>%"></i></div><b><?= $pct ?>%<?= $a['waiting'] ? '<small>+' . (int) $a['waiting'] . ' wait</small>' : '' ?></b></div>
    <?php endforeach; ?></section>
</div>
