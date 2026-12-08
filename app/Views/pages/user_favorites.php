<section class="cu-user-shell"><div class="cu-user-head"><span>USER &amp; PERSONALIZATION</span><h1>My favorites</h1><p>Save places, businesses, events and activities that interest you.</p></div>
<?php $tab = 'favorites'; require __DIR__.'/../partials/user_tabs.php'; ?>
<div class="cu-user-card"><h2>Add a favorite</h2><?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" class="cu-favorite-form" data-validate novalidate><?= csrfField() ?><input type="hidden" name="action" value="add">
<label>Name<input required name="place_name" minlength="2" maxlength="120" placeholder="e.g. City Park" data-label="Name" value="<?= h($old['place_name']) ?>"></label>
<label>Type<select name="place_type"><?php foreach ($types as $t): ?><option <?= $old['place_type']===$t?'selected':'' ?>><?= h($t) ?></option><?php endforeach; ?></select></label>
<button type="submit" class="btn btn-primary">Add favorite</button></form></div>
<div class="cu-user-grid"><?php foreach ($favorites as $fav): ?><article class="cu-user-card"><span class="cu-pill"><?= h($fav['place_type']) ?></span><h2><?= h($fav['place_name']) ?></h2><small>Saved on <?= h($fav['created_at']) ?></small>
<div class="card-actions"><a class="btn btn-outline" href="index.php?page=favorite-edit&amp;id=<?= (int) $fav['id'] ?>">Edit</a>
<form method="post" data-confirm="Remove this favorite?"><?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $fav['id'] ?>"><button class="btn btn-outline" type="submit">Remove</button></form></div></article><?php endforeach; ?></div>
<?php if (!$favorites): ?><div class="cu-user-card">No favorites yet. Add your first one above!</div><?php endif; ?></section>
