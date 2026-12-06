<?php /* expects: $generalAlerts */ foreach($generalAlerts as $a): ?>
 <div class="mob-alert sev-<?= h($a['severity']) ?>"><i class="fa-solid fa-circle-exclamation"></i><div><b><?= h($a['title']) ?></b> — <?= h($a['message']) ?></div></div>
<?php endforeach; ?>
