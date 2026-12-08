<?php
$tab = 'pay';
$f = static fn(string $k, string $d = ''): string => (string) ($form[$k] ?? $d);
$soon = date('Y-m-d\TH:i', strtotime('+1 hour'));
$minWhen = date('Y-m-d\TH:i');
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$pack = $myPack;
$disc = in_array($type, ['taxi', 'private_car'], true) ? $discounts['ride'] : $discounts['hotel'];
?>
<section class="fx-hero fx-hero-slim"><div class="fx-hero-copy"><span class="fx-eyebrow"><i class="fa-solid fa-bag-shopping"></i> PAY &amp; BOOK</span><h1>Move, stay and enjoy the city</h1><p>Book and pay in one step. Your <?= h($pack->getName()) ?> pack gives you <b><?= $disc ?>% off</b> this service<?= $pack->getCashbackPercent() > 0 ? ' plus cashback' : '' ?>.</p></div></section>
<div class="fx-container">
<?php require __DIR__ . '/../partials/finance_tabs.php'; ?>
<div class="fx-tiles fx-tiles-tabs">
<?php foreach (ServiceCatalog::TYPES as $key => $t): ?><a class="fx-tile <?= $type === $key ? 'on' : '' ?>" href="index.php?page=pay&amp;type=<?= h($key) ?>"><i class="fa-solid <?= h($t[1]) ?>"></i><strong><?= h($t[0]) ?></strong></a><?php endforeach; ?>
</div>
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>

<form class="fx-checkout" method="post" action="index.php?page=pay-submit" data-validate novalidate data-quote data-type="<?= h($type) ?>" data-discount="<?= $disc ?>" data-cashback="<?= h((string) ($pack->getCashbackPercent() + Loyalty::forPoints($wallet->getPoints())['bonus'])) ?>" data-points="<?= $pack->getPointsMultiplier() ?>"><?= csrfField() ?>
<input type="hidden" name="type" value="<?= h($type) ?>">
<div class="fx-panel fx-form">
<h2><?= h(ServiceCatalog::TYPES[$type][0]) ?></h2><label>Coupon (optional)<input name="coupon" maxlength="30" value="<?= h($f('coupon')) ?>" placeholder="CITYUP10"></label><small>Demo code: CITYUP10 — additional 10 percentage points off.</small>

<?php if ($type === 'taxi'): ?>
<fieldset class="fx-options"><legend>Taxi category</legend>
<?php foreach (ServiceCatalog::TAXIS as $key => $c): ?><label class="fx-option"><input type="radio" name="category" value="<?= h($key) ?>" data-base="<?= $c[2] ?>" data-rate="<?= $c[3] ?>" required data-label="Category" data-required-message="Please choose a taxi category." <?= $f('category', 'standard') === $key ? 'checked' : '' ?>><i class="fa-solid <?= h($c[1]) ?>"></i><span><strong><?= h($c[0]) ?></strong><small><?= h($c[4]) ?></small><em><?= h(money($c[2], false)) ?> + <?= h(money($c[3], false)) ?>/km</em></span></label><?php endforeach; ?>
</fieldset>
<div class="fx-chips" aria-label="Popular routes"><?php foreach (ServiceCatalog::ROUTES as $r): ?><button type="button" data-route-from="<?= h($r[1]) ?>" data-route-to="<?= h($r[2]) ?>" data-route-km="<?= $r[3] ?>"><?= h($r[0]) ?></button><?php endforeach; ?></div>
<div class="fx-fields">
<label>Pick-up point<input name="from" maxlength="80" required minlength="3" data-label="Pick-up point" value="<?= h($f('from')) ?>"></label>
<label>Destination<input name="to" maxlength="80" required minlength="3" data-label="Destination" value="<?= h($f('to')) ?>"></label>
<label>Distance (km)<input type="number" name="km" min="1" max="300" step="0.1" required data-label="Distance" data-qty value="<?= h($f('km')) ?>"></label>
<label>Pick-up time<input type="datetime-local" name="when" min="<?= $minWhen ?>" required data-label="Pick-up time" value="<?= h($f('when', $soon)) ?>"></label>
</div>

<?php elseif ($type === 'private_car'): ?>
<fieldset class="fx-options"><legend>Car category</legend>
<?php foreach (ServiceCatalog::CARS as $key => $c): ?><label class="fx-option"><input type="radio" name="category" value="<?= h($key) ?>" data-hour="<?= $c[2] ?>" required data-label="Category" data-required-message="Please choose a car category." <?= $f('category', 'sedan') === $key ? 'checked' : '' ?>><i class="fa-solid <?= h($c[1]) ?>"></i><span><strong><?= h($c[0]) ?></strong><small><?= h($c[3]) ?></small><em><?= h(money($c[2], false)) ?> TND / hour</em></span></label><?php endforeach; ?>
</fieldset>
<div class="fx-fields">
<label class="fx-wide">Pick-up address<input name="from" maxlength="80" required minlength="3" data-label="Pick-up address" value="<?= h($f('from')) ?>"></label>
<label>Date and time<input type="datetime-local" name="when" min="<?= $minWhen ?>" required data-label="Date and time" value="<?= h($f('when', $soon)) ?>"></label>
<label>Hours (2 to 12)<input type="number" name="hours" min="2" max="12" step="1" required data-label="Hours" data-qty value="<?= h($f('hours', '2')) ?>"></label>
</div>

<?php elseif ($type === 'hotel'): ?>
<fieldset class="fx-options"><legend>Hotel</legend>
<?php foreach (ServiceCatalog::HOTELS as $key => $hq): ?><label class="fx-option"><input type="radio" name="item" value="<?= h($key) ?>" data-night="<?= $hq[3] ?>" required data-label="Hotel" data-required-message="Please choose a hotel." <?= $f('item') === $key ? 'checked' : '' ?>><i class="fa-solid fa-hotel"></i><span><strong><?= h($hq[0]) ?></strong><small><?= h($hq[1]) ?> · <?= str_repeat('★', $hq[2]) ?></small><em><?= h(money($hq[3], false)) ?> TND / night</em></span></label><?php endforeach; ?>
</fieldset>
<div class="fx-fields">
<label>Check-in<input type="date" name="checkin" min="<?= $today ?>" required data-label="Check-in" value="<?= h($f('checkin', $tomorrow)) ?>"></label>
<label>Check-out<input type="date" name="checkout" min="<?= $tomorrow ?>" required data-label="Check-out" value="<?= h($f('checkout', date('Y-m-d', strtotime('+3 days')))) ?>"></label>
<label>Guests (1 to 6)<input type="number" name="guests" min="1" max="6" step="1" required data-label="Guests" value="<?= h($f('guests', '2')) ?>"></label>
</div>

<?php else: ?>
<fieldset class="fx-options"><legend>Experience</legend>
<?php foreach (ServiceCatalog::EXPERIENCES as $key => $e): ?><label class="fx-option"><input type="radio" name="item" value="<?= h($key) ?>" data-person="<?= $e[3] ?>" required data-label="Experience" data-required-message="Please choose an experience." <?= $f('item') === $key ? 'checked' : '' ?>><i class="fa-solid <?= h($e[2]) ?>"></i><span><strong><?= h($e[0]) ?></strong><small><?= h($e[1]) ?></small><em><?= h(money($e[3], false)) ?> TND / person</em></span></label><?php endforeach; ?>
</fieldset>
<div class="fx-fields">
<label>Date<input type="date" name="date" min="<?= $today ?>" required data-label="Date" value="<?= h($f('date', $tomorrow)) ?>"></label>
<label>People (1 to 10)<input type="number" name="people" min="1" max="10" step="1" required data-label="People" data-qty value="<?= h($f('people', '2')) ?>"></label>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../partials/pay_box.php'; ?>
</div>

<aside class="fx-panel fx-summary fx-sticky">
<h2>Your price</h2>
<dl class="fx-lines">
<div><dt>Price</dt><dd data-out="subtotal">—</dd></div>
<div class="fx-save"><dt>Pack discount (−<?= $disc ?>%)</dt><dd data-out="discount">—</dd></div>
<div class="fx-total"><dt>Total</dt><dd data-out="total">—</dd></div>
</dl>
<ul class="fx-benefits fx-benefits-compact">
<li><i class="fa-solid fa-coins"></i> Cashback: <b data-out="cashback">—</b></li>
<li><i class="fa-solid fa-star"></i> City Points: <b data-out="points">—</b></li>
</ul>
<button class="fx-btn fx-btn-accent fx-btn-block" style="--accent:#1667e8" type="submit"><i class="fa-solid fa-lock"></i> Confirm and pay</button>
<p class="fx-small fx-center">The final price is recalculated securely on our server.</p>
</aside>
</form>
</div>
