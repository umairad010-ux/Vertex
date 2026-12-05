<?php
require_once __DIR__ . '/../includes/bootstrap.php';
admin_required();
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 $action=(string)($_POST['action']??'');
 if($action==='delete'){
  $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT);
  if($id)db()->prepare('DELETE FROM services WHERE id=?')->execute([$id]);
  header('Location: services.php?done=deleted');exit;
 }
 if($action==='toggle'){
  $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT);
  if($id)db()->prepare('UPDATE services SET active=1-active WHERE id=?')->execute([$id]);
  header('Location: services.php?done=updated');exit;
 }
 if($action==='save'){
  $id=(int)($_POST['id']??0);$title=trim((string)($_POST['title']??''));$description=trim((string)($_POST['description']??''));$sort=(int)($_POST['sort_order']??0);$active=isset($_POST['active'])?1:0;
  if($title===''||strlen($title)>180)$error='Title is required and must be under 180 characters.';
  elseif($description==='')$error='Please add a description.';
  else{
   $slug=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',$title),'-')) ?: 'service';
   $check=db()->prepare('SELECT id FROM services WHERE slug=? AND id<>?');$check->execute([$slug,$id]);
   if($check->fetch())$slug.='-'.substr(bin2hex(random_bytes(3)),0,6);
   if($id)db()->prepare('UPDATE services SET title=?,slug=?,description=?,sort_order=?,active=? WHERE id=?')->execute([$title,$slug,$description,$sort,$active,$id]);
   else db()->prepare('INSERT INTO services(title,slug,description,sort_order,active) VALUES(?,?,?,?,?)')->execute([$title,$slug,$description,$sort,$active]);
   header('Location: services.php?done=saved');exit;
  }
 }
}
$edit=null;if(isset($_GET['edit'])){$q=db()->prepare('SELECT * FROM services WHERE id=?');$q->execute([(int)$_GET['edit']]);$edit=$q->fetch()?:null;}
$rows=db()->query('SELECT * FROM services ORDER BY sort_order ASC,id ASC')->fetchAll();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Services · Vertex Admin</title><link rel="stylesheet" href="assets/admin.css?v=20261204-team">  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=4">
  <link rel="shortcut icon" href="/favicon.svg?v=4">
  <link rel="apple-touch-icon" href="/favicon.svg?v=4">
  <meta name="theme-color" content="#22292E">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=4">
</head><body><header class="admin-header"><a class="admin-brand" href="index.php"><img src="../assets/img/vertex-mark.svg" alt=""><span class="brand-name">VERTEX</span><span class="brand-admin">ADMIN</span></a><button class="admin-menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="admin-nav-panel"><span></span><span></span><span></span></button><div class="admin-nav-panel" id="admin-nav-panel"><nav class="admin-sidebar-nav"><span class="sidebar-label">WORKSPACE</span><a href="index.php">▦ <span>Dashboard</span></a><a href="projects.php">▧ <span>Projects</span></a><a href="services.php">◇ <span>Services</span></a><a href="inquiries.php">✉ <span>Enquiries</span></a><a href="testimonials.php">☆ <span>Testimonials</span></a><?php if (is_operations_account()): ?><a href="site-operations.php">⌂ <span>Site Operations</span></a><?php endif; ?><?php if (is_developer_account()): ?><a href="settings.php">⚙ <span>Website settings</span></a><?php endif; ?><?php if (is_developer_account()): ?><a href="team.php">♙ <span>Team management</span></a><?php endif; ?></nav><div class="sidebar-bottom"><a href="../index.php" target="_blank">↗ <span>View website</span></a><a href="logout.php">⇥ <span>Log out</span></a></div></div></header><main class="admin-main"><div class="admin-heading"><div><p class="kicker">CONTENT MANAGEMENT</p><h1>Services</h1><p>Manage the services displayed on your website.</p></div><a class="action-button" href="services.php">+ New service</a></div><?php if($error):?><div class="error"><?=h($error)?></div><?php endif;?><?php if(isset($_GET['done'])):?><p class="form-feedback success">Service changes saved.</p><?php endif;?><section class="panel"><h2><?= $edit?'Edit service':'Add service' ?></h2><form method="post" class="project-form"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>"><div class="form-grid"><label>Service title *<input name="title" maxlength="180" value="<?=h($edit['title']??'')?>" required></label><label>Display order<input name="sort_order" type="number" value="<?= (int)($edit['sort_order']??0) ?>"></label><label class="wide">Description *<textarea name="description" rows="4" required><?=h($edit['description']??'')?></textarea></label><label class="check-label"><input type="checkbox" name="active" <?=(!isset($edit)||$edit['active'])?'checked':''?>> Show on website</label></div><div class="form-actions"><button class="action-button" type="submit"><?= $edit?'Update service':'Add service' ?></button></div></form></section><section class="panel"><div class="panel-head"><h2>Service list</h2><span><?=count($rows)?> services</span></div><div class="table-wrap"><table><thead><tr><th>Order</th><th>Service</th><th>Description</th><th>Visibility</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as $s):?><tr><td><?= (int)$s['sort_order']?></td><td><strong><?=h($s['title'])?></strong></td><td><?=h(mb_strimwidth($s['description'],0,110,'…'))?></td><td><?= $s['active']?'Active':'Hidden' ?></td><td class="actions"><a href="services.php?edit=<?=(int)$s['id']?>">Edit</a><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=(int)$s['id']?>"><button class="secondary-button" type="submit"><?= $s['active']?'Hide':'Show' ?></button></form><form method="post" onsubmit="return confirm('Delete this service?')"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$s['id']?>"><button class="danger-button" type="submit">Delete</button></form></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="5">No services yet. Add your first service above.</td></tr><?php endif;?></tbody></table></div></section></main><script>
(function(){var header=document.querySelector('.admin-header'),toggle=document.querySelector('.admin-menu-toggle');if(!header||!toggle)return;toggle.addEventListener('click',function(){var open=header.classList.toggle('menu-open');toggle.setAttribute('aria-expanded',open?'true':'false');toggle.setAttribute('aria-label',open?'Close navigation menu':'Open navigation menu');});document.addEventListener('keydown',function(e){if(e.key==='Escape'&&header.classList.contains('menu-open')){header.classList.remove('menu-open');toggle.setAttribute('aria-expanded','false');toggle.setAttribute('aria-label','Open navigation menu');toggle.focus();}});header.querySelectorAll('.admin-nav-panel a').forEach(function(a){a.addEventListener('click',function(){header.classList.remove('menu-open');toggle.setAttribute('aria-expanded','false');});});})();
</script></body></html>