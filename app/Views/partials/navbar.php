<header class="site-header">
<a class="brand" href="index.php?page=home"><span class="brand-mark"><i class="fa-solid fa-location-dot"></i><small>▥▥▥</small></span><strong>City<span>Up</span></strong></a>
<nav aria-label="Main navigation" class="top-nav">
<a class="<?= $currentPage === 'home' ? 'active' : '' ?>" href="index.php?page=home">Home</a>
<a href="index.php?page=home#discover">Explore</a>
<a href="index.php?page=home#about">About</a>
<a class="<?= $currentPage === 'modules' ? 'active' : '' ?>" href="index.php?page=modules">Modules</a>
<a class="<?= $currentPage === 'reviews' ? 'active' : '' ?>" href="index.php?page=reviews">Reviews</a>
<?php if (AuthController::isAuthenticated()): ?>
<a class="<?= $currentPage === 'favorites' ? 'active' : '' ?>" href="index.php?page=favorites">Favorites</a>
<a href="index.php?page=suggestions">Suggestions</a>
<a class="<?= $currentPage === 'account' ? 'active' : '' ?>" href="index.php?page=account">My Account</a>
<?php endif; ?>
<?php if (canAccessBackOffice()): ?><a class="nav-backoffice" href="index.php?page=dashboard"><i class="fa-solid fa-lock"></i> Back Office</a><?php endif; ?>
</nav>
<div class="header-actions">
<button aria-label="Search" class="icon-button" data-focus="#main-search" type="button"><i class="fa-solid fa-magnifying-glass"></i></button>
<?php if (AuthController::isAuthenticated()): ?>
<span class="nav-user" title="Signed in as <?= h($_SESSION['username'] ?? '') ?>"><i class="fa-regular fa-circle-user"></i> <?= h($_SESSION['username'] ?? '') ?><small class="role-chip role-<?= h(currentRole()) ?>"><?= h(currentRole()) ?></small></span>
<form class="inline-form" method="post" action="index.php?page=logout"><?= csrfField() ?><button class="btn btn-outline" type="submit">Log out</button></form>
<?php else: ?>
<a class="btn btn-outline" href="index.php?page=login">Sign In</a><a class="btn btn-primary" href="index.php?page=register">Sign Up</a>
<?php endif; ?>
</div>
<button aria-label="Toggle menu" class="mobile-menu" data-toggle=".top-nav" data-toggle-class="show" type="button"><i class="fa-solid fa-bars"></i></button>
</header>
