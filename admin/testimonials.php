<?php
require_once __DIR__ . '/../includes/bootstrap.php';
admin_required();
$error='';
$notice='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_check();
    $action=$_POST['action']??'save';
    $id=(int)($_POST['id']??0);

    if(in_array($action,['approve','reject'],true)){
        if($id){
            $status=$action==='approve'?'approved':'rejected';
            db()->prepare('UPDATE testimonials SET status=?,active=? WHERE id=?')->execute([$status,$action==='approve'?1:0,$id]);
        }
        header('Location: testimonials.php');exit;
    }
    if($action==='delete'){
        if($id)db()->prepare('DELETE FROM testimonials WHERE id=?')->execute([$id]);
        header('Location: testimonials.php');exit;
    }

    $name=trim((string)($_POST['client_name']??''));
    $role=trim((string)($_POST['client_role']??''));
    $quote=trim((string)($_POST['quote']??''));
    $sort=(int)($_POST['sort_order']??0);
    $approved=isset($_POST['active'])?1:0;
    $status=$approved?'approved':'pending';

    if($name===''||$quote==='')$error='Client name and testimonial text are required.';
    elseif(strlen($name)>150||strlen($role)>150)$error='Name or role is too long.';
    else{
        if($id)db()->prepare('UPDATE testimonials SET client_name=?,client_role=?,quote=?,active=?,status=?,sort_order=? WHERE id=?')->execute([$name,$role,$quote,$approved,$status,$sort,$id]);
        else db()->prepare('INSERT INTO testimonials(client_name,client_role,quote,active,status,sort_order) VALUES(?,?,?,?,?,?)')->execute([$name,$role,$quote,$approved,$status,$sort]);
        header('Location: testimonials.php?done=1');exit;
    }
}

$edit=null;
if(isset($_GET['edit'])){$q=db()->prepare('SELECT * FROM testimonials WHERE id=?');$q->execute([(int)$_GET['edit']]);$edit=$q->fetch()?:null;}
$rows=db()->query('SELECT * FROM testimonials ORDER BY FIELD(status,"pending","approved","rejected"),sort_order,id DESC')->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Testimonials · Vertex Admin</title><link rel="stylesheet" href="assets/admin.css?v=20261204-team">
<link rel="icon" type="image/svg+xml" href="/favicon.svg?v=4"><link rel="shortcut icon" href="/favicon.svg?v=4"><link rel="apple-touch-icon" href="/favicon.svg?v=4"><meta name="theme-color" content="#22292E">
<style>
.status-pill{display:inline-block;padding:5px 9px;border-radius:99px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}
.status-pending{background:#FFF1D6;color:#885600}.status-approved{background:#E1F5E8;color:#17643A}.status-rejected{background:#FCE4E4;color:#9A2929}
.actions{display:flex;flex-wrap:wrap;gap:7px;align-items:center}.actions form{margin:0}.actions button{white-space:nowrap}
</style></head><body>
<header class="admin-header"><a class="admin-brand" href="index.php"><img src="../assets/img/vertex-mark.svg" alt=""><span class="brand-name">VERTEX</span><span class="brand-admin">ADMIN</span></a><button class="admin-menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="admin-nav-panel"><span></span><span></span><span></span></button><div class="admin-nav-panel" id="admin-nav-panel"><nav class="admin-sidebar-nav"><span class="sidebar-label">WORKSPACE</span><a href="index.php">▦ <span>Dashboard</span></a><a href="projects.php">▧ <span>Projects</span></a><a href="services.php">◇ <span>Services</span></a><a href="inquiries.php">✉ <span>Enquiries</span></a><a href="testimonials.php">☆ <span>Testimonials</span></a><?php if (is_operations_account()): ?><a href="site-operations.php">⌂ <span>Site Operations</span></a><?php endif; ?><?php if (is_developer_account()): ?><a href="settings.php">⚙ <span>Website settings</span></a><?php endif; ?><?php if (is_developer_account()): ?><a href="team.php">♙ <span>Team management</span></a><?php endif; ?></nav><div class="sidebar-bottom"><a href="../index.php" target="_blank">↗ <span>View website</span></a><a href="logout.php">⇥ <span>Log out</span></a></div></div></header>
<main class="admin-main"><div class="admin-heading"><div><p class="kicker">CLIENT FEEDBACK</p><h1>Testimonials moderation</h1><p>Approve feedback before it appears on the public website. Rejected entries remain private.</p></div></div>
<?php if($error):?><div class="error"><?=h($error)?></div><?php endif;?><?php if(isset($_GET['done'])):?><p class="form-feedback success">Testimonial saved.</p><?php endif;?>
<section class="panel"><h2><?= $edit?'Edit testimonial':'Add testimonial'?></h2><form method="post" class="project-form"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)($edit['id']??0)?>"><input type="hidden" name="action" value="save"><div class="form-grid"><label>Client name *<input name="client_name" maxlength="150" value="<?=h($edit['client_name']??'')?>" required></label><label>Role / company<input name="client_role" maxlength="150" value="<?=h($edit['client_role']??'')?>"></label><label class="wide">Quote *<textarea name="quote" rows="5" required><?=h($edit['quote']??'')?></textarea></label><label>Sort order<input name="sort_order" type="number" value="<?=(int)($edit['sort_order']??0)?>"></label><label class="check-label"><input type="checkbox" name="active" <?=($edit&&($edit['status']??'')==='approved')?'checked':''?>> Approve & publish immediately</label></div><div class="form-actions"><button class="action-button" type="submit">Save testimonial</button><?php if($edit):?><a class="secondary-button" href="testimonials.php">Cancel edit</a><?php endif;?></div></form></section>
<section class="panel"><div class="panel-head"><h2>Testimonials inbox</h2><span><?=count($rows)?> total</span></div><div class="table-wrap"><table><thead><tr><th>Client</th><th>Quote</th><th>Moderation</th><th>Actions</th></tr></thead><tbody>
<?php foreach($rows as $t):$status=$t['status']??($t['active']?'approved':'pending');?><tr><td><strong><?=h($t['client_name'])?></strong><br><?=h($t['client_role'])?></td><td><?=h(mb_strimwidth($t['quote'],0,150,'…'))?></td><td><span class="status-pill status-<?=h($status)?>"><?=h(ucfirst($status))?></span></td><td class="actions"><a href="testimonials.php?edit=<?=(int)$t['id']?>">Edit</a>
<?php if($status!=='approved'):?><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?=(int)$t['id']?>"><button class="action-button" type="submit">Accept / Approve</button></form><?php endif;?>
<?php if($status!=='rejected'):?><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?=(int)$t['id']?>"><button class="secondary-button" type="submit">Reject</button></form><?php endif;?>
<form method="post" onsubmit="return confirm('Permanently delete this testimonial?')"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$t['id']?>"><button class="danger-button" type="submit">Delete</button></form></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="4">No testimonials have been entered yet.</td></tr><?php endif;?></tbody></table></div></section></main><script>
(function(){var header=document.querySelector('.admin-header'),toggle=document.querySelector('.admin-menu-toggle');if(!header||!toggle)return;toggle.addEventListener('click',function(){var open=header.classList.toggle('menu-open');toggle.setAttribute('aria-expanded',open?'true':'false');toggle.setAttribute('aria-label',open?'Close navigation menu':'Open navigation menu');});document.addEventListener('keydown',function(e){if(e.key==='Escape'&&header.classList.contains('menu-open')){header.classList.remove('menu-open');toggle.setAttribute('aria-expanded','false');toggle.setAttribute('aria-label','Open navigation menu');toggle.focus();}});header.querySelectorAll('.admin-nav-panel a').forEach(function(a){a.addEventListener('click',function(){header.classList.remove('menu-open');toggle.setAttribute('aria-expanded','false');});});})();
</script></body></html>