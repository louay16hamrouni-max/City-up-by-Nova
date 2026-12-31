<?php $tab = 'plan'; $pack = $myPack; ?>
<section class="fx-hero fx-hero-slim"><div class="fx-hero-copy"><span class="fx-eyebrow"><i class="fa-solid fa-id-badge"></i> MY PLAN</span><h1>Hello, <?= h($_SESSION['username'] ?? '') ?></h1><p>Your pack, your savings and your loyalty progress in one place.</p></div></section>
<div class="fx-container">
<?php require __DIR__ . '/../partials/finance_tabs.php'; ?>
<?php if (!empty($outlook) && $outlook['soon']): ?>
<div class="fx-alert <?= $outlook['auto'] && $outlook['missing'] > 0 ? 'bad' : 'warn' ?>" role="status"><i class="fa-solid fa-hourglass-half"></i><div><strong>Your pack ends in <?= (int) $outlook['days'] ?> day<?= $outlook['days'] === 1 ? '' : 's' ?>.</strong>
<?php if ($outlook['auto'] && $outlook['missing'] > 0): ?> Auto-renewal needs <?= h(money($outlook['price'])) ?> in your wallet: you are short by <b><?= h(money($outlook['missing'])) ?></b>. <a href="index.php?page=wallet">Top up now</a>.
<?php elseif ($outlook['auto']): ?> It will renew automatically for <?= h(money($outlook['price'])) ?> from your wallet.
<?php else: ?> Auto-renewal is off. <a href="index.php?page=premium-checkout&amp;pack=<?= $current->getPackId() ?>&amp;months=1">Extend it</a> to keep your benefits.<?php endif; ?></div></div>
<?php endif; ?>

<div class="fx-grid-2">
<section class="fx-panel fx-plan" style="--accent:<?= h($pack->getAccent()) ?>">
<div class="fx-pack-head"><span class="fx-pack-icon"><i class="fa-solid <?= h($pack->getIcon()) ?>"></i></span><div><span class="fx-small">CURRENT PACK</span><h2><?= h($pack->getName()) ?></h2></div>
<?php if ($current): ?><span class="fx-status fx-status-<?= h($current->getStatus()) ?>"><?= $current->getStatus() === 'cancelled' ? 'Ends ' . h(substr($current->getEndsAt(), 0, 10)) : 'Active' ?></span><?php endif; ?></div>
<?php if ($current): ?>
<div class="fx-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $current->progressPercent() ?>"><i style="width:<?= $current->progressPercent() ?>%"></i></div>
<div class="fx-progress-meta"><span><?= h(substr($current->getStartsAt(), 0, 10)) ?></span><strong><?= $current->daysLeft() ?> day<?= $current->daysLeft() === 1 ? '' : 's' ?> left</strong><span><?= h(substr($current->getEndsAt(), 0, 10)) ?></span></div>
<dl class="fx-facts"><div><dt>Duration bought</dt><dd><?= h(PackService::durationLabel($current->getDurationMonths())) ?></dd></div><div><dt>Paid</dt><dd><?= h(money($current->getPricePaid())) ?></dd></div><div><dt>Auto-renewal</dt><dd><?= $current->isAutoRenew() && $current->getStatus() === 'active' ? 'On (from wallet)' : 'Off' ?></dd></div></dl>
<div class="fx-actions">
<a class="fx-btn fx-btn-accent" href="index.php?page=premium-checkout&amp;pack=<?= $current->getPackId() ?>&amp;months=12"><i class="fa-solid fa-rotate"></i> Extend</a>
<a class="fx-btn fx-btn-outline" href="index.php?page=premium"><i class="fa-solid fa-arrow-up"></i> Upgrade</a>
<?php if ($current->getStatus() === 'active'): ?>
<form method="post" action="index.php?page=subscription-autorenew"><?= csrfField() ?><input type="hidden" name="id" value="<?= $current->getId() ?>"><input type="hidden" name="state" value="<?= $current->isAutoRenew() ? 'off' : 'on' ?>"><button class="fx-btn fx-btn-outline" type="submit"><?= $current->isAutoRenew() ? 'Turn auto-renew off' : 'Turn auto-renew on' ?></button></form>
<form method="post" action="index.php?page=subscription-cancel" data-confirm="Cancel this pack? You keep your benefits until <?= h(substr($current->getEndsAt(), 0, 10)) ?>."><?= csrfField() ?><input type="hidden" name="id" value="<?= $current->getId() ?>"><button class="fx-btn fx-btn-danger" type="submit">Cancel pack</button></form>
<?php else: ?>
<form method="post" action="index.php?page=subscription-resume"><?= csrfField() ?><input type="hidden" name="id" value="<?= $current->getId() ?>"><button class="fx-btn fx-btn-outline" type="submit"><i class="fa-solid fa-play"></i> Resume pack</button></form>
<?php endif; ?>
</div>
<?php else: ?>
<p class="fx-lead">You are on the free Explorer plan. Upgrade to unlock lower fares, cashback and more City Points.</p>
<div class="fx-actions"><a class="fx-btn fx-btn-accent" style="--accent:#7b4fd6" href="index.php?page=premium"><i class="fa-solid fa-crown"></i> See premium packs</a></div>
<?php endif; ?>
<ul class="fx-benefits"><?php foreach ($pack->benefitLines() as $line): ?><li><i class="fa-solid fa-check"></i><?= h($line) ?></li><?php endforeach; ?></ul>
</section>

<section class="fx-panel fx-loyalty" style="--accent:<?= h($level['color']) ?>">
<span class="fx-small">LOYALTY LEVEL</span>
<div class="fx-level-big"><i class="fa-solid <?= h($level['icon']) ?>"></i><div><h2><?= h($level['name']) ?></h2><p><?= number_format($wallet->getPoints(), 0, '.', ' ') ?> City Points</p></div></div>
<div class="fx-progress"><i style="width:<?= (int) $level['progress'] ?>%"></i></div>
<p class="fx-small"><?= $level['next'] ? h(number_format($level['missing'], 0, '.', ' ')) . ' points to reach ' . h($level['next']['name']) . ' (+' . h(rtrim(rtrim(number_format($level['next']['bonus'], 1), '0'), '.')) . '% cashback)' : 'You reached the top level. Enjoy the best cashback rate.' ?></p>
<div class="fx-kpis"><div><strong><?= h(money($totals['spent'])) ?></strong><span>spent</span></div><div><strong><?= h(money($totals['saved'])) ?></strong><span>saved</span></div><div><strong><?= h(money($totals['cashback'])) ?></strong><span>cashback</span></div></div>
<p class="fx-small">Your cashback rate: <b><?= h(rtrim(rtrim(number_format($pack->getCashbackPercent() + $level['bonus'], 1), '0'), '.')) ?>%</b> (<?= h(rtrim(rtrim(number_format($pack->getCashbackPercent(), 1), '0'), '.')) ?>% pack + <?= h(rtrim(rtrim(number_format($level['bonus'], 1), '0'), '.')) ?>% level)</p>
</section>
</div>

<section class="fx-panel">
<h2>Subscription history</h2>
<div class="fx-table-wrap"><table class="fx-table"><thead><tr><th>Pack</th><th>Duration</th><th>Paid</th><th>Period</th><th>Status</th><th></th></tr></thead><tbody>
<?php if (!$history): ?><tr><td colspan="6">No subscription yet.</td></tr><?php endif; ?>
<?php foreach ($history as $s): $st = $s->effectiveStatus(); ?>
<tr><td><span class="fx-dot" style="background:<?= h($s->getPackAccent()) ?>"></span><?= h($s->getPackName()) ?></td><td><?= h(PackService::durationLabel($s->getDurationMonths())) ?></td><td><?= h(money($s->getPricePaid())) ?></td><td><?= h(substr($s->getStartsAt(), 0, 10)) ?> → <?= h(substr($s->getEndsAt(), 0, 10)) ?></td><td><span class="fx-status fx-status-<?= h($st) ?>"><?= h($st) ?></span></td>
<td><?php if (!$s->isLive()): ?><form method="post" action="index.php?page=subscription-remove" data-confirm="Remove this entry from your history?"><?= csrfField() ?><input type="hidden" name="id" value="<?= $s->getId() ?>"><button class="fx-link-danger" type="submit">Remove</button></form><?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
</section>
</div>
