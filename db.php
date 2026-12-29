<?php
/* Database connection, secure session and shared helper functions. */
const DB_HOST = 'localhost', DB_NAME = 'realestate', DB_USER = 'root', DB_PASS = '';
const TIMEOUT = 300; // session expires after 5 idle minutes

ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
} catch (PDOException $ex) {
    exit('Database connection failed. Import database.sql and check the settings in db.php.');
}

/* Run a prepared statement (protects against SQL injection). */
function q($sql, $params = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($params); return $s; }
/* Escape output (protects against XSS). */
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function go($url) { header("Location: $url"); exit; }
function setting($name) { return q('SELECT value FROM settings WHERE name=?', [$name])->fetchColumn() ?: ''; }
function post($key) { return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }
/* Hidden token that every POST form must send back. */
function csrf() { $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">'; }

/* Destroy the session data and its cookie. */
function end_session() {
    $_SESSION = [];
    setcookie(session_name(), '', time() - 3600, '/');
    session_destroy();
}

/* Save a checked image with a random name, or keep the old one. */
function upload($field, $old, &$errors) {
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return $old;
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $ext = $f['error'] === 0 && $f['size'] <= 2097152 ? ($types[mime_content_type($f['tmp_name'])] ?? null) : null;
    if (!$ext) { $errors[] = 'Use a JPG, PNG or WEBP image under 2 MB.'; return $old; }
    $path = 'uploads/' . bin2hex(random_bytes(12)) . ".$ext";
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . "/$path")) { $errors[] = 'The image could not be saved.'; return $old; }
    return $path;
}

/* Expire idle sessions, then load the logged-in user. */
$me = null;
if (isset($_SESSION['uid'])) {
    if (time() - $_SESSION['last'] > TIMEOUT) { end_session(); go('login.php?expired=1'); }
    $_SESSION['last'] = time();
    $me = q("SELECT * FROM users WHERE id=? AND status='Active'", [$_SESSION['uid']])->fetch() ?: null;
    if (!$me) { end_session(); go('login.php'); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', post('csrf'))) {
    http_response_code(403);
    exit('This form has expired. Go back, reload the page and try again.');
}
