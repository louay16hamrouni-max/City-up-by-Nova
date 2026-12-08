<section class="cu-user-shell"><div class="cu-user-head"><span>USER &amp; PERSONALIZATION</span><h1>Edit favorite</h1><p>Rename the place or change its category.</p></div>
<?php $tab = 'favorites'; require __DIR__.'/../partials/user_tabs.php'; ?>
<div class="cu-user-card"><?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" action="index.php?page=favorite-edit&amp;id=<?= (int) $fav['id'] ?>" class="cu-user-form" data-validate novalidate><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $fav['id'] ?>">
<label>Name<input required name="place_name" minlength="2" maxlength="120" data-label="Name" value="<?= h($fav['place_name']) ?>"></label>
<label>Type<select name="place_type"><?php foreach ($types as $t): ?><option <?= $fav['place_type']===$t?'selected':'' ?>><?= h($t) ?></option><?php endforeach; ?></select></label>
<div class="form-actions"><button type="submit" class="btn btn-primary">Save</button><a class="btn btn-outline" href="index.php?page=favorites">Cancel</a></div></form></div></section>
