<section class="cu-user-shell"><div class="cu-user-head"><span>USER &amp; PERSONALIZATION</span><h1>Edit profile</h1><p>Update your City Up account, password or delete your account.</p></div>
<?php $tab = 'profile'; require __DIR__.'/../partials/user_tabs.php'; ?>
<div class="cu-user-card"><h2>Profile photo</h2><div class="cu-photo-preview"><?= ProfilePhoto::markup() ?></div>
<form method="post" enctype="multipart/form-data" class="cu-user-form"><?= csrfField() ?><input type="hidden" name="form" value="photo"><label>Choose your photo<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label><p>JPG, PNG or WebP — maximum 2 MB.</p><button class="btn btn-primary" type="submit">Save photo</button></form>
<?php if (ProfilePhoto::exists((int) $u['id'])): ?><form method="post" class="cu-photo-remove"><?= csrfField() ?><input type="hidden" name="form" value="photo-remove"><button class="btn btn-outline" type="submit">Remove photo</button></form><?php endif; ?></div>
<div class="cu-user-card"><h2>Identity</h2>
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" class="cu-user-form" data-validate novalidate><?= csrfField() ?><input type="hidden" name="form" value="identity">
<label>Username<input name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_\-]{3,50}" data-label="Username" data-pattern-message="Username: letters, digits, _ or - only (3 to 50 characters)." value="<?= h($u['username']) ?>"></label>
<label>Email<input type="email" name="email" required maxlength="150" data-label="Email" value="<?= h($u['email']) ?>"></label>
<button type="submit" class="btn btn-primary">Save changes</button></form></div>

<div class="cu-user-card"><h2>Change password</h2>
<?php foreach ($passwordErrors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" class="cu-user-form" data-validate novalidate><?= csrfField() ?><input type="hidden" name="form" value="password">
<label>Current password<input type="password" name="current_password" required autocomplete="current-password" data-label="Current password"></label>
<label>New password (8+ characters, a letter and a digit)<input id="np" type="password" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password" data-label="New password" data-strong data-strength></label>
<label>Confirm new password<input type="password" name="new_password_confirm" required autocomplete="new-password" data-label="Confirmation" data-match="#np"></label>
<button type="submit" class="btn btn-primary">Change password</button></form></div>

<div class="cu-user-card danger-zone"><h2><i class="fa-solid fa-triangle-exclamation"></i> Delete my account</h2>
<p>This permanently deletes your account, favorites, preferences and reviews. It cannot be undone.</p>
<form method="post" action="index.php?page=account-delete" class="cu-user-form" data-validate novalidate data-confirm="Delete your account permanently?"><?= csrfField() ?>
<label>Confirm with your password<input type="password" name="current_password" required autocomplete="current-password" data-label="Password"></label>
<button type="submit" class="btn btn-danger">Delete my account</button></form></div></section>
