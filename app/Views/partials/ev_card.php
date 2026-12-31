<?php /** @var EventModel $ev */
$left = $ev->getSeatsLeft();
$soldOut = $ev->getActivityCount() > 0 && $left === 0;
$almost = !$soldOut && $ev->getCapacity() > 0 && $ev->getFillRate() >= 80;
$ts = strtotime($ev->getStartsAt());
?>
<article class="ev-card <?= $ev->isPast() ? 'is-past' : '' ?>">
  <a class="ev-card-cover" href="index.php?page=event&amp;id=<?= $ev->getId() ?>" style="<?= h(evCoverStyle($ev)) ?>" aria-label="<?= h($ev->getTitle()) ?>">
    <?php if (!$ev->getCoverImage()): ?><i class="fa-solid <?= h($ev->getCategoryIcon()) ?> ev-card-glyph" aria-hidden="true"></i><?php endif; ?>
    <span class="ev-date"><b><?= date('d', $ts) ?></b><small><?= strtoupper(date('M', $ts)) ?></small></span>
    <span class="ev-chip"><i class="fa-solid <?= h($ev->getCategoryIcon()) ?>"></i> <?= h($ev->getCategoryLabel()) ?></span>
    <?php if ($ev->isLive()): ?><span class="ev-badge ev-badge-live"><i class="fa-solid fa-circle"></i> Live now</span>
    <?php elseif ($ev->isPast()): ?><span class="ev-badge">Ended</span>
    <?php elseif ($soldOut): ?><span class="ev-badge ev-badge-full">Sold out</span>
    <?php elseif ($almost): ?><span class="ev-badge ev-badge-warn">Almost full</span><?php endif; ?>
  </a>
  <?php if (AuthController::isAuthenticated()): ?>
  <form class="ev-heart-form" method="post" action="index.php?page=event-save"><?= csrfField() ?><input type="hidden" name="id" value="<?= $ev->getId() ?>">
    <button class="ev-heart <?= $ev->isSaved() ? 'on' : '' ?>" type="submit" aria-label="<?= $ev->isSaved() ? 'Remove from favourites' : 'Save to favourites' ?>" aria-pressed="<?= $ev->isSaved() ? 'true' : 'false' ?>"><i class="fa-<?= $ev->isSaved() ? 'solid' : 'regular' ?> fa-heart"></i></button></form>
  <?php endif; ?>
  <div class="ev-card-body">
    <h3><a href="index.php?page=event&amp;id=<?= $ev->getId() ?>"><?= h($ev->getTitle()) ?></a></h3>
    <p class="ev-meta"><i class="fa-regular fa-clock"></i> <?= h(evWhen($ev->getStartsAt(), $ev->getEndsAt())) ?></p>
    <p class="ev-meta"><i class="fa-solid fa-location-dot"></i> <?= h($ev->getAddress()) ?></p>
    <div class="ev-card-foot">
      <div class="ev-meter" title="<?= $ev->getBooked() ?> / <?= $ev->getCapacity() ?> seats booked"><span style="width:<?= min(100, $ev->getFillRate()) ?>%"></span></div>
      <div class="ev-card-line"><span class="ev-price"><?= $ev->getMinPrice() === null ? 'No activity yet' : ($ev->getMinPrice() <= 0 ? 'Free entry' : 'From ' . h(evPrice($ev->getMinPrice()))) ?></span>
      <small><?= $ev->getActivityCount() ?> activit<?= $ev->getActivityCount() === 1 ? 'y' : 'ies' ?><?= $soldOut || $ev->isPast() ? '' : ' · ' . $left . ' seats left' ?></small></div>
    </div>
  </div>
</article>
