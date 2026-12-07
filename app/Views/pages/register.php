<section class="auth-panel"><h1>Create your CityUp account</h1><p>Join CityUp as a member.</p>
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" action="index.php?page=register" data-validate novalidate><?= csrfField() ?>
<label>Username<input name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_\-]{3,50}" autocomplete="username" data-label="Username" data-pattern-message="Username: letters, digits, _ or - only (3 to 50 characters)." value="<?= h($old['username'] ?? '') ?>"></label>
<label>Email<input type="email" name="email" required maxlength="150" autocomplete="email" data-label="Email" value="<?= h($old['email'] ?? '') ?>"></label>
<label>Password (8+ characters, a letter and a digit)<input id="reg-password" required minlength="8" maxlength="72" type="password" name="password" autocomplete="new-password" data-label="Password" data-strong data-strength></label>
<label>Confirm password<input required type="password" name="password_confirm" autocomplete="new-password" data-label="Confirmation" data-match="#reg-password"></label>
<button class="btn btn-primary" type="submit">Register</button></form>
<p>Already registered? <a href="index.php?page=login">Log in</a></p></section>
