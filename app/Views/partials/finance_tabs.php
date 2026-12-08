<?php $tab = $tab ?? ''; $authed = AuthController::isAuthenticated(); ?>
<nav class="fx-tabs" aria-label="Premium and payments navigation">
<a class="<?= $tab === 'premium' ? 'on' : '' ?>" href="index.php?page=premium"><i class="fa-solid fa-crown"></i> Packs</a>
<?php if ($authed): ?>
<a class="<?= $tab === 'plan' ? 'on' : '' ?>" href="index.php?page=my-subscription"><i class="fa-solid fa-id-badge"></i> My plan</a>
<a class="<?= $tab === 'wallet' ? 'on' : '' ?>" href="index.php?page=wallet"><i class="fa-solid fa-wallet"></i> Wallet</a>
<a class="<?= $tab === 'cards' ? 'on' : '' ?>" href="index.php?page=cards"><i class="fa-regular fa-credit-card"></i> Cards</a>
<a class="<?= $tab === 'pay' ? 'on' : '' ?>" href="index.php?page=pay"><i class="fa-solid fa-bag-shopping"></i> Pay &amp; Book</a>
<a class="<?= $tab === 'payments' ? 'on' : '' ?>" href="index.php?page=payments"><i class="fa-solid fa-receipt"></i> Payments</a>
<?php endif; ?>
</nav>
