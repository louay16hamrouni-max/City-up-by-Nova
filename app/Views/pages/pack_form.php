<?php $isEdit = $mode === 'edit'; ?>
<div class="dashboard-heading"><div><h1><?= $isEdit ? 'Edit pack' : 'New pack' ?></h1><p>Benefits are enforced at payment time for every member on this pack.</p></div><a class="review-link" href="index.php?page=packs-admin">&laquo; All packs</a></div>
<section class="panel review-admin-panel form-panel">
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<?php if ($isEdit && !empty($subscribers)): ?><p class="auth-note"><i class="fa-solid fa-circle-info"></i> <?= (int) $subscribers ?> member(s) currently use this pack. Changes apply to their next payments.</p><?php endif; ?>
<form method="post" class="admin-form" action="index.php?page=<?= $isEdit ? 'pack-edit&amp;id=' . (int) $editedId : 'pack-create' ?>" data-validate novalidate><?= csrfField() ?>
<?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $editedId ?>"><?php endif; ?>
<div class="two-cols">
<label>Name<input name="name" required minlength="2" maxlength="60" data-label="Name" value="<?= h($old['name']) ?>"></label>
<label>Code<input name="code" required minlength="2" maxlength="30" pattern="[a-z0-9_\-]{2,30}" data-label="Code" data-pattern-message="Code: lowercase letters, digits, _ or - (2 to 30 characters)." value="<?= h($old['code']) ?>"></label>
</div>
<label>Tagline<input name="tagline" maxlength="140" data-label="Tagline" value="<?= h($old['tagline']) ?>"></label>
<div class="two-cols">
<label>Tier rank (1 = lowest)<input type="number" name="tier_rank" min="1" max="10" step="1" required data-label="Tier rank" value="<?= h($old['tier_rank']) ?>"></label>
<label>Price per month (TND)<input type="number" name="price_monthly" min="0" max="1000" step="0.001" required data-label="Price" value="<?= h($old['price_monthly']) ?>"></label>
</div>
<div class="two-cols">
<label>Taxi and car discount (%)<input type="number" name="ride_discount_percent" min="0" max="50" step="1" required data-label="Ride discount" value="<?= h($old['ride_discount_percent']) ?>"></label>
<label>Hotel and booking discount (%)<input type="number" name="hotel_discount_percent" min="0" max="50" step="1" required data-label="Hotel discount" value="<?= h($old['hotel_discount_percent']) ?>"></label>
</div>
<div class="two-cols">
<label>Wallet cashback (%)<input type="number" name="cashback_percent" min="0" max="20" step="0.1" required data-label="Cashback" value="<?= h($old['cashback_percent']) ?>"></label>
<label>City Points multiplier<input type="number" name="points_multiplier" min="1" max="10" step="1" required data-label="Points multiplier" value="<?= h($old['points_multiplier']) ?>"></label>
</div>
<div class="two-cols">
<label>Saved cards allowed<input type="number" name="max_cards" min="1" max="10" step="1" required data-label="Saved cards" value="<?= h($old['max_cards']) ?>"></label>
<label>Wallet top-up limit (TND)<input type="number" name="topup_limit" min="10" max="10000" step="0.001" required data-label="Top-up limit" value="<?= h($old['topup_limit']) ?>"></label>
</div>
<div class="two-cols">
<label>Daily spending limit (TND)<input type="number" name="daily_limit" min="50" max="20000" step="0.001" required data-label="Daily spending limit" value="<?= h($old['daily_limit']) ?>"></label>
<p class="fx-small fx-field-help"><i class="fa-solid fa-shield-halved"></i> Payments above this total in one day are blocked by the fraud guard.</p>
</div>
<label>Extra perks <small>(one per line, shown on the pricing page)</small><textarea name="perks" rows="4" maxlength="800" data-label="Perks" data-counter><?= h($old['perks']) ?></textarea></label>
<div class="two-cols">
<label>Accent colour<input type="color" name="accent" value="<?= h($old['accent']) ?>"></label>
<label>Icon<select name="icon"><?php foreach (SubscriptionPackModel::ICONS as $i): ?><option value="<?= h($i) ?>" <?= $old['icon'] === $i ? 'selected' : '' ?>><?= h(substr($i, 3)) ?></option><?php endforeach; ?></select></label>
</div>
<div class="fx-checks"><label class="fx-check"><input type="checkbox" name="is_featured" value="1" <?= $old['is_featured'] !== '' ? 'checked' : '' ?>> Highlight as "Most popular" <small>(only one pack at a time)</small></label>
<label class="fx-check"><input type="checkbox" name="is_active" value="1" <?= $old['is_active'] !== '' ? 'checked' : '' ?>> On sale</label></div>
<div class="form-actions"><button class="review-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create pack' ?></button><a class="review-link" href="index.php?page=packs-admin">Cancel</a></div>
</form></section>
