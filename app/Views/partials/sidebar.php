<?php $isAdmin = hasRole('admin'); ?>
<aside class="sidebar"><a class="brand admin-brand" href="index.php?page=home"><span class="brand-mark admin-pin"><i class="fa-solid fa-location-dot"></i><small>▥▥▥</small></span><strong>City<span>Up</span></strong></a><nav class="side-nav">
<a class="<?= $currentPage === 'dashboard' ? 'selected' : '' ?>" href="index.php?page=dashboard"><i class="fa-solid fa-house"></i>Dashboard</a>
<?php if ($isAdmin): ?>
<a href="index.php?page=cityhub-admin"><i class="fa-solid fa-chart-bar"></i>Global analytics</a>
<a class="<?= in_array($currentPage, ['users-admin'], true) ? 'selected' : '' ?>" href="index.php?page=users-admin"><i class="fa-solid fa-users"></i>Users</a>
<a class="<?= $currentPage === 'audit-log' ? 'selected' : '' ?>" href="index.php?page=audit-log"><i class="fa-solid fa-clipboard-list"></i>Activity log</a>
<?php endif; ?>
<a class="<?= $currentPage === 'moderation' ? 'selected' : '' ?>" href="index.php?page=moderation"><i class="fa-solid fa-star"></i> Reviews &amp; Moderation</a>
<a class="<?= in_array($currentPage, ['events-admin', 'activities-admin', 'reservations-admin'], true) ? 'selected' : '' ?>" href="index.php?page=events-admin"><i class="fa-solid fa-calendar-days"></i> Events &amp; Activities</a>
<div class="cu-side-section">CITY UP MODULES</div>
<a href="index.php?page=modules&amp;area=admin"><i class="fa-solid fa-layer-group"></i>All modules</a>
<a href="index.php?page=modules&amp;module=users&amp;area=admin"><i class="fa-solid fa-users"></i>User &amp; Personalization</a>
<?php if ($isAdmin): ?>
<div class="cu-side-section">FINANCE</div>
<a class="<?= $currentPage === 'packs-admin' ? 'selected' : '' ?>" href="index.php?page=packs-admin"><i class="fa-solid fa-crown"></i>Premium packs</a>
<a class="<?= $currentPage === 'subs-admin' ? 'selected' : '' ?>" href="index.php?page=subs-admin"><i class="fa-solid fa-id-badge"></i>Subscriptions</a>
<a class="<?= $currentPage === 'payments-admin' ? 'selected' : '' ?>" href="index.php?page=payments-admin"><i class="fa-solid fa-credit-card"></i>Payments</a>
<a class="<?= $currentPage === 'invoices-admin' ? 'selected' : '' ?>" href="index.php?page=invoices-admin"><i class="fa-solid fa-file-invoice"></i>Invoices</a>
<?php endif; ?>
<a href="index.php?page=<?= $isAdmin ? 'business-admin' : 'businesses' ?>"><i class="fa-solid fa-store"></i>Local Businesses &amp; Urban Services</a>
<a href="index.php?page=modules&amp;module=events&amp;area=admin"><i class="fa-solid fa-calendar-days"></i>Events &amp; Activities</a>
<a href="index.php?page=modules&amp;module=finance&amp;area=admin"><i class="fa-solid fa-wallet"></i>Premium Membership &amp; Finance</a>
<a href="index.php?page=modules&amp;module=reviews&amp;area=admin"><i class="fa-solid fa-star"></i>Reviews &amp; Ratings</a>
<a href="index.php?page=<?= $isAdmin ? 'mobility-admin' : 'mobility' ?>"><i class="fa-solid fa-bus"></i>Smart Mobility &amp; Transport</a>
</nav></aside>
