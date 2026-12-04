<?php
require_once __DIR__ . '/../includes/bootstrap.php';
developer_required();
$roles = ['developer'=>'Developer','vendor_admin'=>'Vendor / Admin','site_supervisor'=>'Site Supervisor','engineer'=>'Engineer','labour'=>'Labour'];
$error = '';
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'save') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $role = (string)($_POST['role'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $active = isset($_POST['active']) ? 1 : 0;
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !isset($roles[$role])) {
            $error = 'Enter a name, valid email and permitted role.';
        } elseif (!$id && strlen($password) < 4) {
            $error = 'New accounts need a password of at least 4 characters.';
        } elseif ($password !== '' && strlen($password) < 4) {
            $error = 'New passwords must contain at least 4 characters.';
        } else {
            try {
                if ($id) {
                    if ($password !== '') {
                        db()->prepare('UPDATE team_members SET name=?,email=?,role=?,active=?,password_hash=? WHERE id=?')->execute([$name,$email,$role,$active,password_hash($password,PASSWORD_DEFAULT),$id]);
                    } else {
                        db()->prepare('UPDATE team_members SET name=?,email=?,role=?,active=? WHERE id=?')->execute([$name,$email,$role,$active,$id]);
                    }
                } else {
                    db()->prepare('INSERT INTO team_members(name,email,role,active,password_hash) VALUES(?,?,?,?,?)')->execute([$name,$email,$role,$active,password_hash($password,PASSWORD_DEFAULT)]);
                }
                header('Location: team.php?saved=1'); exit;
            } catch (PDOException $e) {
                $error = $e->getCode() === '23000' ? 'That email address is already in use.' : 'Unable to save this account. Check the database and try again.';
            }
        }
    } elseif ($action === 'toggle' && $id) {
        db()->prepare('UPDATE team_members SET active=1-active WHERE id=?')->execute([$id]);
        header('Location: team.php'); exit;
    } elseif ($action === 'delete' && $id) {
        db()->prepare('DELETE FROM team_members WHERE id=?')->execute([$id]);
        header('Location: team.php'); exit;
    }
}
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT id,name,email,role,active FROM team_members WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}
$members = db()->query('SELECT id,name,email,role,active,last_login,created_at FROM team_members ORDER BY created_at DESC')->fetchAll();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Team Management · Vertex</title><link rel="stylesheet" href="assets/admin.css?v=20261204-team"><meta name="theme-color" content="#22292E">  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=4">
</head><body><header class="admin-header"><a class="admin-brand" href="index.php"><img src="../assets/img/vertex-mark.svg" alt=""><span class="brand-name">VERTEX</span><span class="brand-admin">ADMIN</span></a><button class="admin-menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="admin-nav-panel"><span></span><span></span><span></span></button><div class="admin-nav-panel" id="admin-nav-panel"><nav class="admin-sidebar-nav"><span class="sidebar-label">WORKSPACE</span><a href="index.php">▦ <span>Dashboard</span></a><a href="projects.php">▧ <span>Projects</span></a><a href="services.php">◇ <span>Services</span></a><a href="inquiries.php">✉ <span>Enquiries</span></a><a href="testimonials.php">☆ <span>Testimonials</span></a><?php if (is_developer_account()): ?><a href="settings.php">⚙ <span>Website settings</span></a><?php endif; ?><?php if (is_developer_account()): ?><a href="team.php">♙ <span>Team management</span></a><?php endif; ?></nav><div class="sidebar-bottom"><a href="../index.php" target="_blank">↗ <span>View website</span></a><a href="logout.php">⇥ <span>Log out</span></a></div></div></header><main class="admin-main"><div class="admin-heading"><div><p class="kicker">ACCESS CONTROL</p><h1>Team management</h1><p>Create accounts, assign roles, reset passwords and disable access.</p></div></div><?php if($error):?><p class="error" role="alert"><?=h($error)?></p><?php endif;?><?php if(isset($_GET['saved'])):?><p class="form-feedback success">Team account saved.</p><?php endif;?><section class="panel"><div class="panel-head"><h2><?=$edit?'Edit team member':'Create team account'?></h2></div><form method="post" class="project-form"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>"><div class="form-grid"><label>Full name<input name="name" required maxlength="150" value="<?=h((string)($edit['name']??''))?>"></label><label>Email address<input type="email" name="email" required maxlength="190" value="<?=h((string)($edit['email']??''))?>"></label><label>Role<select name="role" required><?php foreach($roles as $key=>$label):?><option value="<?=h($key)?>" <?=($edit['role']??'engineer')===$key?'selected':''?>><?=h($label)?></option><?php endforeach;?></select></label><label><?=$edit?'New password (leave blank to keep current)':'Password (minimum 4 characters)'?><input type="password" name="password" minlength="4" autocomplete="new-password" <?=$edit?'':'required'?>></label><label class="check-label"><input type="checkbox" name="active" value="1" <?=!$edit||!empty($edit['active'])?'checked':''?>> Account active</label></div><div class="form-actions"><button class="action-button" type="submit"><?=$edit?'Save changes':'Create account'?></button><?php if($edit):?><a class="secondary-button" href="team.php">Cancel</a><?php endif;?></div></form></section><section class="panel"><div class="panel-head"><h2>Team accounts</h2><span><?=count($members)?> accounts</span></div><?php if(!$members):?><p class="empty">No team accounts created yet.</p><?php else:?><div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last login</th><th>Actions</th></tr></thead><tbody><?php foreach($members as $m):?><tr><td><?=h($m['name'])?></td><td><?=h($m['email'])?></td><td><?=h($roles[$m['role']]??$m['role'])?></td><td><span class="status <?=$m['active']?'approved':'closed'?>"><?=$m['active']?'Active':'Disabled'?></span></td><td><?=h($m['last_login']??'Never')?></td><td class="actions"><a href="team.php?edit=<?=(int)$m['id']?>">Edit / reset</a><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$m['id']?>"><input type="hidden" name="action" value="toggle"><button class="secondary-button" type="submit"><?=$m['active']?'Disable':'Enable'?></button></form><form method="post" onsubmit="return confirm('Permanently delete this team account?')"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$m['id']?>"><input type="hidden" name="action" value="delete"><button class="danger-button" type="submit">Delete</button></form></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section></main><script>(function(){var h=document.querySelector('.admin-header'),t=document.querySelector('.admin-menu-toggle');if(!h||!t)return;t.addEventListener('click',function(){var o=h.classList.toggle('menu-open');t.setAttribute('aria-expanded',o?'true':'false');});})();</script></body></html>