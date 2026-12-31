<?php
$allowWallet = $allowWallet ?? true;
$amount = (float) ($amount ?? 0);
$walletOk = $allowWallet && $wallet->canCover($amount) && $wallet->getBalance() > 0;
$src = $payerOld->source ?? ($walletOk ? 'wallet' : ($cards ? 'saved' : 'new'));
if (!$allowWallet && $src === 'wallet') {
    $src = $cards ? 'saved' : 'new';
}
if ($src === 'saved' && !$cards) {
    $src = 'new';
}
$selectedCard = $payerOld->methodId ?? 0;
?>
<?= idemField() ?>
<fieldset class="fx-paybox" data-paybox data-balance="<?= h(number_format($wallet->getBalance(), 3, '.', '')) ?>">
<legend>How would you like to pay?</legend>
<div class="fx-pay-options">
<?php if ($allowWallet): ?>
<label class="fx-pay-option <?= $src === 'wallet' ? 'on' : '' ?>"><input type="radio" name="pay_source" value="wallet" <?= $src === 'wallet' ? 'checked' : '' ?>>
<i class="fa-solid fa-wallet"></i><span><strong>City Wallet</strong><small>Balance <?= h(money($wallet->getBalance())) ?></small></span></label>
<?php endif; ?>
<?php if ($cards): ?>
<label class="fx-pay-option <?= $src === 'saved' ? 'on' : '' ?>"><input type="radio" name="pay_source" value="saved" <?= $src === 'saved' ? 'checked' : '' ?>>
<i class="fa-regular fa-credit-card"></i><span><strong>Saved card</strong><small><?= count($cards) ?> available</small></span></label>
<?php endif; ?>
<label class="fx-pay-option <?= $src === 'new' ? 'on' : '' ?>"><input type="radio" name="pay_source" value="new" <?= $src === 'new' ? 'checked' : '' ?>>
<i class="fa-solid fa-plus"></i><span><strong>New card</strong><small>Visa, Mastercard, Amex</small></span></label>
</div>

<?php if ($allowWallet): ?>
<div class="fx-pay-panel" data-panel="wallet" <?= $src === 'wallet' ? '' : 'hidden' ?>>
<p class="fx-note"><i class="fa-solid fa-bolt"></i> Instant payment from your City Wallet. Cashback and City Points are credited right away.</p>
<?php if (!$walletOk && $amount > 0): ?><p class="fx-warn"><i class="fa-solid fa-triangle-exclamation"></i> Your wallet balance does not cover this amount. <a href="index.php?page=wallet">Top up your wallet</a> or pay by card.</p><?php endif; ?>
</div>
<?php endif; ?>

<?php if ($cards): ?>
<div class="fx-pay-panel" data-panel="saved" <?= $src === 'saved' ? '' : 'hidden' ?>>
<div class="fx-fields">
<label class="fx-wide">Choose a card
<select name="method_id" data-label="Card" <?= $src === 'saved' ? '' : 'disabled' ?>>
<?php foreach ($cards as $c): ?><option value="<?= $c->getId() ?>" <?= ($selectedCard ? $selectedCard === $c->getId() : $c->isDefault()) ? 'selected' : '' ?> <?= $c->isExpired() ? 'disabled' : '' ?>><?= h($c->label()) ?> · exp. <?= h($c->expiryLabel()) ?><?= $c->isExpired() ? ' (expired)' : '' ?></option><?php endforeach; ?>
</select></label>
<label>Security code
<input name="saved_cvv" inputmode="numeric" maxlength="4" placeholder="CVV" required data-label="Security code" pattern="\d{3,4}" data-pattern-message="Security code must be 3 or 4 digits." <?= $src === 'saved' ? '' : 'disabled' ?>></label>
</div>
<p class="fx-note"><i class="fa-solid fa-lock"></i> For your safety we never store the security code.</p>
</div>
<?php endif; ?>

<div class="fx-pay-panel" data-panel="new" <?= $src === 'new' ? '' : 'hidden' ?>>
<?php
$cf = ['number' => $payerOld->number ?? '', 'holder' => $payerOld->holder ?? '', 'expiry' => $payerOld->expiry ?? '', 'disabled' => $src !== 'new'];
require __DIR__ . '/card_fields.php';
?>
<label class="fx-check"><input type="checkbox" name="save_card" value="1" <?= !empty($payerOld->save) ? 'checked' : '' ?> <?= $src === 'new' ? '' : 'disabled' ?>> Save this card for next time <small>(only the last four digits are kept)</small></label>
</div>
</fieldset>
<?php if (!empty($promoPurpose)): ?>
<div class="fx-promo" data-promo data-purpose="<?= h($promoPurpose) ?>" data-amount="<?= h(number_format($amount, 3, '.', '')) ?>">
<label>Promo code <small>(optional)</small>
<span class="fx-promo-row"><input name="promo" maxlength="30" autocomplete="off" spellcheck="false" placeholder="e.g. WELCOME10" pattern="[A-Za-z0-9_\-]{3,30}" data-label="Promo code" data-pattern-message="Promo code: 3 to 30 letters, digits, _ or -." value="<?= h($payerOld->promo ?? '') ?>"><button type="button" class="fx-btn fx-btn-ghost" data-promo-apply>Apply</button></span></label>
<p class="fx-promo-msg" data-promo-msg aria-live="polite"></p>
</div>
<?php endif; ?>
