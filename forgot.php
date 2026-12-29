<?php
/* Password reset request. An admin then sets a new password. */
require 'db.php'; require 'layout.php';
$sent = false; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!preg_match('/^\w{4,30}$/', post('username')) || !filter_var(post('email'), FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid username and email.';
    else { q('UPDATE users SET reset_requested=1 WHERE username=? AND email=?', [post('username'), post('email')]); $sent = true; }
}
head('Forgot password'); ?>
<main class="narrow">
<h1>Forgot password</h1>
<?php errors($errors); if ($sent) echo '<p class="alert good">If those details match an account, an admin will reset it and contact you.</p>'; ?>
<form method="post" class="panel one"><?= csrf() ?>
  <label>Username <input name="username" required></label>
  <label>Email <input type="email" name="email" required></label>
  <button>Request reset</button>
</form>
</main>
<?php foot();
