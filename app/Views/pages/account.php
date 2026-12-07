<section class="cu-user-shell"><div class="cu-user-head"><span>USER &amp; PERSONALIZATION</span><h1>Welcome, <?= h($user->getUsername()) ?>!</h1><p>Manage your City Up account from one place.</p></div>
<?php $tab = 'account'; require __DIR__.'/../partials/user_tabs.php'; ?>
<div class="cu-user-card"><h2>Account information</h2>
<p><strong>Username:</strong> <?= h($user->getUsername()) ?></p>
<p><strong>Email:</strong> <?= h($user->getEmail()) ?></p>
<p><strong>Role:</strong> <span class="role-chip role-<?= h($user->getRole()) ?>"><?= h($user->getRole()) ?></span></p>
<p><strong>Member since:</strong> <?= h($user->getCreatedAt()) ?></p>
<p><strong>Last sign-in:</strong> <?= h($user->getLastLoginAt() ?: '—') ?></p>
<div class="stat-pills"><a href="index.php?page=favorites"><i class="fa-solid fa-heart"></i> <?= (int) $counts['favorites'] ?> favorite(s)</a><a href="index.php?page=reviews"><i class="fa-solid fa-star"></i> <?= (int) $counts['reviews'] ?> review(s)</a></div>
<div class="cu-user-actions"><a class="btn btn-primary" href="index.php?page=profile">Edit profile</a><?php if (in_array($user->getRole(), ['admin', 'moderator'], true)): ?><a class="btn btn-outline" href="index.php?page=dashboard">Open Back Office</a><?php endif; ?></div>
<form method="post" action="index.php?page=logout"><?= csrfField() ?><button type="submit" class="btn btn-outline">Log out</button></form></div></section>
