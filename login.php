<?php
/* Secure login with account lockout, sessions and cookies. */
require 'db.php'; require 'layout.php';
if ($me) go('dashboard.php');
$errors = [];
$username = $_COOKIE['remember_user'] ?? '';
if (!is_string($username)) $username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post('username');
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $u = q('SELECT *, locked_until > NOW() AS locked FROM users WHERE username=?', [$username])->fetch();
    if ($username === '' || $pass === '') {
        $errors[] = 'Enter your username and password.';
    } elseif ($u && !$u['locked'] && password_verify($pass, $u['password'])) {
        if ($u['status'] !== 'Active') {
            $errors[] = 'Your account is waiting for admin approval.';
        } else {
            q('UPDATE users SET failed_attempts=0, locked_until=NULL WHERE id=?', [$u['id']]);
            session_regenerate_id(true); // prevents session fixation
            $_SESSION['uid'] = $u['id'];
            $_SESSION['last'] = time();
            $opt = ['path' => '/', 'httponly' => true, 'samesite' => 'Strict'];
            // "Remember me" stores the username only, never the password.
            setcookie('remember_user', $username, $opt + ['expires' => time() + (isset($_POST['remember']) ? 2592000 : -3600)]);
            setcookie('last_login', date('Y-m-d H:i'), $opt + ['expires' => time() + 2592000]);
            go('dashboard.php');
        }
    } else {
        if ($u && !$u['locked']) // lock for 5 minutes after 5 wrong passwords
            q('UPDATE users SET locked_until=IF(failed_attempts>=4, NOW() + INTERVAL 5 MINUTE, NULL), failed_attempts=IF(failed_attempts>=4, 0, failed_attempts+1) WHERE id=?', [$u['id']]);
        $errors[] = 'Wrong username or password. After 5 failed tries the account is locked for 5 minutes.';
    }
}
head('Log in'); ?>
<main class="auth">
<div class="photo"></div>
<form method="post" class="panel one"><?= csrf() ?>
  <h1>Log in</h1>
  <?php if (isset($_GET['expired'])) echo '<p class="alert bad">Your session expired after 5 minutes without activity. Log in again.</p>';
  if (isset($_GET['out'])) echo '<p class="alert good">You have logged out.</p>';
  errors($errors); ?>
  <label>Username <input name="username" value="<?= e($username) ?>" required maxlength="30" autocomplete="username"></label>
  <label>Password <input type="password" name="password" required maxlength="72" autocomplete="current-password"></label>
  <label class="check"><input type="checkbox" name="remember" <?= isset($_COOKIE['remember_user']) ? 'checked' : '' ?>> Remember me</label>
  <button>Submit</button>
  <p><a href="register.php">Sign up</a> &nbsp; <a href="forgot.php">Forgot password?</a></p>
</form>
</main>
<?php foot();
