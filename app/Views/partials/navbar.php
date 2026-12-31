<header class="site-header <?= AuthController::isAuthenticated() ? 'signed-in-header' : '' ?>">
<a class="brand" href="index.php?page=home"><span class="brand-mark"><i class="fa-solid fa-location-dot"></i><small>▥▥▥</small></span><strong>City<span>Up</span></strong></a>
<nav aria-label="Main navigation" class="top-nav">
<a class="<?= $currentPage === 'home' ? 'active' : '' ?>" href="index.php?page=home">Home</a>
<a href="index.php?page=home#discover">Explore</a>
<a class="<?= $currentPage === 'cityhub' ? 'active' : '' ?>" href="index.php?page=cityhub">Smart Hub</a>
<?php if (hasRole('admin')): ?><a class="<?= $currentPage === 'modules' ? 'active' : '' ?>" href="index.php?page=modules">Modules</a><?php endif; ?>
<a class="nav-premium <?= in_array($currentPage, ['premium', 'wallet', 'pay'], true) ? 'active' : '' ?>" href="index.php?page=premium"><i class="fa-solid fa-crown"></i> Premium</a>

<?php if (AuthController::isAuthenticated()): ?><a class="nav-bookings <?= $currentPage === 'my-reservations' ? 'active' : '' ?>" href="index.php?page=my-reservations">My bookings</a><?php endif; ?>
<?php if (canAccessBackOffice()): ?><a class="nav-backoffice" href="index.php?page=dashboard"><i class="fa-solid fa-lock"></i> Back Office</a><?php endif; ?>
</nav>
<div class="header-actions">
<button class="hub-theme" data-city-theme type="button" aria-label="Toggle dark mode"><i class="fa-solid fa-moon"></i></button>
<?php if (AuthController::isAuthenticated()): ?>
<a class="nav-user nav-user-link" href="index.php?page=account" title="My Account"><?= ProfilePhoto::markup() ?> <span><?= h($_SESSION['username'] ?? '') ?></span></a>
<form class="inline-form" method="post" action="index.php?page=logout"><?= csrfField() ?><button class="btn btn-outline" type="submit">Log out</button></form>
<?php else: ?>
<a class="btn btn-outline" href="index.php?page=login">Sign In</a><a class="btn btn-primary" href="index.php?page=register">Sign Up</a>
<?php endif; ?>
</div>
<button aria-label="Toggle menu" class="mobile-menu" data-toggle=".top-nav" data-toggle-class="show" type="button"><i class="fa-solid fa-bars"></i></button>
</header>
