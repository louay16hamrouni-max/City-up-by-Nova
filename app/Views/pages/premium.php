<?php $tab = 'premium'; $authed = AuthController::isAuthenticated(); $currentPackId = $current ? $current->getPackId() : 0; ?>
<section class="fx-hero fx-hero-video-bg">
<video class="fx-hero-video" autoplay muted loop playsinline preload="metadata" aria-hidden="true"><source src="public/assets/videos/cityup-premium-background.mp4" type="video/mp4"></video>
<div class="fx-hero-video-overlay" aria-hidden="true"></div>
<div class="fx-hero-copy"><span class="fx-eyebrow"><i class="fa-solid fa-crown"></i> CITY UP PREMIUM</span>
<h1>The more you stay, the more the city gives back.</h1>
<p>Choose a pack, pay once, and get lower fares on taxis and private cars, cheaper hotels and bookings, cashback in your wallet and City Points that unlock even better rates. Longer packs cost less every month.</p>
<div class="fx-hero-actions"><a class="fx-btn fx-btn-light" href="#packs">Compare packs</a><a class="fx-btn fx-btn-ghost" href="index.php?page=<?= $authed ? 'pay' : 'register' ?>"><?= $authed ? 'Pay &amp; Book' : 'Create a free account' ?></a></div></div>
<div class="fx-hero-art" aria-hidden="true"><div class="fx-orbit"><i class="fa-solid fa-taxi"></i><i class="fa-solid fa-hotel"></i><i class="fa-solid fa-ticket"></i><i class="fa-solid fa-wallet"></i></div><div class="fx-hero-badge"><strong>up to 15%</strong><span>off every ride</span></div><div class="fx-hero-badge fx-b2"><strong>up to 5%</strong><span>cashback</span></div></div>
</section>

<div class="fx-container" id="packs">
<?php require __DIR__ . '/../partials/finance_tabs.php'; ?>

<div class="fx-switch" role="group" aria-label="Pack duration">
<?php foreach (PackService::DURATIONS as $m => $percent): ?>
<a class="<?= $months === $m ? 'on' : '' ?>" href="index.php?page=premium&amp;months=<?= $m ?>#packs"><?= h(PackService::durationLabel($m)) ?><?php if ($percent > 0): ?><em>−<?= $percent ?>%</em><?php endif; ?></a>
<?php endforeach; ?>
</div>

<div class="fx-packs">
<?php foreach ($packs as $pack): $q = $quotes[$pack->getId()]; $isCurrent = $currentPackId === $pack->getId(); $baselineCurrent = !$current && $pack->isFree(); ?>
<article class="fx-pack <?= $pack->isFeatured() ? 'is-featured' : '' ?> <?= ($isCurrent || $baselineCurrent) ? 'is-current' : '' ?>" style="--accent:<?= h($pack->getAccent()) ?>">
<?php if ($pack->isFeatured()): ?><span class="fx-ribbon"><i class="fa-solid fa-fire"></i> Most popular</span><?php endif; ?>
<div class="fx-pack-head"><span class="fx-pack-icon"><i class="fa-solid <?= h($pack->getIcon()) ?>"></i></span><div><h2><?= h($pack->getName()) ?></h2><p><?= h($pack->getTagline()) ?></p></div></div>
<div class="fx-price">
<?php if ($pack->isFree()): ?><strong>Free</strong><small>for every member</small>
<?php else: ?>
<?php if ($q['percent'] > 0): ?><s><?= h(money($pack->getPriceMonthly(), false)) ?></s><?php endif; ?>
<strong><?= h(money($q['perMonth'], false)) ?></strong><small>TND / month</small>
<?php endif; ?>
</div>
<?php if (!$pack->isFree()): ?><p class="fx-billing">Billed <?= h(money($q['total'])) ?> for <?= h(PackService::durationLabel($months)) ?><?php if ($q['discount'] > 0): ?> · <b>you save <?= h(money($q['discount'])) ?></b><?php endif; ?></p><?php else: ?><p class="fx-billing">No card needed</p><?php endif; ?>
<ul class="fx-benefits">
<?php foreach ($pack->benefitLines() as $line): ?><li><i class="fa-solid fa-check"></i><?= h($line) ?></li><?php endforeach; ?>
<?php foreach ($pack->perkLines() as $line): ?><li class="fx-perk"><i class="fa-solid fa-star"></i><?= h($line) ?></li><?php endforeach; ?>
</ul>
<?php if ($isCurrent || $baselineCurrent): ?><span class="fx-btn fx-btn-current"><i class="fa-solid fa-circle-check"></i> Your current pack</span>
<?php elseif ($pack->isFree()): ?><span class="fx-btn fx-btn-current">Included with your account</span>
<?php elseif (!$authed): ?><a class="fx-btn fx-btn-accent" href="index.php?page=login">Sign in to choose</a>
<?php elseif ($current && $pack->getTierRank() < $current->getPackRank()): ?><span class="fx-btn fx-btn-current">Below your current pack</span>
<?php else: ?><a class="fx-btn fx-btn-accent" href="index.php?page=premium-checkout&amp;pack=<?= $pack->getId() ?>&amp;months=<?= $months ?>"><?= $current && $pack->getTierRank() > $current->getPackRank() ? 'Upgrade to ' : ($isCurrent ? 'Renew ' : 'Get ') ?><?= h($pack->getName()) ?></a>
<?php endif; ?>
</article>
<?php endforeach; ?>
</div>

<section class="fx-section">
<h2>Compare every benefit</h2>
<div class="fx-table-wrap"><table class="fx-compare"><thead><tr><th>Benefit</th><?php foreach ($packs as $p): ?><th style="--accent:<?= h($p->getAccent()) ?>"><i class="fa-solid <?= h($p->getIcon()) ?>"></i> <?= h($p->getName()) ?></th><?php endforeach; ?></tr></thead><tbody>
<tr><td>Price per month</td><?php foreach ($packs as $p): ?><td><?= $p->isFree() ? 'Free' : h(money($quotes[$p->getId()]['perMonth'])) ?></td><?php endforeach; ?></tr>
<tr><td>Taxis and private cars</td><?php foreach ($packs as $p): ?><td><?= $p->getRideDiscount() ? '−' . $p->getRideDiscount() . '%' : '—' ?></td><?php endforeach; ?></tr>
<tr><td>Hotels and experiences</td><?php foreach ($packs as $p): ?><td><?= $p->getHotelDiscount() ? '−' . $p->getHotelDiscount() . '%' : '—' ?></td><?php endforeach; ?></tr>
<tr><td>Wallet cashback</td><?php foreach ($packs as $p): ?><td><?= $p->getCashbackPercent() > 0 ? h(rtrim(rtrim(number_format($p->getCashbackPercent(), 1), '0'), '.')) . '%' : '—' ?></td><?php endforeach; ?></tr>
<tr><td>City Points</td><?php foreach ($packs as $p): ?><td><?= $p->getPointsMultiplier() ?>×</td><?php endforeach; ?></tr>
<tr><td>Saved cards</td><?php foreach ($packs as $p): ?><td><?= $p->getMaxCards() ?></td><?php endforeach; ?></tr>
<tr><td>Daily spending limit</td><?php foreach ($packs as $p): ?><td><?= h(number_format($p->getDailyLimit(), 0, '.', ' ')) ?> TND</td><?php endforeach; ?></tr>
<tr><td>Wallet top-up limit</td><?php foreach ($packs as $p): ?><td><?= h(number_format($p->getTopupLimit(), 0, '.', ' ')) ?> TND</td><?php endforeach; ?></tr>
</tbody></table></div>
</section>

<section class="fx-section">
<h2>Pay for the whole city with one wallet</h2>
<div class="fx-tiles">
<?php foreach (ServiceCatalog::TYPES as $key => $t): ?>
<a class="fx-tile" href="index.php?page=pay&amp;type=<?= h($key) ?>"><i class="fa-solid <?= h($t[1]) ?>"></i><strong><?= h($t[0]) ?></strong><span><?= h($t[2]) ?></span></a>
<?php endforeach; ?>
</div>
</section>

<section class="fx-section fx-ladder-wrap">
<h2>Every payment makes the next one better</h2>
<p class="fx-lead">You earn City Points on each payment. Points raise your loyalty level, and each level adds extra cashback on top of your pack.</p>
<div class="fx-ladder">
<?php foreach (Loyalty::LEVELS as $lv): ?><div class="fx-level" style="--accent:<?= h($lv['color']) ?>"><i class="fa-solid <?= h($lv['icon']) ?>"></i><strong><?= h($lv['name']) ?></strong><span><?= number_format($lv['from'], 0, '.', ' ') ?>+ points</span><em><?= $lv['bonus'] > 0 ? '+' . rtrim(rtrim(number_format($lv['bonus'], 1), '0'), '.') . '% cashback' : 'Starting level' ?></em></div><?php endforeach; ?>
</div>
</section>

<section class="fx-section fx-faq">
<h2>Good to know</h2>
<details><summary>Can I upgrade in the middle of a pack?</summary><p>Yes. The unused part of your current pack is credited against the new one, so you never pay twice for the same days.</p></details>
<details><summary>What happens when I cancel?</summary><p>You keep every benefit until the end date you already paid for. The pack simply does not renew.</p></details>
<details><summary>Is my card safe?</summary><p>We only keep the brand, the last four digits and the expiry date of a saved card. The full number and the security code are never stored.</p></details>
<details><summary>When do I receive cashback?</summary><p>Cashback is credited to your City Wallet the moment a ride, stay or experience is paid, and you can spend it on anything in City Up.</p></details>
</section>
</div>
