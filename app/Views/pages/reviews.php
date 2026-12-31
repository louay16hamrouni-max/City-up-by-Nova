<?php
// Keep the Reviews screen styled even when this view is opened through a legacy route.
$reviewAssetBase = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/') . '/public';
?>
<link rel="stylesheet" href="<?= h($reviewAssetBase) ?>/style.css?v=reviews-video-20261227">
<link rel="stylesheet" href="<?= h($reviewAssetBase) ?>/reviews-advanced.css?v=reviews-video-20261227">
<style>
body.front-page{background:#101b2d!important;color:#e8eef7;font-family:Inter,Arial,sans-serif}
.front-page main{background:#101b2d!important;min-height:70vh}
.front-page .site-footer,.front-page footer{background:#101b2d;color:#aebed2}
/* Reviews hero background video: keep it clipped inside the existing banner. */
.review-hero{position:relative!important;isolation:isolate;overflow:hidden;background:#14243a!important;border-bottom:1px solid #31465f}
.review-hero-video{position:absolute!important;inset:0!important;display:block!important;width:100%!important;height:100%!important;max-width:none!important;object-fit:cover!important;object-position:center 48%;z-index:-2!important;pointer-events:none!important}
.review-hero-overlay{position:absolute!important;inset:0!important;background:linear-gradient(90deg,rgba(7,22,45,.84) 0%,rgba(12,37,69,.66) 55%,rgba(15,54,91,.48) 100%);z-index:-1!important;pointer-events:none!important}
.review-hero:before,.review-hero:after{z-index:0!important;opacity:.22}
.review-hero>.review-hero-copy,.review-hero>.review-hero-actions{position:relative!important;z-index:2!important}
@media(prefers-reduced-motion:reduce){.review-hero-video{display:none!important}}
.review-container{color:#e8eef7}
.review-panel{background:#1b2b40;border-color:#34485f;box-shadow:0 12px 30px rgba(0,0,0,.16)}
.review-panel h2,.review-panel strong,.review-panel label,.review-panel legend,.review-panel .photo-title{color:#edf4ff}
.review-panel>p,.review-panel small,.review-panel .vote-label,.review-panel .target-score small{color:#b7c5d8}
.review-form input,.review-form select,.review-form textarea,.filter-bar select{background:#132238!important;color:#edf4ff!important;border-color:#435a75!important}
.review-form input::placeholder,.review-form textarea::placeholder{color:#9aacc3}
.identity-choice,.star-picker{border:1px solid #40556f;border-radius:12px;padding:14px}
.identity-card,.review-empty,.rating-dist,.emoji-bar,.photo-drop,.review-card,.my-review{background:#22364d;border-color:#40556f;color:#e8eef7}
.review-card{border:1px solid #40556f}
.review-card p,.my-review{color:#e2eaf5}
.review-empty{color:#c5d2e2}
.dist-bar{background:#354b64}
.vote-btn,.review-action{background:#172940;color:#dce8f7;border-color:#40556f}
.official-reply{background:#19395b;border-left-color:#2b8cff}
.official-reply strong{color:#9bcaff}
.photo-drop{background:#1c3048}
.photo-title{color:#eaf2ff}
.rules-note{color:#bdcadd}
.review-status{background:#35465d;color:#e6edf7}
.review-hero-copy{min-width:0}.review-hero-actions{display:flex;align-items:center;gap:24px;flex-wrap:wrap}.review-back{display:inline-flex;align-items:center;gap:9px;padding:11px 17px;border:1px solid rgba(255,255,255,.35);border-radius:999px;color:#fff;background:rgba(8,24,48,.28);font-weight:750;text-decoration:none;white-space:nowrap;transition:background .15s,transform .15s}.review-back:hover{background:rgba(255,255,255,.16);transform:translateY(-1px)}.review-back:focus-visible{outline:3px solid #ffcf49;outline-offset:3px}
@media(max-width:850px){.review-hero{padding:38px 24px;align-items:flex-start;flex-direction:column}.review-container{margin-top:20px}.review-hero-actions{width:100%;justify-content:space-between}}
</style>
<link rel="stylesheet" href="<?= h($reviewAssetBase) ?>/dark-contrast.css?v=20261231-reviews-cards-fix-2">
<?php
$typeIcon = ['business' => 'fa-store', 'event' => 'fa-calendar-days', 'place' => 'fa-location-dot'];
$formTarget = $edit ? $edit->getTargetId() : (int) ($old['target_id'] ?? 0);
$formRating = $edit ? $edit->getRating() : (int) ($old['rating'] ?? 0);
$formComment = $old['comment'] ?? ($edit ? $edit->getComment() : '');
$formIdentity = $old['identity'] ?? ($edit && $edit->isAnonymous() ? 'anonymous' : 'name');
$myName = (string) ($_SESSION['username'] ?? '');
if ($old && $edit) { $formRating = (int) $old['rating']; }
$ratingHints = [1 => 'Très décevant', 2 => 'Décevant', 3 => 'Correct', 4 => 'Très bien', 5 => 'Excellent !'];
$trendInfo = ['up' => ['fa-arrow-trend-up', 'En hausse'], 'down' => ['fa-arrow-trend-down', 'En baisse'], 'stable' => ['fa-minus', 'Stable']];
$distTotal = array_sum($distribution);
$distMax = max(1, max($distribution));
?>
<section class="review-hero"><video class="review-hero-video" autoplay muted loop playsinline preload="metadata" aria-hidden="true"><source src="<?= h($reviewAssetBase) ?>/assets/videos/reviews-hero.mp4" type="video/mp4"></video><div class="review-hero-overlay" aria-hidden="true"></div><div class="review-hero-copy"><span class="review-kicker">CITYUP COMMUNITY</span><h1>Avis &amp; Évaluations</h1>
<p>Découvrez les expériences des visiteurs, partagez votre avis et attribuez une note de 1 à 5 étoiles.</p></div><div class="review-hero-actions"><a class="review-back" href="index.php?page=home" onclick="if (window.history.length > 1) { window.history.back(); return false; }"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Retour</a><div class="hero-stars" aria-hidden="true"><span style="--i:0">★</span><span style="--i:1">★</span><span style="--i:2">★</span><span style="--i:3">★</span><span style="--i:4">★</span></div></div></section>
<div class="review-container">
<div class="review-columns">
<section class="review-panel"><h2><?= $edit ? 'Modifier mon avis' : 'Donner mon avis' ?></h2><p>Votre avis est publié immédiatement. La modération peut le refuser ou le supprimer s'il ne respecte pas les règles.</p>
<?php if (!AuthController::isAuthenticated()): ?>
<div class="review-empty"><p><i class="fa-solid fa-lock"></i> Connectez-vous pour publier un avis.</p><a class="review-primary" href="index.php?page=login">Se connecter</a> <a class="review-link" href="index.php?page=register">Créer un compte</a></div>
<?php else: ?>
<?php if ($reputation): ?><div class="trust-box trust-<?= h($reputation['level']) ?>"><i class="fa-solid <?= $reputation['level'] === 'trusted' ? 'fa-shield-halved' : ($reputation['level'] === 'blocked' ? 'fa-ban' : 'fa-user-check') ?>"></i><div><strong><?= h(ReviewRules::levelLabel($reputation['level'])) ?> · score <?= (int) $reputation['score'] ?></strong><small><?= (int) $reputation['approved'] ?> approuvé(s) · <?= (int) $reputation['rejected'] ?> refusé(s) · <?= (int) $reputation['pending'] ?> en attente</small>
<small><?php if ($reputation['level'] === 'trusted'): ?>Merci pour vos contributions de qualité !<?php elseif ($reputation['level'] === 'blocked'): ?>Trop d'avis refusés : la publication de nouveaux avis est suspendue.<?php else: ?>Score : avis publié +1, avis refusé −<?= ReviewRules::REJECT_PENALTY ?>. À <?= ReviewRules::TRUSTED_SCORE ?> vous devenez contributeur fiable, à <?= ReviewRules::BLOCKED_SCORE ?> la publication est suspendue.<?php endif; ?></small></div></div><?php endif; ?>
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" action="index.php?page=review-save" class="review-form" enctype="multipart/form-data" data-validate data-lang="fr" novalidate><?= csrfField() ?><input type="hidden" name="id" value="<?= $edit ? $edit->getId() : 0 ?>">
<label>Commerce, événement ou lieu
<?php if ($edit): ?><input type="text" value="<?= h($edit->getTargetTypeLabel() . ' · ' . $edit->getTargetName()) ?>" disabled>
<?php else: ?><select name="target_id" required data-label="La destination"><option value="">— Choisir —</option><?php foreach ($targets as $t): ?><option value="<?= $t->getId() ?>" <?= $formTarget === $t->getId() ? 'selected' : '' ?>><?= h($t->getTypeLabel()) ?> · <?= h($t->getName()) ?></option><?php endforeach; ?></select><?php endif; ?></label>
<fieldset class="identity-choice"><legend>Publier mon avis</legend>
<label class="identity-option"><input type="radio" name="identity" value="name" <?= $formIdentity !== 'anonymous' ? 'checked' : '' ?> required data-label="Le mode de publication"><span class="identity-card"><i class="fa-solid fa-user-check"></i><b>Sous mon nom</b><small><?= h($myName) ?></small></span></label>
<label class="identity-option"><input type="radio" name="identity" value="anonymous" <?= $formIdentity === 'anonymous' ? 'checked' : '' ?>><span class="identity-card"><i class="fa-solid fa-user-secret"></i><b>En anonyme</b><small>Votre nom n'apparaît pas publiquement</small></span></label>
<small class="identity-note"><i class="fa-solid fa-lock"></i> L'équipe de modération peut toujours voir l'auteur (lutte contre les faux avis). Vous pouvez changer ce choix en modifiant votre avis.</small></fieldset>
<fieldset class="star-picker" data-star-picker data-hints='<?= h(json_encode(array_values($ratingHints), JSON_UNESCAPED_UNICODE)) ?>'><legend>Votre note</legend>
<div class="star-row"><?php for ($n = 5; $n >= 1; $n--): ?><input type="radio" name="rating" id="rate<?= $n ?>" value="<?= $n ?>" <?= $formRating === $n ? 'checked' : '' ?> required data-label="La note" data-required-message="Choisissez une note de 1 à 5 étoiles."><label for="rate<?= $n ?>" title="<?= $n ?>/5 — <?= h($ratingHints[$n]) ?>"><span class="sr-only"><?= $n ?> étoile<?= $n > 1 ? 's' : '' ?></span>★</label><?php endfor; ?></div>
<output class="star-hint" data-star-hint><?= $formRating ? h($ratingHints[$formRating]) : 'Touchez les étoiles pour noter' ?></output></fieldset>
<label for="review-comment">Votre avis (<?= ReviewRules::COMMENT_MIN ?> à <?= ReviewRules::COMMENT_MAX ?> caractères)</label>
<div class="emoji-bar" role="toolbar" aria-label="Ajouter un emoji" data-emoji-target="review-comment"><?php foreach (ReviewRules::EMOJIS as $emoji): ?><button type="button" class="emoji-btn" data-emoji="<?= h($emoji) ?>" aria-label="Ajouter <?= h($emoji) ?>"><?= h($emoji) ?></button><?php endforeach; ?><small class="emoji-count" data-emoji-count data-max="<?= ReviewRules::EMOJI_MAX ?>">0 / <?= ReviewRules::EMOJI_MAX ?> emojis</small></div>
<label class="comment-field"><textarea id="review-comment" name="comment" rows="5" minlength="<?= ReviewRules::COMMENT_MIN ?>" maxlength="<?= ReviewRules::COMMENT_MAX ?>" required data-label="Le commentaire" data-counter data-spam-check data-extra-check="cityupCommentCheck" placeholder="Parlez-nous de votre expérience…"><?= h($formComment) ?></textarea><small class="spam-hint" data-spam-hint hidden></small></label>
<div class="photo-field"><span class="photo-title"><i class="fa-solid fa-camera"></i> Photo (facultatif)</span>
<?php if ($edit && $edit->hasPhoto()): ?><div class="photo-current"><img src="<?= h($edit->getPhotoUrl()) ?>" alt="Photo actuelle de l'avis"><label class="photo-remove"><input type="checkbox" name="remove_photo" value="1"> Supprimer la photo actuelle</label></div><?php endif; ?>
<label class="photo-drop"><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-photo-input data-max-bytes="<?= ReviewRules::PHOTO_MAX_BYTES ?>" data-min-side="<?= ReviewRules::PHOTO_MIN_SIDE ?>"><span><i class="fa-solid fa-image"></i> <?= $edit && $edit->hasPhoto() ? 'Remplacer la photo' : 'Choisir une photo' ?></span><small>JPG, PNG ou WEBP · 2 Mo max · <?= ReviewRules::PHOTO_MIN_SIDE ?> px minimum</small></label>
<small class="field-error photo-error" data-photo-error role="alert"></small><img class="photo-preview" data-photo-preview alt="Aperçu de la photo" hidden></div>
<p class="rules-note"><i class="fa-solid fa-circle-info"></i> Maximum <?= ReviewRules::FLOOD_MAX ?> avis par <?= ReviewRules::FLOOD_HOURS ?> h. Les liens, les MAJUSCULES excessives et les mots interdits envoient l'avis en vérification avant publication. <?= ReviewRules::EMOJI_MAX ?> emojis maximum.</p>
<div class="review-buttons"><button class="review-primary" type="submit"><?= $edit ? 'Enregistrer les modifications' : 'Publier mon avis' ?></button><?php if ($edit): ?><a class="review-link" href="index.php?page=reviews">Annuler</a><?php endif; ?></div>
</form>
<?php endif; ?></section>

<section class="review-panel"><h2>Notes moyennes</h2><p>Calculées uniquement à partir des avis validés.</p>
<?php if ($ranking): ?><div class="top-rated"><strong><i class="fa-solid fa-trophy"></i> Mieux notés</strong><ol><?php foreach ($ranking as $r): ?><li><?= h($r['target']->getName()) ?> <span class="review-stars"><?= number_format($r['score'], 2) ?> ★</span></li><?php endforeach; ?></ol><small>Score pondéré : une seule note de 5★ ne dépasse pas une destination avec beaucoup d'avis.</small></div><?php endif; ?>
<?php foreach ($targets as $t): ?><div class="target-score"><div><strong><?= h($t->getName()) ?></strong><small><i class="fa-solid <?= h($typeIcon[$t->getType()] ?? 'fa-location-dot') ?>"></i> <?= h($t->getTypeLabel()) ?> · <?= $t->getReviewCount() ?> avis</small><?php $trend = $t->getTrend(); if (isset($trendInfo[$trend])): ?><span class="trend trend-<?= h($trend) ?>" title="Moyenne des <?= ReviewRules::TREND_DAYS ?> derniers jours : <?= number_format($t->getRecentAverage(), 1) ?> (<?= $t->getRecentCount() ?> avis)"><i class="fa-solid <?= h($trendInfo[$trend][0]) ?>"></i> <?= h($trendInfo[$trend][1]) ?></span><?php endif; ?></div><div class="score-number"><?= starsHtml($t->getAverageRating()) ?><b><?= number_format($t->getAverageRating(), 1) ?></b></div></div><?php endforeach; ?>
<?php if (!$targets): ?><div class="review-empty">Aucune destination pour le moment.</div><?php endif; ?>
</section></div>

<section class="review-panel review-feed"><h2>Avis de la communauté</h2><p>Les avis refusés ou signalés <?= ReviewModel::REPORT_THRESHOLD ?> fois sont masqués.</p>
<div class="rating-dist"><strong><i class="fa-solid fa-chart-column"></i> Répartition des notes<?= $filterTarget ? '' : ' (toutes destinations)' ?> · <?= $distTotal ?> avis</strong><?php foreach ($distribution as $star => $n): ?><div class="dist-row"><span><?= $star ?> ★</span><span class="dist-bar"><span style="width:<?= round($n / $distMax * 100) ?>%"></span></span><span><?= $n ?> <small>(<?= $distTotal ? round($n / $distTotal * 100) : 0 ?>%)</small></span></div><?php endforeach; ?></div>
<form class="filter-bar" method="get" action="index.php"><input type="hidden" name="page" value="reviews">
<select name="t" aria-label="Destination"><option value="">Toutes les destinations</option><?php foreach ($targets as $t): ?><option value="<?= $t->getId() ?>" <?= $filterTarget === $t->getId() ? 'selected' : '' ?>><?= h($t->getName()) ?></option><?php endforeach; ?></select>
<select name="sort" aria-label="Tri"><option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Plus récents</option><option value="best" <?= $sort === 'best' ? 'selected' : '' ?>>Mieux notés</option><option value="worst" <?= $sort === 'worst' ? 'selected' : '' ?>>Moins bien notés</option><option value="useful" <?= $sort === 'useful' ? 'selected' : '' ?>>Les plus utiles</option></select>
<button class="review-primary" type="submit">Appliquer</button></form>
<div class="review-cards"><?php if (!$items): ?><div class="review-empty">Aucun avis publié pour le moment. Soyez le premier à donner votre avis !</div><?php endif; ?>
<?php foreach ($items as $r): ?><article class="review-card"><div class="review-card-top"><div><strong><?= h($r->getPublicName()) ?></strong><?php if ($r->isAnonymous()): ?> <span class="anon-badge"><i class="fa-solid fa-user-secret"></i></span><?php elseif ($r->isTrustedAuthor()): ?> <span class="trusted-badge" title="Score de confiance <?= $r->getAuthorScore() ?>"><i class="fa-solid fa-shield-halved"></i> Contributeur fiable</span><?php endif; ?><small><?= h($r->getTargetTypeLabel()) ?> · <?= h($r->getTargetName()) ?></small></div><?= starsHtml($r->getRating()) ?></div><p><?= nl2br(h($r->getComment())) ?></p><?php if ($r->hasPhoto()): ?><a class="review-photo" href="<?= h($r->getPhotoUrl()) ?>" target="_blank" rel="noopener"><img src="<?= h($r->getPhotoUrl()) ?>" alt="Photo de <?= h($r->getPublicName()) ?> · <?= h($r->getTargetName()) ?>" loading="lazy"></a><?php endif; ?><small><?= h(substr($r->getCreatedAt(), 0, 10)) ?></small>
<?php if ($r->hasReply()): ?><div class="official-reply"><strong><i class="fa-solid fa-reply"></i> Réponse officielle CityUp<?= $r->getReplyAuthor() !== '' ? ' · ' . h($r->getReplyAuthor()) : '' ?></strong><p><?= nl2br(h($r->getReplyContent())) ?></p></div><?php endif; ?>
<div class="vote-bar"><span class="vote-label">Cet avis vous a été utile ?</span>
<?php if (AuthController::isAuthenticated() && $r->getUserId() !== (int) $_SESSION['user_id']): $myVote = $votes[$r->getId()] ?? 0; ?>
<?php foreach (['up' => [1, 'fa-thumbs-up', 'Utile', $r->getVotesUp()], 'down' => [-1, 'fa-thumbs-down', 'Pas utile', $r->getVotesDown()]] as $key => [$val, $icon, $label, $count]): ?><form method="post" action="index.php?page=review-vote"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r->getId() ?>"><input type="hidden" name="value" value="<?= $key ?>"><input type="hidden" name="return_t" value="<?= (int) $filterTarget ?>"><input type="hidden" name="return_sort" value="<?= h($sort) ?>"><input type="hidden" name="return_p" value="<?= (int) $pager['page'] ?>"><button class="vote-btn<?= $myVote === $val ? ' is-active' : '' ?>" type="submit" aria-pressed="<?= $myVote === $val ? 'true' : 'false' ?>"><i class="fa-<?= $myVote === $val ? 'solid' : 'regular' ?> <?= $icon ?>"></i> <?= $label ?> <b><?= $count ?></b></button></form><?php endforeach; ?>
<?php else: ?><span class="vote-count"><i class="fa-regular fa-thumbs-up"></i> <?= $r->getVotesUp() ?></span><span class="vote-count"><i class="fa-regular fa-thumbs-down"></i> <?= $r->getVotesDown() ?></span><?php endif; ?></div>
<?php if (AuthController::isAuthenticated() && $r->getUserId() !== (int) $_SESSION['user_id']): ?>
<?php if (in_array($r->getId(), $reported, true)): ?><small class="report-done"><i class="fa-solid fa-flag"></i> Signalé</small>
<?php else: ?><details class="report-box"><summary><i class="fa-solid fa-flag"></i> Signaler</summary>
<form method="post" action="index.php?page=review-report"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r->getId() ?>"><input type="hidden" name="return_t" value="<?= (int) $filterTarget ?>"><input type="hidden" name="return_sort" value="<?= h($sort) ?>"><input type="hidden" name="return_p" value="<?= (int) $pager['page'] ?>">
<select name="reason" aria-label="Motif"><?php foreach (ReviewModel::REPORT_REASONS as $key => $label): ?><option value="<?= h($key) ?>"><?= h($label) ?></option><?php endforeach; ?></select><button class="review-action" type="submit">Envoyer</button></form></details><?php endif; ?>
<?php endif; ?></article><?php endforeach; ?></div>
<?php require __DIR__ . '/../partials/pagination.php'; ?></section>

<?php if (AuthController::isAuthenticated()): ?>
<section class="review-panel review-feed"><h2>Mes avis</h2><p>Un avis modifié est republié immédiatement (sauf s'il avait été refusé ou masqué) : ses votes et la réponse officielle sont réinitialisés.</p>
<?php if (!$mine): ?><div class="review-empty">Vous n'avez pas encore publié d'avis.</div><?php endif; ?>
<?php foreach ($mine as $r): ?><div class="my-review"><span><?= h($r->getTargetName()) ?><?= $r->isAnonymous() ? ' <span class="anon-badge" title="Publié en anonyme"><i class="fa-solid fa-user-secret"></i> Anonyme</span>' : '' ?><?= $r->hasPhoto() ? ' <i class="fa-solid fa-camera" title="Avec photo"></i>' : '' ?> · <?= starsHtml($r->getRating()) ?> · <span class="review-status status-<?= h($r->getStatus()) ?>"><?= h($r->getStatus()) ?></span><?php if ($r->getFlagReasons() !== ''): ?> <span class="flag-badge" title="Filtre automatique"><i class="fa-solid fa-robot"></i> <?= h($r->getFlagReasons()) ?></span><?php endif; ?><?php if ($r->getStatus() === 'approved'): ?> · <i class="fa-regular fa-thumbs-up"></i> <?= $r->getVotesUp() ?><?php endif; ?></span><span><a class="review-link" href="index.php?page=reviews&amp;edit=<?= $r->getId() ?>">Modifier</a>
<form method="post" action="index.php?page=review-delete" data-confirm="Supprimer cet avis ?"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r->getId() ?>"><button class="review-danger" type="submit">Supprimer</button></form></span></div><?php endforeach; ?></section>
<?php endif; ?></div>
