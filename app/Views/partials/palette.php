<?php
// Command palette (Ctrl+K or "/"): quick navigation limited to what the current role may open.
$cuLinks = [
    ['Home', 'home', 'fa-house', 'Discover'], ['Businesses', 'businesses', 'fa-store', 'Discover'], ['Events', 'events', 'fa-calendar-days', 'Discover'],
    ['Activities', 'activities', 'fa-person-running', 'Discover'], ['Reviews', 'reviews', 'fa-star', 'Discover'], ['Urban mobility', 'mobility', 'fa-bus', 'Discover'],
    ['Smart Hub', 'cityhub', 'fa-wand-magic-sparkles', 'Discover'], ['Premium', 'premium', 'fa-crown', 'Discover'],
];
if (AuthController::isAuthenticated()) {
    array_push($cuLinks, ['My bookings', 'my-reservations', 'fa-ticket', 'My space'], ['Wallet', 'wallet', 'fa-wallet', 'My space'], ['My subscription', 'my-subscription', 'fa-id-badge', 'My space'],
        ['My account', 'account', 'fa-circle-user', 'My space'], ['Favourites', 'favorites', 'fa-heart', 'My space'], ['Payments history', 'payments', 'fa-credit-card', 'My space']);
}
if (function_exists('canAccessBackOffice') && canAccessBackOffice()) {
    array_push($cuLinks, ['Back Office dashboard', 'dashboard', 'fa-gauge', 'Administration'], ['Moderation', 'moderation', 'fa-shield-halved', 'Administration'], ['Events admin', 'events-admin', 'fa-calendar-check', 'Administration']);
}
if (hasRole('admin')) {
    array_push($cuLinks, ['Users', 'users-admin', 'fa-users', 'Administration'], ['Activity log', 'audit-log', 'fa-clipboard-list', 'Administration'], ['Payments admin', 'payments-admin', 'fa-credit-card', 'Administration']);
}
?>
<div class="cu-palette" id="cuPalette" role="dialog" aria-modal="true" aria-label="Quick search" hidden>
  <div class="cu-palette-box">
    <div class="cu-palette-input"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input id="cuPaletteInput" type="search" autocomplete="off" placeholder="Jump to a page or search the city…" aria-label="Quick search"><kbd>Esc</kbd></div>
    <ul class="cu-palette-list" id="cuPaletteList" role="listbox">
      <?php foreach ($cuLinks as [$label, $page, $icon, $group]): ?><li role="option"><a href="index.php?page=<?= h($page) ?>" data-group="<?= h($group) ?>"><i class="fa-solid <?= h($icon) ?>" aria-hidden="true"></i><span><?= h($label) ?></span><small><?= h($group) ?></small></a></li><?php endforeach; ?>
    </ul>
    <a class="cu-palette-search" id="cuPaletteSearch" href="index.php?page=cityhub" hidden><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i><span>Search the whole city for “<b id="cuPaletteTerm"></b>”</span><kbd>Enter</kbd></a>
    <p class="cu-palette-foot"><kbd>↑</kbd><kbd>↓</kbd> navigate · <kbd>Enter</kbd> open · <kbd>Ctrl</kbd>+<kbd>K</kbd> toggle</p>
  </div>
</div>
