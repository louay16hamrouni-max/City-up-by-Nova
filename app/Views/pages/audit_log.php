<div class="dashboard-heading"><div><h1>Activity log</h1><p>Who did what in the back office (most recent first).</p></div></div>
<section class="panel review-admin-panel"><div class="review-table-wrap"><table class="review-table"><thead><tr><th>Date</th><th>Actor</th><th>Action</th><th>Target</th><th>Details</th><th>IP</th></tr></thead><tbody>
<?php if (!$entries): ?><tr><td colspan="6">Nothing recorded yet.</td></tr><?php endif; ?>
<?php foreach ($entries as $e): ?><tr><td><?= h($e['created_at']) ?></td><td><?= h($e['actor_name']) ?></td><td><code><?= h($e['action']) ?></code></td><td><?= h($e['target_type']) ?><?= $e['target_id'] !== null ? ' #' . (int) $e['target_id'] : '' ?></td><td class="review-comment"><?= h($e['details']) ?></td><td><?= h($e['ip']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php require __DIR__.'/../partials/pagination.php'; ?></section>
