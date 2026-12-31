<?php $tab = 'cards'; $limit = $myPack->getMaxCards(); $full = count($cards) >= $limit; ?>
<section class="fx-hero fx-hero-slim"><div class="fx-hero-copy"><span class="fx-eyebrow"><i class="fa-regular fa-credit-card"></i> PAYMENT METHODS</span><h1>Your saved cards</h1><p>Pay faster at checkout. We keep only the brand, the last four digits and the expiry date.</p></div></section>
<div class="fx-container">
<?php require __DIR__ . '/../partials/finance_tabs.php'; ?>
<div class="fx-grid-2 fx-top">
<section>
<h2 class="fx-h2"><?= count($cards) ?> of <?= $limit ?> cards <small>(<?= h($myPack->getName()) ?> pack)</small></h2>
<?php if (!$cards): ?><div class="fx-panel fx-empty"><i class="fa-regular fa-credit-card"></i><p>No card saved yet. Add your first card on the right.</p></div><?php endif; ?>
<div class="fx-cardlist">
<?php foreach ($cards as $c): ?>
<article class="fx-card fx-card-saved <?= $c->isExpired() ? 'is-expired' : '' ?>" data-brand="<?= h($c->getBrand()) ?>">
<div class="fx-card-top"><span class="fx-chip"></span><i class="fa-brands <?= h($c->brandIcon()) ?>"></i></div>
<div class="fx-card-number">•••• •••• •••• <?= h($c->getLast4()) ?></div>
<div class="fx-card-bottom"><div><small>Card holder</small><span><?= h($c->getHolderName()) ?></span></div><div><small>Expires</small><span><?= h($c->expiryLabel()) ?></span></div></div>
<div class="fx-card-tags"><?php if ($c->isDefault()): ?><span><i class="fa-solid fa-star"></i> Default</span><?php endif; ?><?php if ($c->isExpired()): ?><span class="fx-tag-bad">Expired</span><?php endif; ?></div>
<div class="fx-card-actions">
<?php if (!$c->isDefault() && !$c->isExpired()): ?><form method="post" action="index.php?page=card-default"><?= csrfField() ?><input type="hidden" name="id" value="<?= $c->getId() ?>"><button type="submit">Make default</button></form><?php endif; ?>
<a href="index.php?page=card-edit&amp;id=<?= $c->getId() ?>">Edit</a>
<form method="post" action="index.php?page=card-delete" data-confirm="Remove <?= h($c->label()) ?>?"><?= csrfField() ?><input type="hidden" name="id" value="<?= $c->getId() ?>"><button type="submit" class="fx-del">Delete</button></form>
</div>
</article>
<?php endforeach; ?>
</div>
</section>

<section class="fx-panel fx-form">
<h2>Add a card</h2>
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<?php if ($full): ?><p class="fx-warn"><i class="fa-solid fa-triangle-exclamation"></i> You reached the <?= $limit ?>-card limit of your <?= h($myPack->getName()) ?> pack. Remove a card or <a href="index.php?page=premium">upgrade your pack</a>.</p><?php endif; ?>
<form method="post" action="index.php?page=cards" data-validate novalidate><?= csrfField() ?>
<?php $cf = ['number' => $old['number'], 'holder' => $old['holder'], 'expiry' => $old['expiry'], 'disabled' => $full]; require __DIR__ . '/../partials/card_fields.php'; ?>
<label class="fx-check"><input type="checkbox" name="make_default" value="1" <?= $old['default'] === '1' ? 'checked' : '' ?> <?= $full ? 'disabled' : '' ?>> Use as my default card</label>
<button class="fx-btn fx-btn-accent fx-btn-block" style="--accent:#1667e8" type="submit" <?= $full ? 'disabled' : '' ?>><i class="fa-solid fa-lock"></i> Save card</button>
<p class="fx-small fx-center">The full number and security code are checked, then discarded.</p>
</form>
</section>
</div>
</div>
