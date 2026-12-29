<?php
/* Sign up (public), add user (admin) and edit profile. */
require 'db.php'; require 'layout.php';
$id = (int)($_GET['id'] ?? 0);
$admin = $me && $me['user_type'] === 'Admin';
$self = $me && $id === (int)$me['id'];
if ($id && !$admin && !$self) go('login.php');
$u = $id ? q('SELECT * FROM users WHERE id=?', [$id])->fetch() : null;
if ($id && !$u) go('dashboard.php?s=users');
$u = $u ?: ['first_name'=>'', 'last_name'=>'', 'sex'=>'Male', 'username'=>'', 'phone'=>'', 'email'=>'', 'picture'=>'', 'user_type'=>'Customer', 'status'=>'Active'];
$types = $admin ? ['Admin', 'Agent', 'Customer'] : ['Customer', 'Agent'];
$locked = $self; // nobody can change their own role or status
$errors = []; $done = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['first_name','last_name','sex','username','phone','email'] as $k) $u[$k] = post($k);
    if (!$locked) { $u['user_type'] = post('user_type'); $u['status'] = post('status'); }
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    foreach (['first_name', 'last_name'] as $k)
        if (!preg_match("/^[\p{L}' -]{2,40}$/u", $u[$k])) $errors[] = 'Names need 2 to 40 letters.';
    if (!in_array($u['sex'], ['Male', 'Female'])) $errors[] = 'Choose a sex.';
    if (!preg_match('/^\w{4,30}$/', $u['username'])) $errors[] = 'Username: 4 to 30 letters, numbers or _.';
    if ((!$id || $pass !== '') && !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,72}$/', $pass))
        $errors[] = 'Password needs 8+ characters with upper case, lower case, a number and a symbol.';
    if (!preg_match('/^\+?\d{7,15}$/', $u['phone'])) $errors[] = 'Phone must be 7 to 15 digits.';
    if (!filter_var($u['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (!$locked && (!in_array($u['user_type'], $types) || !in_array($u['status'], ['Active', 'Not Active']))) $errors[] = 'Choose a valid user type and status.';
    if (q('SELECT id FROM users WHERE (username=? OR email=?) AND id<>?', [$u['username'], $u['email'], $id])->fetch()) $errors[] = 'That username or email is already taken.';
    if (!$errors) $u['picture'] = upload('picture', $u['picture'], $errors);

    if (!$errors) {
        if (!$admin && !$id && $u['user_type'] === 'Agent') $u['status'] = 'Not Active'; // agents need approval
        $data = [$u['first_name'], $u['last_name'], $u['sex'], $u['username'], $u['phone'], $u['email'], $u['picture'], $u['user_type'], $u['status']];
        if ($id) {
            q('UPDATE users SET first_name=?,last_name=?,sex=?,username=?,phone=?,email=?,picture=?,user_type=?,status=? WHERE id=?', [...$data, $id]);
            if ($pass !== '') q('UPDATE users SET password=?,reset_requested=0,failed_attempts=0,locked_until=NULL WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
        } else {
            q('INSERT INTO users(first_name,last_name,sex,username,phone,email,picture,user_type,status,password) VALUES(?,?,?,?,?,?,?,?,?,?)', [...$data, password_hash($pass, PASSWORD_DEFAULT)]);
        }
        $done = $id ? 'Changes saved.' : ($u['status'] === 'Active' ? 'Account created. You can now log in.' : 'Account created. It is not active until an admin approves it.');
    }
}
$nextId = $id ?: q('SELECT COALESCE(MAX(id),0)+1 FROM users')->fetchColumn();
head($id ? 'Edit user' : 'Sign up'); ?>
<main class="narrow">
<h1><?= $id ? 'Edit user' : 'Create your account' ?></h1>
<?php errors($errors); if ($done) echo '<p class="alert good">' . e($done) . '</p>'; ?>
<form method="post" enctype="multipart/form-data" class="panel"><?= csrf() ?>
  <label>ID (automatic) <input value="<?= $nextId ?>" readonly></label>
  <label>First name <input name="first_name" value="<?= e($u['first_name']) ?>" required minlength="2" maxlength="40"></label>
  <label>Last name <input name="last_name" value="<?= e($u['last_name']) ?>" required minlength="2" maxlength="40"></label>
  <label>Sex <select name="sex"><?php foreach (['Male','Female'] as $o) echo '<option' . ($u['sex'] === $o ? ' selected' : '') . ">$o</option>"; ?></select></label>
  <label>Username <input name="username" value="<?= e($u['username']) ?>" required pattern="\w{4,30}"></label>
  <label>Password <?= $id ? '(leave empty to keep)' : '' ?><input type="password" name="password" minlength="8" maxlength="72" <?= $id ? '' : 'required' ?> autocomplete="new-password"></label>
  <label>Phone <input name="phone" value="<?= e($u['phone']) ?>" required pattern="\+?[0-9]{7,15}"></label>
  <label>Email <input type="email" name="email" value="<?= e($u['email']) ?>" required></label>
  <label>Profile picture <input type="file" name="picture" accept="image/jpeg,image/png,image/webp"></label>
  <?php foreach (['user_type' => $types, 'status' => ['Active','Not Active']] as $k => $opts): ?>
  <label>User <?= $k === 'status' ? 'status' : 'type' ?>
    <select name="<?= $k ?>" <?= $locked ? 'disabled' : '' ?>><?php foreach ($opts as $o) echo '<option' . ($u[$k] === $o ? ' selected' : '') . ">$o</option>"; ?></select>
  </label>
  <?php endforeach ?>
  <div class="full"><button type="reset" class="ghost">Reset</button> <button><?= $id ? 'Save changes' : 'Submit' ?></button></div>
</form>
</main>
<?php foot();
