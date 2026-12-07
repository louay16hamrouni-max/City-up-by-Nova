<section class="auth-panel"><h1>Log in to CityUp</h1><p>Access your personal or administrator space.</p>
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" action="index.php?page=login" data-validate novalidate><?= csrfField() ?>
<label>Email<input type="email" name="email" autocomplete="email" required maxlength="150" data-label="Email" value="<?= h($old['email'] ?? '') ?>"></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required data-label="Password"></label>
<button class="btn btn-primary" type="submit">Log in</button></form>
<p class="auth-links"><a href="index.php?page=forgot-password">Forgot password?</a></p>
<p>New here? <a href="index.php?page=register">Create account</a></p>
<?php if (!empty($demoAccounts)): ?>
<div class="demo-box"><strong><i class="fa-solid fa-flask"></i> Demo accounts (shown on this computer only)</strong>
<table><thead><tr><th>Role</th><th>Email</th><th>Password</th></tr></thead><tbody>
<?php foreach ($demoAccounts as $d): ?><tr><td><span class="role-chip role-<?= h($d['role']) ?>"><?= h($d['role']) ?></span></td><td><?= h($d['email']) ?></td><td><code><?= h($d['password']) ?></code></td></tr><?php endforeach; ?>
</tbody></table><small>Change these passwords (My Account → Edit profile) before any real use.</small></div>
<?php endif; ?></section>
