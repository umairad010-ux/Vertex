<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (!empty($_SESSION['admin_id'])) { header('Location: index.php'); exit; }
$error = '';
if ((int)($_SESSION['login_block_until'] ?? 0) > time()) $error = 'Too many attempts. Wait a few minutes and try again.';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    csrf_check();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $stmt = db()->prepare('SELECT id,email,password_hash FROM admins WHERE email=? LIMIT 1');
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_login_failures'] = 0;
        unset($_SESSION['login_block_until']);
        db()->prepare('UPDATE admins SET last_login=NOW() WHERE id=?')->execute([$admin['id']]);
        header('Location: index.php'); exit;
    }
    $fails=(int)($_SESSION['admin_login_failures'] ?? 0)+1;
    $_SESSION['admin_login_failures']=$fails;
    if($fails>=5){$_SESSION['login_block_until']=time()+300;$error='Too many attempts. Wait five minutes before trying again.';}
    else $error='This email is not an administrator, or the password is incorrect.';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login · Vertex</title><link rel="stylesheet" href="assets/admin.css?v=20261204-premium">  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3">
  <link rel="shortcut icon" href="/favicon.svg?v=3">
  <link rel="apple-touch-icon" href="/favicon.svg?v=3">
  <meta name="theme-color" content="#22292E">
</head><body class="login-page"><form class="login-card" method="post"><img src="../assets/img/vertex-mark.svg" alt="Vertex"><p class="kicker">ADMIN ACCESS</p><h1>Sign in</h1><p class="login-intro">Use your administrator email and password to access the dashboard.</p><?php if($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><label>Admin email<input type="email" name="email" autocomplete="username" required maxlength="190" placeholder="admin@example.com"></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button type="submit" class="login-button">Log in</button><small>Only registered administrators can access this area.</small><a class="back-site" href="../index.php">← Back to website</a></form></body></html>