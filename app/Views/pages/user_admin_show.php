<div class="dashboard-heading"><div><h1><?= h($user->getUsername()) ?></h1><p>User profile and activity.</p></div><div class="heading-actions"><a class="review-link" href="index.php?page=users-admin">&laquo; All users</a><a class="review-primary" href="index.php?page=user-edit&amp;id=<?= $user->getId() ?>"><i class="fa-solid fa-pen"></i> Edit</a></div></div>
<div class="detail-grid">
<section class="panel review-admin-panel"><h2>Account</h2><dl class="detail-list">
<dt>ID</dt><dd><?= $user->getId() ?></dd>
<dt>Username</dt><dd><?= h($user->getUsername()) ?></dd>
<dt>Email</dt><dd><?= h($user->getEmail()) ?></dd>
<dt>Role</dt><dd><span class="role-chip role-<?= h($user->getRole()) ?>"><?= h($user->getRole()) ?></span></dd>
<dt>Status</dt><dd><span class="review-status status-<?= $user->isBlocked() ? 'rejected' : 'approved' ?>"><?= h($user->getStatus()) ?></span></dd>
<dt>Registered</dt><dd><?= h($user->getCreatedAt()) ?></dd>
<dt>Last sign-in</dt><dd><?= h($user->getLastLoginAt() ?: '—') ?></dd></dl></section>
<section class="panel review-admin-panel"><h2>Personalization</h2><dl class="detail-list">
<dt>Preferred city</dt><dd><?= h($pref['city'] ?? '—') ?></dd>
<dt>Language</dt><dd><?= h($pref['language'] ?? '—') ?></dd>
<dt>Interests</dt><dd><?= h(($pref['categories'] ?? '') !== '' ? str_replace(',', ', ', $pref['categories']) : '—') ?></dd>
<dt>Favorites</dt><dd><?= (int) $favoriteCount ?></dd></dl></section></div>
<section class="panel review-admin-panel"><h2>Reviews written (<?= count($reviews) ?>)</h2><div class="review-table-wrap"><table class="review-table"><thead><tr><th>Destination</th><th>Rating</th><th>Comment</th><th>Status</th><th>Date</th></tr></thead><tbody>
<?php if (!$reviews): ?><tr><td colspan="5">This user has not written any review.</td></tr><?php endif; ?>
<?php foreach ($reviews as $r): ?><tr><td><?= h($r->getTargetName()) ?><br><small><?= h($r->getTargetTypeLabel()) ?></small></td><td class="review-stars"><?= starsHtml($r->getRating()) ?></td><td class="review-comment"><?= nl2br(h($r->getComment())) ?></td><td><span class="review-status status-<?= h($r->getStatus()) ?>"><?= h($r->getStatus()) ?></span></td><td><?= h(substr($r->getCreatedAt(), 0, 10)) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
