<?php $tab = 'cards'; ?>
<section class="fx-hero fx-hero-slim"><div class="fx-hero-copy"><span class="fx-eyebrow"><i class="fa-regular fa-credit-card"></i> PAYMENT METHODS</span><h1>Edit card</h1><p><?= h($card->label()) ?></p></div></section>
<div class="fx-container fx-narrow">
<?php require __DIR__ . '/../partials/finance_tabs.php'; ?>
<section class="fx-panel fx-form">
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" action="index.php?page=card-edit&amp;id=<?= $card->getId() ?>" data-validate novalidate><?= csrfField() ?><input type="hidden" name="id" value="<?= $card->getId() ?>">
<label>Card number<input value="•••• •••• •••• <?= h($card->getLast4()) ?>" disabled></label>
<label>Name on card<input name="card_holder" maxlength="80" required data-holder data-label="Cardholder name" value="<?= h($old['holder']) ?>"></label>
<label>Expiry (MM/YY)<input name="card_expiry" maxlength="5" inputmode="numeric" required data-expiry data-card-expiry data-label="Expiry date" value="<?= h($old['expiry']) ?>"></label>
<div class="fx-actions"><button class="fx-btn fx-btn-accent" style="--accent:#1667e8" type="submit">Save changes</button><a class="fx-btn fx-btn-outline" href="index.php?page=cards">Cancel</a></div>
</form>
</section>
</div>
