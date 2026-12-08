<?php
$cf = $cf ?? [];
$cfNumber = (string) ($cf['number'] ?? '');
$cfHolder = (string) ($cf['holder'] ?? '');
$cfExpiry = (string) ($cf['expiry'] ?? '');
$cfOff = !empty($cf['disabled']) ? 'disabled' : '';
?>
<div class="fx-card-form" data-card-form>
<div class="fx-card" data-card-preview data-brand="card" aria-hidden="true">
<div class="fx-card-top"><span class="fx-chip"></span><i class="fa-regular fa-credit-card" data-brand-icon></i></div>
<div class="fx-card-number" data-preview-number>•••• •••• •••• ••••</div>
<div class="fx-card-bottom"><div><small>Card holder</small><span data-preview-holder>YOUR NAME</span></div><div><small>Expires</small><span data-preview-expiry>MM/YY</span></div></div>
</div>
<div class="fx-fields">
<label class="fx-wide">Card number
<span class="fx-input-icon"><i class="fa-regular fa-credit-card"></i><input name="card_number" inputmode="numeric" autocomplete="cc-number" maxlength="23" placeholder="1234 5678 9012 3456" required data-card-number data-luhn data-label="Card number" value="<?= h($cfNumber) ?>" <?= $cfOff ?>></span></label>
<label class="fx-wide">Name on card
<input name="card_holder" autocomplete="cc-name" maxlength="80" placeholder="As printed on the card" required data-card-holder data-label="Cardholder name" data-holder value="<?= h($cfHolder) ?>" <?= $cfOff ?>></label>
<label>Expiry (MM/YY)
<input name="card_expiry" inputmode="numeric" autocomplete="cc-exp" maxlength="5" placeholder="MM/YY" required data-card-expiry data-expiry data-label="Expiry date" value="<?= h($cfExpiry) ?>" <?= $cfOff ?>></label>
<?php if (empty($cf['no_cvv'])): ?>
<label>Security code
<input name="card_cvv" inputmode="numeric" autocomplete="cc-csc" maxlength="4" placeholder="CVV" required data-card-cvv data-label="Security code" pattern="\d{3,4}" data-pattern-message="Security code must be 3 or 4 digits." <?= $cfOff ?>></label>
<?php endif; ?>
</div>
</div>
