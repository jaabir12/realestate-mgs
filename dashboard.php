<?php
/* Control panel: role-based insert, update, delete and select. */
require 'db.php'; require 'layout.php';
if (!$me) go('login.php');
$uid = (int)$me['id']; $role = $me['user_type'];
$modules = [ // table => [field => input type]
    'properties' => ['title'=>'text', 'category_id'=>'category', 'price'=>'number', 'location'=>'text', 'bedrooms'=>'number', 'bathrooms'=>'number', 'description'=>'textarea', 'image'=>'file', 'status'=>['Available','Sold','Rented']],
    'categories' => ['name'=>'text'],
    'pages' => ['title'=>'text', 'content'=>'textarea'],
    'settings' => ['name'=>'text', 'value'=>'textarea'],
    'messages' => ['name'=>'text', 'email'=>'email', 'phone'=>'text', 'message'=>'textarea'],
];
$allowed = ['Admin' => [...array_keys($modules), 'users'], 'Agent' => ['properties', 'messages'], 'Customer' => ['messages']][$role];
$s = $_GET['s'] ?? '';
if (!in_array($s, $allowed, true)) $s = '';
$readOnly = $role === 'Customer';
// Which rows this user may see and change ($uid is an integer).
function scope($table) {
    global $uid, $role;
    if ($role === 'Admin') return '1=1';
    if ($role === 'Customer') return "user_id=$uid";
    return $table === 'properties' ? "user_id=$uid" : "property_id IN (SELECT id FROM properties WHERE user_id=$uid)";
}
$errors = []; $row = null;
$editId = (int)($_GET['edit'] ?? 0);
if ($s && $s !== 'users' && $editId && !$readOnly) $row = q("SELECT * FROM $s WHERE id=? AND " . scope($s), [$editId])->fetch() ?: null;
$canAdd = !$readOnly && ($role === 'Admin' || $s === 'properties');

if ($s && $_SERVER['REQUEST_METHOD'] === 'POST' && !$readOnly) {
    try {
        if (post('action') === 'delete') {
            $del = (int)post('id');
            if ($s !== 'users') q("DELETE FROM $s WHERE id=? AND " . scope($s), [$del]);
            elseif ($del !== $uid) q('DELETE FROM users WHERE id=?', [$del]);
            go("dashboard.php?s=$s");
        }
        if ($s !== 'users' && ($row || $canAdd)) {
            $data = [];
            foreach ($modules[$s] as $f => $type) {
                if ($type === 'file') { $data[$f] = upload($f, $row[$f] ?? '', $errors); continue; }
                $v = $data[$f] = post($f);
                if ($v === '') $errors[] = "Fill in $f.";
                elseif ($type === 'number' && (!is_numeric($v) || $v < 0 || $v > 999999999)) $errors[] = "$f must be a positive number.";
                elseif ($type === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
                elseif (is_array($type) && !in_array($v, $type)) $errors[] = "Choose a valid $f.";
            }
            if (!$errors) {
                if ($row) {
                    q("UPDATE $s SET " . implode('=?,', array_keys($data)) . '=? WHERE id=?', [...array_values($data), $row['id']]);
                } else {
                    if ($s === 'properties') $data['user_id'] = $uid;
                    q("INSERT INTO $s(" . implode(',', array_keys($data)) . ') VALUES(' . rtrim(str_repeat('?,', count($data)), ',') . ')', array_values($data));
                }
                go("dashboard.php?s=$s");
            }
            $row = array_merge($row ?: [], $data);
        }
    } catch (PDOException $ex) {
        $errors[] = 'Not saved. The value may already exist, or this item is still in use.';
    }
}
$postForm = $_SERVER['REQUEST_METHOD'] === 'POST' && $errors;
head('Dashboard'); ?>
<div class="layout dash">
<aside>
  <?php if ($me['picture']): ?><img class="avatar" src="<?= e($me['picture']) ?>" alt=""><?php endif ?>
  <h3><?= e($me['first_name'] . ' ' . $me['last_name']) ?></h3><p><?= e($role) ?></p>
  <a href="dashboard.php">Overview</a>
  <?php foreach ($allowed as $m) echo "<a href='?s=$m'" . ($s === $m ? " class='on'" : '') . '>' . ucfirst($m) . '</a>'; ?>
  <a href="register.php?id=<?= $uid ?>">My profile</a>
</aside>
<main>
<h1><?= $s ? ucfirst($s) : 'Overview' ?></h1>
<?php errors($errors);
if (!$s): ?>
  <?php if (isset($_COOKIE['last_login'])) echo '<p>Logged in ' . e($_COOKIE['last_login']) . '. Sessions end after 5 idle minutes.</p>'; ?>
  <div class="stats">
  <?php foreach ($allowed as $m): $n = q("SELECT COUNT(*) FROM $m" . ($m === 'users' ? '' : ' WHERE ' . scope($m)))->fetchColumn(); ?>
    <a href="?s=<?= $m ?>"><b><?= $n ?></b><?= ucfirst($m) ?></a>
  <?php endforeach ?>
  </div>
<?php elseif ($s !== 'users' && !$readOnly && ($row || $postForm || (isset($_GET['new']) && $canAdd))): ?>
  <form method="post" enctype="multipart/form-data" class="panel"><?= csrf() ?>
  <?php foreach ($modules[$s] as $f => $type): $v = $row[$f] ?? ''; ?>
    <label class="<?= $type === 'textarea' ? 'full' : '' ?>"><?= ucfirst(str_replace('_id', '', $f)) ?>
    <?php if ($type === 'textarea'): ?><textarea name="<?= $f ?>" required><?= e($v) ?></textarea>
    <?php elseif ($type === 'file'): ?><input type="file" name="<?= $f ?>" accept="image/*">
    <?php elseif ($type === 'category' || is_array($type)):
      $opts = is_array($type) ? array_combine($type, $type) : q('SELECT id,name FROM categories')->fetchAll(PDO::FETCH_KEY_PAIR); ?>
      <select name="<?= $f ?>"><?php foreach ($opts as $k => $label) echo '<option value="' . e($k) . '"' . ((string)$v === (string)$k ? ' selected' : '') . '>' . e($label) . '</option>'; ?></select>
    <?php else: ?><input type="<?= $type ?>" name="<?= $f ?>" value="<?= e($v) ?>" required <?= $type === 'number' ? 'min="0" step="any"' : '' ?>>
    <?php endif ?></label>
  <?php endforeach ?>
    <div class="full"><button>Save</button> <a href="?s=<?= $s ?>">Cancel</a></div>
  </form>
<?php else:
  $cols = $s === 'users' ? ['first_name','last_name','username','phone','user_type','status','reset_requested'] : array_slice(array_keys($modules[$s]), 0, 4);
  $rows = q("SELECT * FROM $s" . ($s === 'users' ? '' : ' WHERE ' . scope($s)) . ' ORDER BY id DESC'); ?>
  <?php if ($s === 'users') echo '<p><a class="btn" href="register.php">Add user</a></p>';
  elseif ($canAdd) echo "<p><a class='btn' href='?s=$s&new=1'>Add new</a></p>"; ?>
  <div class="scroll"><table>
    <tr><th>ID</th><?php foreach ($cols as $c) echo '<th>' . ucfirst(str_replace('_', ' ', $c)) . '</th>'; ?><th>Actions</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr><td><?= $r['id'] ?></td>
      <?php foreach ($cols as $c) echo '<td>' . e($c === 'reset_requested' ? ($r[$c] ? 'Yes' : 'No') : mb_strimwidth((string)$r[$c], 0, 60, '...')) . '</td>'; ?>
      <td class="actions"><?php if (!$readOnly): ?>
        <a href="<?= $s === 'users' ? "register.php?id={$r['id']}" : "?s=$s&edit={$r['id']}" ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Delete this record?')"><?= csrf() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="danger">Delete</button></form>
      <?php endif ?></td></tr>
    <?php endforeach ?>
  </table></div>
<?php endif ?>
</main>
</div>
<?php foot();
