<?php $isEdit = $mode === 'edit'; ?>
<div class="dashboard-heading"><div><h1><?= $isEdit ? 'Edit promo code' : 'New promo code' ?></h1><p>The discount is applied after the member's pack discount. Percentage codes are capped at 90%.</p></div><a class="review-link" href="index.php?page=promos-admin">&laquo; All codes</a></div>
<section class="panel review-admin-panel form-panel">
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<?php if ($isEdit && !empty($used)): ?><p class="auth-note"><i class="fa-solid fa-circle-info"></i> Used <?= (int) $used ?> time(s): the code itself cannot be renamed.</p><?php endif; ?>
<form method="post" class="admin-form" action="index.php?page=<?= $isEdit ? 'promo-edit&amp;id=' . (int) $editedId : 'promo-create' ?>" data-validate novalidate><?= csrfField() ?>
<?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $editedId ?>"><?php endif; ?>
<div class="two-cols">
<label>Code<input name="code" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_\-]{3,30}" data-label="Code" data-pattern-message="Code: 3 to 30 letters, digits, _ or -." value="<?= h($old['code']) ?>"></label>
<label>Label<input name="label" required minlength="3" maxlength="80" data-label="Label" value="<?= h($old['label']) ?>"></label>
</div>
<div class="two-cols">
<label>Discount type<select name="discount_type"><option value="percent" <?= $old['discount_type'] === 'percent' ? 'selected' : '' ?>>Percentage (%)</option><option value="fixed" <?= $old['discount_type'] === 'fixed' ? 'selected' : '' ?>>Fixed amount (TND)</option></select></label>
<label>Value<input type="number" name="value" min="0.001" max="1000" step="0.001" required data-label="Value" value="<?= h($old['value']) ?>"></label>
</div>
<div class="two-cols">
<label>Minimum order (TND)<input type="number" name="min_amount" min="0" max="10000" step="0.001" required data-label="Minimum order" value="<?= h($old['min_amount']) ?>"></label>
<label>Maximum uses <small>(0 = unlimited)</small><input type="number" name="max_uses" min="0" max="100000" step="1" required data-label="Maximum uses" value="<?= h($old['max_uses']) ?>"></label>
</div>
<label>Applies to<select name="applies_to"><?php foreach (PromoModel::SCOPES as $k => $v): ?><option value="<?= h($k) ?>" <?= $old['applies_to'] === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></label>
<div class="two-cols">
<label>Starts at <small>(optional)</small><input type="datetime-local" name="starts_at" data-label="Start" value="<?= h($old['starts_at']) ?>"></label>
<label>Ends at <small>(optional)</small><input type="datetime-local" name="ends_at" data-label="End" value="<?= h($old['ends_at']) ?>"></label>
</div>
<div class="fx-checks"><label class="fx-check"><input type="checkbox" name="is_active" value="1" <?= $old['is_active'] !== '' ? 'checked' : '' ?>> Active</label></div>
<div class="form-actions"><button class="review-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create code' ?></button><a class="review-link" href="index.php?page=promos-admin">Cancel</a></div>
</form></section>
