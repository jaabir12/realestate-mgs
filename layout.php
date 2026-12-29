<?php
/* Shared header, navigation and footer. */
function head($title) {
    global $me; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if ($me): ?><meta http-equiv="refresh" content="<?= TIMEOUT + 1 ?>"><?php endif ?>
<title><?= e($title) ?> | <?= e(setting('site_name')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Libre+Caslon+Text:wght@400;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<header>
  <a class="brand" href="index.php"><?= e(setting('site_name')) ?></a>
  <div class="account">
  <?php if ($me): ?>
    <span>Signed in as <?= e($me['username']) ?></span>
    <form method="post" action="logout.php"><?= csrf() ?><button class="ghost">Log out</button></form>
  <?php else: ?>
    <a href="login.php">Log in</a> <a class="btn" href="register.php">Sign up</a>
  <?php endif ?>
  </div>
</header>
<nav>
  <a href="index.php">Home</a>
  <?php foreach (q('SELECT id,title FROM pages ORDER BY id') as $p): ?>
    <a href="index.php?page=<?= $p['id'] ?>"><?= e($p['title']) ?></a>
  <?php endforeach ?>
  <?php if ($me): ?><a href="dashboard.php">Dashboard</a><?php endif ?>
</nav>
<?php }
function foot() { echo '<footer>' . e(setting('footer')) . '</footer></body></html>'; }
function errors($list) { foreach ($list as $m) echo '<p class="alert bad">' . e($m) . '</p>'; }
