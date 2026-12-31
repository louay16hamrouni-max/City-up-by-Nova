<style>
/* Keep the profile hero video inside the banner, matching the Premium hero treatment. */
.cu-user-head.cu-user-video{position:relative!important;isolation:isolate;overflow:hidden;min-height:250px;background:#102c43!important;color:#fff;margin-bottom:24px;}
.cu-user-head.cu-user-video>video.cu-user-banner-video{position:absolute!important;inset:0!important;display:block;width:100%!important;height:100%!important;max-width:none!important;object-fit:cover;object-position:center 48%;z-index:0;pointer-events:none;}
.cu-user-head.cu-user-video>.cu-user-video-shade{position:absolute;inset:0;z-index:1;background:linear-gradient(90deg,rgba(5,24,42,.78) 0%,rgba(8,35,56,.56) 58%,rgba(8,35,56,.34) 100%);pointer-events:none;}
.cu-user-head.cu-user-video>span:not(.cu-user-video-shade),.cu-user-head.cu-user-video h1,.cu-user-head.cu-user-video p{position:relative;z-index:2;color:#f4faff!important;text-shadow:0 2px 10px rgba(0,0,0,.38);}
.cu-user-head.cu-user-video>span:not(.cu-user-video-shade){color:#a8f0ff!important;}
@media(max-width:650px){.cu-user-head.cu-user-video{min-height:220px;padding:25px!important}.cu-user-head.cu-user-video>video.cu-user-banner-video{object-position:center}.cu-user-head.cu-user-video>.cu-user-video-shade{background:rgba(5,24,42,.66)}}
@media(prefers-reduced-motion:reduce){.cu-user-head.cu-user-video>video.cu-user-banner-video{display:none}.cu-user-head.cu-user-video{background:linear-gradient(120deg,#063d79,#087eb0)!important}}
</style>
<section class="cu-user-shell"><div class="cu-user-head cu-user-video">
<video class="cu-user-banner-video" autoplay muted loop playsinline preload="metadata" aria-hidden="true" tabindex="-1"><source src="public/assets/videos/user-personalization-hero.mp4" type="video/mp4"></video>
<span class="cu-user-video-shade" aria-hidden="true"></span>
<span>USER &amp; PERSONALIZATION</span><h1>Welcome, <?= h($user->getUsername()) ?>!</h1><p>Manage your City Up account from one place.</p></div>
<?php $tab = 'account'; require __DIR__.'/../partials/user_tabs.php'; ?>
<div class="cu-user-card"><h2>Account information</h2><div class="cu-photo-preview"><?= ProfilePhoto::markup() ?></div>
<p><strong>Username:</strong> <?= h($user->getUsername()) ?></p>
<p><strong>Email:</strong> <?= h($user->getEmail()) ?></p>
<p><strong>Role:</strong> <span class="role-chip role-<?= h($user->getRole()) ?>"><?= h($user->getRole()) ?></span></p>
<p><strong>Member since:</strong> <?= h($user->getCreatedAt()) ?></p>
<p><strong>Last sign-in:</strong> <?= h($user->getLastLoginAt() ?: '—') ?></p>
<div class="stat-pills"><a href="index.php?page=favorites"><i class="fa-solid fa-heart"></i> <?= (int) $counts['favorites'] ?> favorite(s)</a><a href="index.php?page=reviews"><i class="fa-solid fa-star"></i> <?= (int) $counts['reviews'] ?> review(s)</a></div>
<div class="stat-pills"><a href="index.php?page=my-subscription"><i class="fa-solid fa-crown"></i> My plan</a><a href="index.php?page=wallet"><i class="fa-solid fa-wallet"></i> City Wallet</a><a href="index.php?page=payments"><i class="fa-solid fa-receipt"></i> Payments</a></div>
<div class="stat-pills"><a href="index.php?page=cityhub&amp;tab=notifications">Notifications</a><a href="index.php?page=cityhub&amp;tab=calendar">Calendar</a><a href="index.php?page=cityhub&amp;tab=rewards">Rewards</a><a href="index.php?page=cityhub&amp;tab=favorites">Smart favorites</a></div><div class="cu-user-actions"><a class="btn btn-primary" href="index.php?page=profile">Edit profile</a><?php if (in_array($user->getRole(), ['admin', 'moderator'], true)): ?><a class="btn btn-outline" href="index.php?page=dashboard">Open Back Office</a><?php endif; ?></div>
<form method="post" action="index.php?page=logout"><?= csrfField() ?><button type="submit" class="btn btn-outline">Log out</button></form></div></section>
