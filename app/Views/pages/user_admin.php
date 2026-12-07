<div class="dashboard-heading"><div><h1>Users</h1><p>Create, view, edit, block and delete accounts. Roles control what each person can open.</p></div><a class="review-primary" href="index.php?page=user-create"><i class="fa-solid fa-user-plus"></i> New user</a></div>

<section class="panel review-admin-panel">
<form class="filter-bar" method="get" action="index.php" data-validate novalidate><input type="hidden" name="page" value="users-admin">
<label class="filter-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" maxlength="100" placeholder="Search username or email…" value="<?= h($search) ?>" aria-label="Search users"></label>
<select name="role" aria-label="Filter by role"><option value="">All roles</option><?php foreach (ROLES as $r): ?><option value="<?= h($r) ?>" <?= $role === $r ? 'selected' : '' ?>><?= h(ucfirst($r)) ?></option><?php endforeach; ?></select>
<select name="status" aria-label="Filter by status"><option value="">All statuses</option><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="blocked" <?= $status === 'blocked' ? 'selected' : '' ?>>Blocked</option></select>
<button class="review-primary" type="submit">Filter</button><?php if ($search !== '' || $role !== '' || $status !== ''): ?><a class="review-link" href="index.php?page=users-admin">Reset</a><?php endif; ?></form>

<div class="review-table-wrap"><table class="review-table"><thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Registered</th><th>Last sign-in</th><th>Actions</th></tr></thead><tbody>
<?php if (!$users): ?><tr><td colspan="8">No user matches your filters.</td></tr><?php endif; ?>
<?php foreach ($users as $u): $self = $u->getId() === (int) $_SESSION['user_id']; ?>
<tr><td><?= $u->getId() ?></td>
<td><a class="review-link" href="index.php?page=user-show&amp;id=<?= $u->getId() ?>"><?= h($u->getUsername()) ?></a><?= $self ? ' <small>(you)</small>' : '' ?></td>
<td><?= h($u->getEmail()) ?></td>
<td><span class="role-chip role-<?= h($u->getRole()) ?>"><?= h($u->getRole()) ?></span></td>
<td><span class="review-status status-<?= $u->isBlocked() ? 'rejected' : 'approved' ?>"><?= h($u->getStatus()) ?></span></td>
<td><?= h(substr($u->getCreatedAt(), 0, 10)) ?></td>
<td><?= h($u->getLastLoginAt() ? substr($u->getLastLoginAt(), 0, 16) : '—') ?></td>
<td><div class="review-admin-actions">
<a class="review-action" href="index.php?page=user-show&amp;id=<?= $u->getId() ?>">View</a>
<a class="review-action" href="index.php?page=user-edit&amp;id=<?= $u->getId() ?>">Edit</a>
<?php if (!$self): ?>
<form method="post" action="index.php?page=user-status" data-confirm="<?= $u->isBlocked() ? 'Unblock' : 'Block' ?> this user?"><?= csrfField() ?><input type="hidden" name="id" value="<?= $u->getId() ?>"><button class="review-action" type="submit"><?= $u->isBlocked() ? 'Unblock' : 'Block' ?></button></form>
<form method="post" action="index.php?page=user-delete" data-confirm="Delete <?= h($u->getUsername()) ?> and all related data? This cannot be undone."><?= csrfField() ?><input type="hidden" name="id" value="<?= $u->getId() ?>"><button class="review-action danger" type="submit">Delete</button></form>
<?php endif; ?></div></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__.'/../partials/pagination.php'; ?></section>
