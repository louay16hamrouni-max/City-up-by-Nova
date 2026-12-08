<?php
$typeIcon = ['business' => 'fa-store', 'event' => 'fa-calendar-days', 'place' => 'fa-location-dot'];
$formTarget = $edit ? $edit->getTargetId() : (int) ($old['target_id'] ?? 0);
$formRating = $edit ? $edit->getRating() : (int) ($old['rating'] ?? 0);
$formComment = $old['comment'] ?? ($edit ? $edit->getComment() : '');
if ($old && $edit) { $formRating = (int) $old['rating']; }
$ratingHints = [1 => 'Très décevant', 2 => 'Décevant', 3 => 'Correct', 4 => 'Très bien', 5 => 'Excellent !'];
?>
<section class="review-hero"><div><span class="review-kicker">CITYUP COMMUNITY</span><h1>Avis &amp; Évaluations</h1>
<p>Découvrez les expériences des visiteurs, partagez votre avis et attribuez une note de 1 à 5 étoiles.</p></div><div class="hero-stars" aria-hidden="true"><span style="--i:0">★</span><span style="--i:1">★</span><span style="--i:2">★</span><span style="--i:3">★</span><span style="--i:4">★</span></div></section>
<div class="review-container">
<div class="review-columns">
<section class="review-panel"><h2><?= $edit ? 'Modifier mon avis' : 'Donner mon avis' ?></h2><p>Les avis sont examinés par la modération avant leur publication.</p>
<?php if (!AuthController::isAuthenticated()): ?>
<div class="review-empty"><p><i class="fa-solid fa-lock"></i> Connectez-vous pour publier un avis.</p><a class="review-primary" href="index.php?page=login">Se connecter</a> <a class="review-link" href="index.php?page=register">Créer un compte</a></div>
<?php else: ?>
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" action="index.php?page=review-save" class="review-form" data-validate novalidate><?= csrfField() ?><input type="hidden" name="id" value="<?= $edit ? $edit->getId() : 0 ?>">
<label>Commerce, événement ou lieu
<?php if ($edit): ?><input type="text" value="<?= h($edit->getTargetTypeLabel() . ' · ' . $edit->getTargetName()) ?>" disabled>
<?php else: ?><select name="target_id" required data-label="La destination"><option value="">— Choisir —</option><?php foreach ($targets as $t): ?><option value="<?= $t->getId() ?>" <?= $formTarget === $t->getId() ? 'selected' : '' ?>><?= h($t->getTypeLabel()) ?> · <?= h($t->getName()) ?></option><?php endforeach; ?></select><?php endif; ?></label>
<label>Auteur <input type="text" value="<?= h($_SESSION['username'] ?? '') ?>" disabled></label>
<fieldset class="star-picker" data-star-picker data-hints='<?= h(json_encode(array_values($ratingHints), JSON_UNESCAPED_UNICODE)) ?>'><legend>Votre note</legend>
<div class="star-row"><?php for ($n = 5; $n >= 1; $n--): ?><input type="radio" name="rating" id="rate<?= $n ?>" value="<?= $n ?>" <?= $formRating === $n ? 'checked' : '' ?> required data-label="La note" data-required-message="Choisissez une note de 1 à 5 étoiles."><label for="rate<?= $n ?>" title="<?= $n ?>/5 — <?= h($ratingHints[$n]) ?>"><span class="sr-only"><?= $n ?> étoile<?= $n > 1 ? 's' : '' ?></span>★</label><?php endfor; ?></div>
<output class="star-hint" data-star-hint><?= $formRating ? h($ratingHints[$formRating]) : 'Touchez les étoiles pour noter' ?></output></fieldset>
<label>Votre avis (10 à 1200 caractères) <textarea name="comment" rows="5" minlength="10" maxlength="1200" required data-label="Le commentaire" data-counter placeholder="Parlez-nous de votre expérience…"><?= h($formComment) ?></textarea></label>
<div class="review-buttons"><button class="review-primary" type="submit"><?= $edit ? 'Enregistrer les modifications' : 'Publier mon avis' ?></button><?php if ($edit): ?><a class="review-link" href="index.php?page=reviews">Annuler</a><?php endif; ?></div>
</form>
<?php endif; ?></section>

<section class="review-panel"><h2>Notes moyennes</h2><p>Calculées uniquement à partir des avis validés.</p>
<?php if ($ranking): ?><div class="top-rated"><strong><i class="fa-solid fa-trophy"></i> Mieux notés</strong><ol><?php foreach ($ranking as $r): ?><li><?= h($r['target']->getName()) ?> <span class="review-stars"><?= number_format($r['score'], 2) ?> ★</span></li><?php endforeach; ?></ol><small>Score pondéré : une seule note de 5★ ne dépasse pas une destination avec beaucoup d'avis.</small></div><?php endif; ?>
<?php foreach ($targets as $t): ?><div class="target-score"><div><strong><?= h($t->getName()) ?></strong><small><i class="fa-solid <?= h($typeIcon[$t->getType()] ?? 'fa-location-dot') ?>"></i> <?= h($t->getTypeLabel()) ?> · <?= $t->getReviewCount() ?> avis</small></div><div class="score-number"><?= starsHtml($t->getAverageRating()) ?><b><?= number_format($t->getAverageRating(), 1) ?></b></div></div><?php endforeach; ?>
<?php if (!$targets): ?><div class="review-empty">Aucune destination pour le moment.</div><?php endif; ?>
</section></div>

<section class="review-panel review-feed"><h2>Avis de la communauté</h2><p>Uniquement les avis approuvés par la modération.</p>
<form class="filter-bar" method="get" action="index.php"><input type="hidden" name="page" value="reviews">
<select name="t" aria-label="Destination"><option value="">Toutes les destinations</option><?php foreach ($targets as $t): ?><option value="<?= $t->getId() ?>" <?= $filterTarget === $t->getId() ? 'selected' : '' ?>><?= h($t->getName()) ?></option><?php endforeach; ?></select>
<select name="sort" aria-label="Tri"><option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Plus récents</option><option value="best" <?= $sort === 'best' ? 'selected' : '' ?>>Mieux notés</option><option value="worst" <?= $sort === 'worst' ? 'selected' : '' ?>>Moins bien notés</option></select>
<button class="review-primary" type="submit">Appliquer</button></form>
<div class="review-cards"><?php if (!$items): ?><div class="review-empty">Aucun avis publié pour le moment. Soyez le premier à donner votre avis !</div><?php endif; ?>
<?php foreach ($items as $r): ?><article class="review-card"><div class="review-card-top"><div><strong><?= h($r->getAuthorName()) ?></strong><small><?= h($r->getTargetTypeLabel()) ?> · <?= h($r->getTargetName()) ?></small></div><?= starsHtml($r->getRating()) ?></div><p><?= nl2br(h($r->getComment())) ?></p><small><?= h(substr($r->getCreatedAt(), 0, 10)) ?></small>
<?php if (AuthController::isAuthenticated() && $r->getUserId() !== (int) $_SESSION['user_id']): ?>
<?php if (in_array($r->getId(), $reported, true)): ?><small class="report-done"><i class="fa-solid fa-flag"></i> Signalé</small>
<?php else: ?><details class="report-box"><summary><i class="fa-solid fa-flag"></i> Signaler</summary>
<form method="post" action="index.php?page=review-report"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r->getId() ?>"><input type="hidden" name="return_t" value="<?= (int) $filterTarget ?>"><input type="hidden" name="return_sort" value="<?= h($sort) ?>"><input type="hidden" name="return_p" value="<?= (int) $pager['page'] ?>">
<select name="reason" aria-label="Motif"><?php foreach (ReviewModel::REPORT_REASONS as $key => $label): ?><option value="<?= h($key) ?>"><?= h($label) ?></option><?php endforeach; ?></select><button class="review-action" type="submit">Envoyer</button></form></details><?php endif; ?>
<?php endif; ?></article><?php endforeach; ?></div>
<?php require __DIR__ . '/../partials/pagination.php'; ?></section>

<?php if (AuthController::isAuthenticated()): ?>
<section class="review-panel review-feed"><h2>Mes avis</h2><p>Modifier un avis le remet en attente de modération.</p>
<?php if (!$mine): ?><div class="review-empty">Vous n'avez pas encore publié d'avis.</div><?php endif; ?>
<?php foreach ($mine as $r): ?><div class="my-review"><span><?= h($r->getTargetName()) ?> · <?= starsHtml($r->getRating()) ?> · <span class="review-status status-<?= h($r->getStatus()) ?>"><?= h($r->getStatus()) ?></span></span><span><a class="review-link" href="index.php?page=reviews&amp;edit=<?= $r->getId() ?>">Modifier</a>
<form method="post" action="index.php?page=review-delete" data-confirm="Supprimer cet avis ?"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r->getId() ?>"><button class="review-danger" type="submit">Supprimer</button></form></span></div><?php endforeach; ?></section>
<?php endif; ?></div>
