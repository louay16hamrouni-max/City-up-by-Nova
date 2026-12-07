<?php $isEdit = $mode === 'edit'; ?>
<div class="dashboard-heading"><div><h1><?= $isEdit ? 'Edit user' : 'New user' ?></h1><p><?= $isEdit ? 'Leave the password empty to keep the current one.' : 'Create an account and choose its role.' ?></p></div><a class="review-link" href="index.php?page=users-admin">&laquo; All users</a></div>
<section class="panel review-admin-panel form-panel">
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<?php if ($isSelf): ?><p class="auth-note"><i class="fa-solid fa-circle-info"></i> This is your own account: your role and status cannot be changed here.</p><?php endif; ?>
<form method="post" class="admin-form" action="index.php?page=<?= $isEdit ? 'user-edit&amp;id=' . (int) $editedId : 'user-create' ?>" data-validate novalidate><?= csrfField() ?>
<?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $editedId ?>"><?php endif; ?>
<label>Username<input name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_\-]{3,50}" data-label="Username" data-pattern-message="Username: letters, digits, _ or - only (3 to 50 characters)." value="<?= h($old['username']) ?>"></label>
<label>Email<input type="email" name="email" required maxlength="150" data-label="Email" value="<?= h($old['email']) ?>"></label>
<div class="two-cols">
<label>Role<select name="role" <?= $isSelf ? 'disabled' : '' ?>><?php foreach (ROLES as $r): ?><option value="<?= h($r) ?>" <?= $old['role'] === $r ? 'selected' : '' ?>><?= h(ucfirst($r)) ?></option><?php endforeach; ?></select><?php if ($isSelf): ?><input type="hidden" name="role" value="<?= h($old['role']) ?>"><?php endif; ?></label>
<label>Status<select name="status" <?= $isSelf ? 'disabled' : '' ?>><option value="active" <?= $old['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="blocked" <?= $old['status'] === 'blocked' ? 'selected' : '' ?>>Blocked</option></select><?php if ($isSelf): ?><input type="hidden" name="status" value="<?= h($old['status']) ?>"><?php endif; ?></label>
</div>
<div class="role-help"><strong>user</strong>: front office only · <strong>moderator</strong>: front office + review moderation · <strong>admin</strong>: everything, including users.</div>
<label><?= $isEdit ? 'New password (optional)' : 'Password' ?> <small>(8+ characters, a letter and a digit)</small><input id="adm-pass" type="password" name="password" autocomplete="new-password" maxlength="72" <?= $isEdit ? '' : 'required' ?> minlength="8" data-label="Password" data-strong data-strength></label>
<label>Confirm password<input type="password" name="password_confirm" autocomplete="new-password" data-label="Confirmation" data-match="#adm-pass"></label>
<div class="form-actions"><button class="review-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create user' ?></button><a class="review-link" href="index.php?page=users-admin">Cancel</a></div></form></section>
