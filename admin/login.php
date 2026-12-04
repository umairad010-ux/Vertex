<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (!empty($_SESSION['admin_id']) || !empty($_SESSION['vendor_admin_id']) || !empty($_SESSION['developer_id'])) { header('Location: index.php'); exit; }
if (!empty($_SESSION['team_id'])) {
    header('Location: ../team/' . team_dashboard_path((string)($_SESSION['team_role'] ?? '')));
    exit;
}
$error = '';
if ((int)($_SESSION['login_block_until'] ?? 0) > time()) $error = 'Too many attempts. Wait a few minutes and try again.';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    csrf_check();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $adminStmt = db()->prepare('SELECT id,email,password_hash FROM admins WHERE email=? LIMIT 1');
    $adminStmt->execute([$email]);
    $admin = $adminStmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        unset($_SESSION['team_id'], $_SESSION['team_role'], $_SESSION['team_name'], $_SESSION['team_email'], $_SESSION['vendor_admin_id'], $_SESSION['vendor_admin_email'], $_SESSION['vendor_admin_name']);
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_email'] = $admin['email'];
        unset($_SESSION['developer_id'], $_SESSION['developer_email'], $_SESSION['developer_name']);
        $_SESSION['login_failures'] = 0;
        unset($_SESSION['login_block_until']);
        db()->prepare('UPDATE admins SET last_login=NOW() WHERE id=?')->execute([$admin['id']]);
        header('Location: index.php'); exit;
    }

    $teamStmt = db()->prepare('SELECT id,name,email,password_hash,role FROM team_members WHERE email=? AND active=1 LIMIT 1');
    $teamStmt->execute([$email]);
    $member = $teamStmt->fetch();
    $validRoles = ['developer', 'vendor_admin', 'site_supervisor', 'engineer', 'labour'];
    if ($member && in_array($member['role'], $validRoles, true) && password_verify($password, $member['password_hash'])) {
        session_regenerate_id(true);
        unset($_SESSION['admin_id'], $_SESSION['admin_email'], $_SESSION['developer_id'], $_SESSION['developer_email'], $_SESSION['developer_name'], $_SESSION['vendor_admin_id'], $_SESSION['vendor_admin_email'], $_SESSION['vendor_admin_name']);
        $_SESSION['login_failures'] = 0;
        unset($_SESSION['login_block_until']);
        if ($member['role'] === 'vendor_admin') {
            $_SESSION['vendor_admin_id'] = (int)$member['id'];
            $_SESSION['vendor_admin_email'] = $member['email'];
            $_SESSION['vendor_admin_name'] = $member['name'];
            db()->prepare('UPDATE team_members SET last_login=NOW() WHERE id=?')->execute([$member['id']]);
            header('Location: index.php'); exit;
        }
        if ($member['role'] === 'developer') {
            $_SESSION['developer_id'] = (int)$member['id'];
            $_SESSION['developer_email'] = $member['email'];
            $_SESSION['developer_name'] = $member['name'];
            db()->prepare('UPDATE team_members SET last_login=NOW() WHERE id=?')->execute([$member['id']]);
            header('Location: index.php'); exit;
        }
        $_SESSION['team_id'] = (int)$member['id'];
        $_SESSION['team_name'] = $member['name'];
        $_SESSION['team_email'] = $member['email'];
        $_SESSION['team_role'] = $member['role'];
        db()->prepare('UPDATE team_members SET last_login=NOW() WHERE id=?')->execute([$member['id']]);
        header('Location: ../team/' . team_dashboard_path($member['role'])); exit;
    }

    $fails = (int)($_SESSION['login_failures'] ?? 0) + 1;
    $_SESSION['login_failures'] = $fails;
    if ($fails >= 5) { $_SESSION['login_block_until'] = time() + 300; $error = 'Too many attempts. Wait five minutes before trying again.'; }
    else $error = 'The email or password is incorrect, or this account is inactive.';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Team Login · Vertex</title><link rel="stylesheet" href="assets/admin.css?v=20261204-teamlogin"><link rel="icon" type="image/svg+xml" href="/favicon.svg?v=4"><meta name="theme-color" content="#22292E">  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=4">
</head><body class="login-page"><form class="login-card" method="post"><img src="../assets/img/vertex-mark.svg" alt="Vertex"><p class="kicker">TEAM ACCESS</p><h1>Sign in</h1><p class="login-intro">Use your Vertex team email and password to access your workspace.</p><?php if($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><label>Email<input type="email" name="email" autocomplete="username" required maxlength="190" placeholder="you@example.com"></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button type="submit" class="login-button">Log in</button><small>Accounts are created by an administrator or developer.</small><a class="back-site" href="../index.php">← Back to website</a></form></body></html>
