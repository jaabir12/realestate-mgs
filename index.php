<?php
/* Public home page: listings, content pages, property details and inquiries. */
require 'db.php'; require 'layout.php';
$pageId = (int)($_GET['page'] ?? 0); $propId = (int)($_GET['property'] ?? 0); $cat = (int)($_GET['cat'] ?? 0);
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$errors = []; $sent = false;

if ($propId && $_SERVER['REQUEST_METHOD'] === 'POST') {
    [$name, $email, $phone, $msg] = [post('name'), post('email'), post('phone'), post('message')];
    if (strlen($name) < 2 || strlen($name) > 80) $errors[] = 'Enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (!preg_match('/^\+?\d{7,15}$/', $phone)) $errors[] = 'Phone must be 7 to 15 digits.';
    if (strlen($msg) < 5 || strlen($msg) > 2000) $errors[] = 'Write a message of 5 to 2000 characters.';
    if (!$errors && q('SELECT id FROM properties WHERE id=?', [$propId])->fetch()) {
        q('INSERT INTO messages(property_id,user_id,name,email,phone,message) VALUES(?,?,?,?,?,?)', [$propId, $me['id'] ?? null, $name, $email, $phone, $msg]);
        $sent = true;
    }
}
head('Home'); ?>
<div class="layout">
<aside>
  <form method="get">
    <label>Search by title or district <input name="q" value="<?= e($search) ?>" maxlength="50"></label>
    <button>Search</button>
  </form>
  <h3>Property types</h3>
  <a href="index.php">All homes</a>
  <?php foreach (q('SELECT c.id,c.name,COUNT(p.id) n FROM categories c LEFT JOIN properties p ON p.category_id=c.id GROUP BY c.id,c.name') as $c): ?>
    <a href="?cat=<?= $c['id'] ?>"><?= e($c['name']) ?> <b><?= $c['n'] ?></b></a>
  <?php endforeach ?>
</aside>
<main>
<?php if ($pageId && ($pg = q('SELECT * FROM pages WHERE id=?', [$pageId])->fetch())): ?>
  <h1><?= e($pg['title']) ?></h1><p><?= nl2br(e($pg['content'])) ?></p>
<?php elseif ($propId && ($p = q('SELECT * FROM properties WHERE id=?', [$propId])->fetch())): ?>
  <img class="wide" src="<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>">
  <h1><?= e($p['title']) ?></h1>
  <p class="price">$<?= number_format($p['price']) ?></p>
  <p><?= e($p['location']) ?>. <?= $p['bedrooms'] ?> bedrooms, <?= $p['bathrooms'] ?> bathrooms. <?= e($p['status']) ?>.</p>
  <p><?= nl2br(e($p['description'])) ?></p>
  <h2>Ask about this home</h2>
  <?php errors($errors); if ($sent) echo '<p class="alert good">Your message was sent.</p>'; ?>
  <form method="post" class="panel"><?= csrf() ?>
    <label>Name <input name="name" required minlength="2" maxlength="80"></label>
    <label>Email <input type="email" name="email" required></label>
    <label>Phone <input name="phone" required pattern="\+?[0-9]{7,15}"></label>
    <label class="full">Message <textarea name="message" required minlength="5" maxlength="2000"></textarea></label>
    <button>Send message</button>
  </form>
<?php else: ?>
  <section class="hero"><div><h1><?= e(setting('headline')) ?></h1><p><?= e(setting('intro')) ?></p></div></section>
  <h2>Homes on the market</h2>
  <div class="grid">
  <?php $sql = 'SELECT * FROM properties WHERE (title LIKE ? OR location LIKE ?)'; $args = ["%$search%", "%$search%"];
  if ($cat) { $sql .= ' AND category_id=?'; $args[] = $cat; }
  $rows = q("$sql ORDER BY id DESC", $args)->fetchAll();
  foreach ($rows as $p): ?>
    <a class="home" href="?property=<?= $p['id'] ?>">
      <img src="<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>">
      <span class="price">$<?= number_format($p['price']) ?></span>
      <strong><?= e($p['title']) ?></strong>
      <span><?= e($p['location']) ?></span>
      <span><?= $p['bedrooms'] ?> bed, <?= $p['bathrooms'] ?> bath, <?= e($p['status']) ?></span>
    </a>
  <?php endforeach ?>
  </div>
  <?php if (!$rows) echo '<p>No homes match. Try another district or property type.</p>'; ?>
<?php endif ?>
</main>
</div>
<?php foot();
