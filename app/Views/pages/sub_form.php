<?php $isEdit = $mode === 'edit'; ?>
<div class="dashboard-heading"><div><h1><?= $isEdit ? 'Edit subscription' : 'Grant a pack' ?></h1><p><?= $isEdit ? 'Change the member, pack, status or end date.' : 'Offer a pack to a member without a payment (price paid: 0).' ?></p></div><a class="review-link" href="index.php?page=subs-admin">&laquo; All subscriptions</a></div>
<section class="panel review-admin-panel form-panel">
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" class="admin-form" action="index.php?page=<?= $isEdit ? 'sub-edit&amp;id=' . (int) $editedId : 'sub-create' ?>" data-validate novalidate><?= csrfField() ?>
<?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $editedId ?>"><?php endif; ?>
<label>Member<select name="user_id" required data-label="Member"><option value="">— Choose —</option><?php foreach ($members as $m): ?><option value="<?= (int) $m['id'] ?>" <?= (string) $old['user_id'] === (string) $m['id'] ? 'selected' : '' ?>><?= h($m['username']) ?> (<?= h($m['email']) ?>)</option><?php endforeach; ?></select></label>
<label>Pack<select name="pack_id" required data-label="Pack"><option value="">— Choose —</option><?php foreach ($packList as $p): ?><option value="<?= $p->getId() ?>" <?= (string) $old['pack_id'] === (string) $p->getId() ? 'selected' : '' ?>><?= h($p->getName()) ?><?= $p->isActive() ? '' : ' (archived)' ?></option><?php endforeach; ?></select></label>
<div class="two-cols">
<?php if ($isEdit): ?>
<label>Ends at<input type="datetime-local" name="ends_at" required data-label="End date" value="<?= h($old['ends_at']) ?>"></label>
<?php else: ?>
<label>Duration (months, 1 to 36)<input type="number" name="months" min="1" max="36" step="1" required data-label="Duration" value="<?= h($old['months']) ?>"></label>
<?php endif; ?>
<label>Status<select name="status"><?php foreach (UserSubscriptionModel::STATUSES as $s): ?><option value="<?= h($s) ?>" <?= $old['status'] === $s ? 'selected' : '' ?>><?= h(ucfirst($s)) ?></option><?php endforeach; ?></select></label>
</div>
<label class="fx-check"><input type="checkbox" name="auto_renew" value="1" <?= $old['auto_renew'] !== '' ? 'checked' : '' ?>> Renew automatically from the member's wallet</label>
<div class="role-help">A member can only have one running subscription. A running subscription must end in the future.</div>
<div class="form-actions"><button class="review-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Grant pack' ?></button><a class="review-link" href="index.php?page=subs-admin">Cancel</a></div>
</form></section>
