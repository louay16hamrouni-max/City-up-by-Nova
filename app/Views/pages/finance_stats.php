<div class="dashboard-heading"><div><h1>Finance analytics</h1><p>Revenue, mix and risk signals computed live from payments and subscriptions.</p></div><a class="review-link" href="index.php?page=payments-admin">&laquo; Payments</a></div>
<div class="live-grid fx-admin-kpis">
<div class="panel"><span>Sales volume</span><strong><?= h(money($kpi['volume'])) ?></strong><small>rides, stays, bookings, packs</small></div>
<div class="panel"><span>Monthly recurring</span><strong data-count="<?= h(number_format($kpi['mrr'], 3, '.', '')) ?>" data-dec="3" data-suffix=" TND"><?= h(money($kpi['mrr'])) ?></strong><small><?= (int) $kpi['subscribers'] ?> paying subscriber(s)</small></div>
<div class="panel"><span>Promo savings given</span><strong><?= h(money($risk['promoOff'])) ?></strong><small><?= (int) $risk['promoUses'] ?> redemption(s)</small></div>
<div class="panel"><span>Failed (24h)</span><strong class="<?= $risk['failed24'] >= 5 ? 'fx-bad' : '' ?>"><?= (int) $risk['failed24'] ?></strong><small><?= (int) $risk['highValue'] ?> high-value · <?= (int) $risk['locked'] ?> locked member(s)</small></div>
</div>

<div class="fx-stats-grid">
<section class="panel"><h2>Revenue, last 14 days</h2>
<div class="fx-bars" role="img" aria-label="Revenue per day for the last 14 days">
<?php foreach ($days as $i => $d): $pct = $d['total'] > 0 ? max(4, (int) round($d['total'] / $maxDay * 100)) : 2; ?>
<div class="fx-bar" title="<?= h($d['date']) ?> · <?= h(money($d['total'])) ?> · <?= (int) $d['count'] ?> payment(s)"><i style="height:<?= $pct ?>%;animation-delay:<?= $i * 35 ?>ms"></i><small><?= h(substr($d['date'], 8, 2)) ?></small></div>
<?php endforeach; ?>
</div></section>

<section class="panel"><h2>Sales by type</h2>
<?php $totalP = array_sum(array_map('floatval', array_column($purposes, 'total'))) ?: 1; ?>
<?php if (!$purposes): ?><p class="fx-small">No paid sales yet.</p><?php endif; ?>
<?php foreach ($purposes as $row): $w = (int) round((float) $row['total'] / $totalP * 100); ?>
<div class="fx-hbar"><span><?= h(PaymentModel::PURPOSES[$row['purpose']][0] ?? $row['purpose']) ?></span><div><i style="width:<?= $w ?>%"></i></div><b><?= h(money((float) $row['total'], false)) ?></b></div>
<?php endforeach; ?></section>

<section class="panel"><h2>Members per pack</h2>
<?php $totalM = array_sum(array_column($mix, 'members')) ?: 1; ?>
<?php foreach ($mix as $row): $w = (int) round($row['members'] / $totalM * 100); ?>
<div class="fx-hbar"><span><span class="fx-dot" style="background:<?= h($row['accent']) ?>"></span><?= h($row['name']) ?></span><div><i style="width:<?= $w ?>%;background:<?= h($row['accent']) ?>"></i></div><b><?= (int) $row['members'] ?></b></div>
<?php endforeach; ?></section>

<section class="panel"><h2>Top spenders</h2>
<?php if (!$spenders): ?><p class="fx-small">No data yet.</p><?php endif; ?>
<ol class="fx-rank"><?php foreach ($spenders as $row): ?><li><strong><?= h($row['username']) ?></strong><span><?= (int) $row['n'] ?> payment(s)</span><b><?= h(money((float) $row['total'])) ?></b></li><?php endforeach; ?></ol></section>
</div>

<section class="panel review-admin-panel"><h2>Packs ending in the next 7 days</h2>
<div class="review-table-wrap"><table class="review-table"><thead><tr><th>Member</th><th>Pack</th><th>Ends</th><th>Auto-renew</th><th>Wallet</th></tr></thead><tbody>
<?php if (!$expiring): ?><tr><td colspan="5">Nothing ends this week.</td></tr><?php endif; ?>
<?php foreach ($expiring as $row): ?><tr><td><?= h($row['username']) ?></td><td><?= h($row['pack_name']) ?></td><td><?= h(substr($row['ends_at'], 0, 16)) ?></td><td><?= $row['auto_renew'] && $row['status'] === 'active' ? 'on' : 'off' ?></td><td><?= h(money((float) $row['balance'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
