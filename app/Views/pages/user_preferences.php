<section class="cu-user-shell"><div class="cu-user-head"><span>USER &amp; PERSONALIZATION</span><h1>My preferences</h1><p>Select what you like to discover in your city.</p></div>
<?php $tab = 'preferences'; require __DIR__.'/../partials/user_tabs.php'; ?>
<div class="cu-user-card"><?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" class="cu-user-form" data-validate novalidate><?= csrfField() ?>
<label>Preferred city<input required name="city" maxlength="100" data-label="City" value="<?= h($pref['city']) ?>"></label>
<label>Language<select name="language"><option value="en" <?= $pref['language']==='en'?'selected':'' ?>>English</option><option value="fr" <?= $pref['language']==='fr'?'selected':'' ?>>Français</option><option value="ar" <?= $pref['language']==='ar'?'selected':'' ?>>العربية</option></select></label>
<h2>Interests</h2><div class="cu-user-checks"><?php foreach ($categories as $category): ?><label><input type="checkbox" name="categories[]" value="<?= h($category) ?>" <?= in_array($category, $selected, true) ? 'checked' : '' ?>> <?= h($category) ?></label><?php endforeach; ?></div>
<button class="btn btn-primary" type="submit">Save preferences</button></form></div></section>
