<?php  if (($pager['pages'] ?? 1) > 1): ?>
<nav class="pager" aria-label="Pagination">
<?php if ($pager['page'] > 1): ?><a href="<?= h(pageUrl(['p' => $pager['page'] - 1])) ?>">&laquo; Previous</a><?php endif; ?>
<?php for ($i = 1; $i <= $pager['pages']; $i++): ?><a class="<?= $i === $pager['page'] ? 'current' : '' ?>" href="<?= h(pageUrl(['p' => $i])) ?>"><?= $i ?></a><?php endfor; ?>
<?php if ($pager['page'] < $pager['pages']): ?><a href="<?= h(pageUrl(['p' => $pager['page'] + 1])) ?>">Next &raquo;</a><?php endif; ?>
<span class="pager-info"><?= (int) $pager['total'] ?> result(s)</span>
</nav>
<?php endif; ?>
