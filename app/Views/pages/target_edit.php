<div class="dashboard-heading"><div><h1>Modifier la destination</h1><p>Renommer ou changer la catégorie. Les avis existants sont conservés.</p></div><a class="review-link" href="index.php?page=moderation">&laquo; Retour à la modération</a></div>
<section class="panel review-admin-panel form-panel"><?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" class="admin-form" action="index.php?page=target-edit&amp;id=<?= $target->getId() ?>" data-validate novalidate><?= csrfField() ?><input type="hidden" name="id" value="<?= $target->getId() ?>">
<label>Nom<input name="name" required minlength="2" maxlength="90" data-label="Nom" value="<?= h($target->getName()) ?>"></label>
<label>Type<select name="type"><?php foreach (TargetModel::TYPES as $key => $label): ?><option value="<?= h($key) ?>" <?= $target->getType() === $key ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
<div class="form-actions"><button class="review-primary" type="submit">Enregistrer</button><a class="review-link" href="index.php?page=moderation">Annuler</a></div></form></section>
