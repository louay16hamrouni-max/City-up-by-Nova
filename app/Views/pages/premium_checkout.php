<?php $tab = 'premium'; $q = $preview['quote']; $blocked = $preview['mode'] === 'blocked'; ?>
<section class="fx-hero fx-hero-slim"><div class="fx-hero-copy"><span class="fx-eyebrow"><i class="fa-solid fa-lock"></i> SECURE CHECKOUT</span><h1>Get <?= h($pack->getName()) ?></h1><p><?= h($pack->getTagline()) ?></p></div></section>
<div class="fx-container">
<?php require __DIR__ . '/../partials/finance_tabs.php'; ?>
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>

<?php if ($blocked): ?>
<div class="fx-panel"><p class="fx-warn"><i class="fa-solid fa-circle-info"></i> <?= h($preview['message']) ?></p><a class="fx-btn fx-btn-accent" style="--accent:#1667e8" href="index.php?page=premium">Back to packs</a></div>
<?php else: ?>
<div class="fx-checkout">
<aside class="fx-panel fx-summary" style="--accent:<?= h($pack->getAccent()) ?>">
<div class="fx-pack-head"><span class="fx-pack-icon"><i class="fa-solid <?= h($pack->getIcon()) ?>"></i></span><div><h2><?= h($pack->getName()) ?></h2><p><?= h(PackService::durationLabel($months)) ?></p></div></div>
<div class="fx-switch fx-switch-small" role="group" aria-label="Duration">
<?php foreach (PackService::DURATIONS as $m => $percent): ?><a class="<?= $months === $m ? 'on' : '' ?>" href="index.php?page=premium-checkout&amp;pack=<?= $pack->getId() ?>&amp;months=<?= $m ?>"><?= h(PackService::durationLabel($m)) ?><?php if ($percent > 0): ?><em>−<?= $percent ?>%</em><?php endif; ?></a><?php endforeach; ?>
</div>
<?php if ($preview['message'] !== ''): ?><p class="fx-note"><i class="fa-solid fa-circle-info"></i> <?= h($preview['message']) ?></p><?php endif; ?>
<dl class="fx-lines">
<div><dt><?= h(money($pack->getPriceMonthly())) ?> × <?= $months ?> month<?= $months > 1 ? 's' : '' ?></dt><dd><?= h(money($q['gross'])) ?></dd></div>
<?php if ($q['discount'] > 0): ?><div class="fx-save"><dt>Long-term saving (−<?= $q['percent'] ?>%)</dt><dd>−<?= h(money($q['discount'])) ?></dd></div><?php endif; ?>
<?php if ($preview['credit'] > 0): ?><div class="fx-save"><dt>Credit from your current pack</dt><dd>−<?= h(money($preview['credit'])) ?></dd></div><?php endif; ?>
<div class="fx-total"><dt>Total to pay</dt><dd><?= h(money($preview['amount'])) ?></dd></div>
</dl>
<?php $vat = (float) config('finance.vat.subscription', 0); if ($vat > 0): ?><p class="fx-small">Includes <?= h(rtrim(rtrim(number_format($vat, 1), '0'), '.')) ?>% VAT.</p><?php endif; ?>
<ul class="fx-benefits fx-benefits-compact">
<?php foreach (array_slice($pack->benefitLines(), 0, 5) as $line): ?><li><i class="fa-solid fa-check"></i><?= h($line) ?></li><?php endforeach; ?>
</ul>
<p class="fx-small"><i class="fa-solid fa-star"></i> You will earn about <b><?= (int) floor($preview['amount']) * $pack->getPointsMultiplier() ?> City Points</b> with this payment.</p>
</aside>

<form class="fx-panel fx-form" method="post" action="index.php?page=premium-checkout" data-validate novalidate><?= csrfField() ?>
<input type="hidden" name="pack" value="<?= $pack->getId() ?>"><input type="hidden" name="months" value="<?= $months ?>">
<h2>Payment</h2>
<?php if ($preview['amount'] > 0): ?>
<?php $promoPurpose = 'subscription'; require __DIR__ . '/../partials/pay_box.php'; ?>
<?php else: ?><p class="fx-note"><i class="fa-solid fa-gift"></i> Your current pack credit covers this order entirely: nothing to pay.</p><?php endif; ?>
<label class="fx-check"><input type="checkbox" name="auto_renew" value="1" <?= $autoRenew ? 'checked' : '' ?>> Renew automatically from my City Wallet when the pack ends <small>(you can switch this off at any time)</small></label>
<button class="fx-btn fx-btn-accent fx-btn-block" style="--accent:<?= h($pack->getAccent()) ?>" type="submit"><i class="fa-solid fa-lock"></i> Pay <?= h(money($preview['amount'])) ?></button>
<p class="fx-small fx-center">Payments are processed in a secure simulation environment for this project: no real money moves.</p>
</form>
</div>
<?php endif; ?>
</div>
