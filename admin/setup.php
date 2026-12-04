<?php
// One-time admin creator. Delete this file from hosting immediately after setup.
require_once __DIR__ . '/../includes/bootstrap.php';
if ((int)db()->query('SELECT COUNT(*) FROM team_members')->fetchColumn() > 0) {
    http_response_code(403);
    exit('Administrator setup is closed. Remove this setup file from hosting.');
}
$cfg = require dirname(__DIR__) . '/config.php';
$setupKey = (string)($cfg['setup_key'] ?? '');
$providedKey = (string)($_GET['key'] ?? $_POST['setup_key'] ?? '');
if ($setupKey === '' || $setupKey === 'REPLACE_WITH_LONG_RANDOM_SECRET' || !hash_equals($setupKey, $providedKey)) {
    http_response_code(403);
    exit('Setup is locked. Configure the setup key in config.php and use it in the setup URL.');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $error = 'Enter a valid email address.';
    elseif (strlen($password) < 12) $error = 'Use a password with at least 12 characters.';
    else {
        try {
            $stmt = db()->prepare('INSERT INTO team_members(email,password_hash,role === 'developer') VALUES(?,?)');
            $stmt->execute([$email,password_hash($password,PASSWORD_DEFAULT)]);
            echo 'Administrator created. Delete admin/setup.php from your hosting now, then sign in.';
            exit;
        } catch (PDOException $e) { $error = 'Could not create the account. Check your database configuration.'; }
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Initial Admin Setup · Vertex</title><link rel="stylesheet" href="assets/admin.css">  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3">
  <link rel="shortcut icon" href="/favicon.svg?v=3">
  <link rel="apple-touch-icon" href="/favicon.svg?v=3">
  <meta name="theme-color" content="#22292E">
</head><body class="login-page"><form class="login-card" method="post"><img src="../assets/img/vertex-mark.svg" alt="Vertex"><p class="kicker">ONE-TIME SETUP</p><h1>Create admin</h1><?php if($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="setup_key" value="<?= h($setupKey) ?>"><label>Admin email<input type="email" name="email" autocomplete="email" maxlength="190" required></label><label>Strong password (12+ chars)<input type="password" name="password" minlength="12" autocomplete="new-password" required></label><button type="submit" class="login-button">Create admin</button><small>Remove this setup file after account creation.</small></form></body></html>
