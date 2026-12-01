<?php
// One-time admin creator. Delete this file from hosting after setup.
require_once __DIR__ . '/../includes/bootstrap.php';
if ((int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0) { http_response_code(403); exit('Administrator setup is closed. Delete this setup file from hosting.'); }
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 $email=strtolower(trim((string)($_POST['email']??'')));
 $password=(string)($_POST['password']??'');
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190)$error='Enter a valid email address.';
 elseif(strlen($password)<12)$error='Password must be at least 12 characters.';
 else {
  try{$stmt=db()->prepare('INSERT INTO admins(email,password_hash) VALUES(?,?)');$stmt->execute([$email,password_hash($password,PASSWORD_DEFAULT)]);echo 'Admin created. Delete admin/setup.php from your hosting immediately, then sign in.';exit;}
  catch(PDOException $e){$error='Could not create account. Check the database setup.';}
 }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Initial Admin Setup · Vertex</title><link rel="stylesheet" href="assets/admin.css"></head><body class="login-page"><form class="login-card" method="post"><img src="../assets/img/vertex-mark.svg" alt="Vertex"><p class="kicker">ONE-TIME SETUP</p><h1>Create admin</h1><?php if($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><label>Admin email<input type="email" name="email" autocomplete="email" maxlength="190" required></label><label>Strong password (12+ chars)<input type="password" name="password" minlength="12" autocomplete="new-password" required></label><button type="submit" class="login-button">Create admin</button><small>Remove this installer after creating your account.</small></form></body></html>