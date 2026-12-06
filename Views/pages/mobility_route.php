<?php $mobTab='transport'; $hideDetails=true; ?>
<section class="mob-shell">
 <p><a class="cu-back" href="index.php?page=mobility"><i class="fa-solid fa-arrow-left"></i> Back to transports</a></p>
 <?php if($notice): ?><p class="cu-success"><?= h($notice) ?></p><?php endif; ?>
 <?php if($error): ?><p class="auth-error"><?= h($error) ?></p><?php endif; ?>
 <?php require __DIR__.'/../partials/mobility_alert_banner.php'; ?>
 <?php require __DIR__.'/../partials/mobility_route_card.php'; ?>
 <div class="mob-card mob-reviews">
  <h2>Traveller reviews</h2>
  <?php if($logged): ?>
   <?php if($canReview): ?>
    <form method="post" action="index.php?page=mobility-review" class="mob-review-form">
     <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="route_id" value="<?= (int)$r['id'] ?>">
     <label>Your rating<select name="rating" required><?php for($n=5;$n>=1;$n--): ?><option value="<?= $n ?>" <?= (int)($myReview['rating']??5)===$n?'selected':'' ?>><?= h(str_repeat('★',$n).str_repeat('☆',5-$n)) ?> — <?= $n ?>/5</option><?php endfor; ?></select></label>
     <label>Your comment<textarea name="comment" rows="3" minlength="5" maxlength="500" required placeholder="How was your trip?"><?= h($myReview['comment']??'') ?></textarea></label>
     <button class="btn btn-primary" type="submit"><?= $myReview?'Update my review':'Publish my review' ?></button>
    </form>
   <?php else: ?><p class="mob-muted">You can leave a review after travelling on this route.</p><?php endif; ?>
  <?php else: ?><p class="mob-muted"><a href="index.php?page=login">Sign in</a> to review this route after your trip.</p><?php endif; ?>
  <?php if(!$reviews): ?><div class="mob-empty">No reviews yet.</div><?php endif; ?>
  <?php foreach($reviews as $v): ?>
   <div class="mob-review"><div class="mob-review-top"><strong><?= h($v['username']) ?></strong><span class="review-stars"><?= h(Mobility::stars((float)$v['rating'])) ?></span><small><?= h(substr((string)$v['updated_at'],0,10)) ?></small></div>
    <p><?= nl2br(h($v['comment'])) ?></p>
    <?php if((int)$v['user_id']===$uid): ?><form method="post" action="index.php?page=mobility-review-delete" onsubmit="return confirm('Delete your review?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>"><input type="hidden" name="route_id" value="<?= (int)$r['id'] ?>"><button class="review-danger" type="submit">Delete my review</button></form><?php endif; ?>
   </div>
  <?php endforeach; ?>
 </div>
</section>
