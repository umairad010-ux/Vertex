<?php
// One-time admin creator. Remove this file from hosting after the first admin is created.
require_once __DIR__ . '/../includes/bootstrap.php';
$existing = (int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
if ($existing > 0) { http_response_code(403); exit('An admin already exists. Delete this setup file from your hosting account.'); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 csrf_check();
 $username = trim((string)($_POST['username'] ?? ''));
 $password = (string)($_POST['password'] ?? '');
 if (!preg_match('/^[a-zA-Z0-9_.-]{4,80}$/',$username)) $error='Username must be 4-80 characters (letters, numbers, underscore, dot or hyphen).';
 elseif (strlen($password) < 12) $error='Use a password with at least 12 characters.';
 else {
  $stmt=db()->prepare('INSERT INTO admins(username,password_hash) VALUES(?,?)');
  $stmt->execute([$username,password_hash($password,PASSWORD_DEFAULT)]);
  echo 'Admin account created. Now delete admin/setup.php from your hosting account, then sign in at admin/login.php.';
  exit;
 }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Initial Vertex Admin Setup</title><link rel="stylesheet" href="assets/admin.css"></head><body class="login-page"><form class="login-card" method="post"><img src="../assets/img/vertex-mark.svg" alt="Vertex"><p class="kicker">ONE-TIME SETUP</p><h1>Create admin</h1><?php if($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><label>Username<input name="username" minlength="4" required></label><label>Strong password (12+ chars)<input type="password" name="password" minlength="12" required></label><button>Create account</button><small>Remove this setup page after creating your account.</small></form></body></html>
