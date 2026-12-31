<!DOCTYPE html><html lang="en"><head><?php require __DIR__.'/partials/front_head.php'; ?></head>
<body class="front-page">
<?php require __DIR__.'/partials/loader.php'; ?>
<?php require __DIR__.'/partials/navbar.php'; ?>
<main id="main-content" tabindex="-1"><?php require __DIR__.'/partials/flash.php'; echo $content; ?></main>
<?php require __DIR__.'/partials/front_footer.php'; ?>
<?php require __DIR__.'/partials/front_scripts.php'; ?>
<?php require __DIR__.'/partials/palette.php'; ?>
</body></html>
