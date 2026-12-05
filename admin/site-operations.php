<?php
require_once __DIR__ . '/../includes/bootstrap.php';
operations_required();

$error = '';
$setupNeeded = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $kind = (string)($_POST['kind'] ?? '');
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
    $status = (string)($_POST['status'] ?? '');
    try {
        if (!$id || $id < 1) {
            $error = 'Invalid record selected.';
        } elseif ($kind === 'issue' && in_array($status, ['open','in_progress','resolved'], true)) {
            db()->prepare('UPDATE site_issues SET status=? WHERE id=?')->execute([$status, $id]);
            header('Location: site-operations.php?updated=1#issues'); exit;
        } elseif ($kind === 'material' && in_array($status, ['pending','approved','rejected','delivered'], true)) {
            db()->prepare('UPDATE site_material_requests SET status=? WHERE id=?')->execute([$status, $id]);
            header('Location: site-operations.php?updated=1#materials'); exit;
        } else {
            $error = 'Invalid update request.';
        }
    } catch (PDOException $e) {
        $setupNeeded = true;
    }
}

$reports = $issues = $materials = [];
$counts = ['reports'=>0,'open_issues'=>0,'pending_materials'=>0];
try {
    $reports = db()->query("SELECT r.*, p.title AS project_title, t.name AS supervisor_name
        FROM site_daily_reports r
        LEFT JOIN projects p ON p.id=r.project_id
        LEFT JOIN team_members t ON t.id=r.supervisor_id
        ORDER BY r.work_date DESC, r.id DESC LIMIT 100")->fetchAll();
    $issues = db()->query("SELECT i.*, p.title AS project_title, t.name AS supervisor_name
        FROM site_issues i
        LEFT JOIN projects p ON p.id=i.project_id
        LEFT JOIN team_members t ON t.id=i.supervisor_id
        ORDER BY FIELD(i.priority,'urgent','high','normal','low'), i.created_at DESC LIMIT 100")->fetchAll();
    $materials = db()->query("SELECT m.*, p.title AS project_title, t.name AS supervisor_name
        FROM site_material_requests m
        LEFT JOIN projects p ON p.id=m.project_id
        LEFT JOIN team_members t ON t.id=m.supervisor_id
        ORDER BY m.created_at DESC LIMIT 100")->fetchAll();
    $counts['reports'] = (int)db()->query('SELECT COUNT(*) FROM site_daily_reports')->fetchColumn();
    $counts['open_issues'] = (int)db()->query("SELECT COUNT(*) FROM site_issues WHERE status <> 'resolved'")->fetchColumn();
    $counts['pending_materials'] = (int)db()->query("SELECT COUNT(*) FROM site_material_requests WHERE status='pending'")->fetchColumn();
} catch (PDOException $e) {
    $setupNeeded = true;
}
function op_status(string $value): string {
    return ucwords(str_replace('_', ' ', $value));
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Site Operations · Vertex Admin</title><link rel="stylesheet" href="assets/admin.css?v=20261205-operations">
<link rel="icon" type="image/svg+xml" href="/favicon.svg?v=4"><meta name="theme-color" content="#22292E">
<style>
.ops-tabs{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 22px}.ops-tabs a{padding:10px 15px;border:1px solid var(--line,#dfe3e6);border-radius:9px;text-decoration:none;color:inherit;font-weight:600}.ops-table{min-width:850px}.ops-table td{vertical-align:top}.ops-table small{display:block;color:var(--muted,#68737a);margin-top:4px}.ops-update{display:flex;gap:7px;align-items:center}.ops-update select{max-width:145px}.ops-empty{padding:20px;color:var(--muted,#68737a)}.ops-note{padding:15px 18px;border-radius:10px;background:#fff4e8;border:1px solid #f2d4b4;margin-bottom:20px;color:#71421f}.ops-count{font-size:12px;color:var(--muted,#68737a)}
</style></head>
<body><header class="admin-header">
<a class="admin-brand" href="index.php"><img src="../assets/img/vertex-mark.svg" alt=""><span class="brand-name">VERTEX</span><span class="brand-admin">ADMIN</span></a>
<button class="admin-menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="admin-nav-panel"><span></span><span></span><span></span></button>
<div class="admin-nav-panel" id="admin-nav-panel"><nav class="admin-sidebar-nav"><span class="sidebar-label">WORKSPACE</span>
<a href="index.php">▦ <span>Dashboard</span></a><a href="projects.php">▧ <span>Projects</span></a><a href="services.php">◇ <span>Services</span></a><a href="inquiries.php">✉ <span>Enquiries</span></a><a href="testimonials.php">☆ <span>Testimonials</span></a>
<a href="site-operations.php" aria-current="page">⌂ <span>Site Operations</span></a>
<?php if (is_developer_account()): ?><a href="settings.php">⚙ <span>Website settings</span></a><a href="team.php">♙ <span>Team management</span></a><?php endif; ?>
</nav><div class="sidebar-bottom"><a href="../index.php" target="_blank">↗ <span>View website</span></a><a href="logout.php">⇥ <span>Log out</span></a></div></div></header>
<main class="admin-main"><div class="admin-heading"><div><p class="kicker">PROJECT DELIVERY</p><h1>Site Operations</h1><p>Review site supervisor reports, issues and material requests.</p></div></div>
<?php if($setupNeeded): ?><div class="ops-note"><strong>Database setup required.</strong><br>Import <code>database/site_supervisor_migration.sql</code> into your website database using phpMyAdmin. Then reload this page.</div><?php endif; ?>
<?php if($error): ?><div class="error"><?=h($error)?></div><?php endif; ?>
<?php if(isset($_GET['updated'])): ?><p class="form-feedback success">The status was updated.</p><?php endif; ?>
<section class="stat-grid manager-stats"><article class="stat"><span>Daily reports</span><strong><?=$counts['reports']?></strong></article><article class="stat"><span>Unresolved issues</span><strong><?=$counts['open_issues']?></strong></article><article class="stat"><span>Pending material requests</span><strong><?=$counts['pending_materials']?></strong></article></section>
<nav class="ops-tabs"><a href="#reports">Daily Reports</a><a href="#issues">Site Issues</a><a href="#materials">Material Requests</a></nav>
<section class="panel" id="reports"><div class="panel-head"><div><h2>Daily Site Reports</h2><p class="ops-count">Latest 100 reports submitted by supervisors</p></div></div>
<?php if(!$reports): ?><p class="ops-empty">No daily reports have been submitted yet.</p><?php else: ?><div class="table-wrap"><table class="ops-table"><thead><tr><th>Date / Project</th><th>Supervisor</th><th>Workers</th><th>Work completed</th><th>Planned work</th><th>Delays / Notes</th></tr></thead><tbody>
<?php foreach($reports as $r): ?><tr><td><strong><?=h((string)$r['work_date'])?></strong><small><?=h((string)($r['project_title']??'Project unavailable'))?></small></td><td><?=h((string)($r['supervisor_name']??'Unknown'))?></td><td><?= (int)$r['workers_present']?></td><td><?=nl2br(h((string)$r['work_completed']))?></td><td><?=nl2br(h((string)$r['planned_work']))?></td><td><?php if($r['delays']): ?><strong>Delay:</strong> <?=nl2br(h((string)$r['delays']))?><br><?php endif; ?><?=nl2br(h((string)($r['notes']??'')))?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<section class="panel" id="issues"><div class="panel-head"><div><h2>Site Issues</h2><p class="ops-count">Review and update issue progress</p></div></div>
<?php if(!$issues): ?><p class="ops-empty">No site issues have been submitted.</p><?php else: ?><div class="table-wrap"><table class="ops-table"><thead><tr><th>Issue</th><th>Project / Supervisor</th><th>Priority</th><th>Reported</th><th>Status</th><th>Update</th></tr></thead><tbody>
<?php foreach($issues as $i): ?><tr><td><strong><?=h((string)$i['title'])?></strong><small><?=nl2br(h((string)$i['description']))?></small></td><td><?=h((string)($i['project_title']??'Project unavailable'))?><small><?=h((string)($i['supervisor_name']??'Unknown'))?></small></td><td><?=h(op_status((string)$i['priority']))?></td><td><?=h((string)$i['created_at'])?></td><td><span class="status <?=h((string)$i['status'])?>"><?=h(op_status((string)$i['status']))?></span></td><td><form method="post" class="ops-update"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="kind" value="issue"><input type="hidden" name="id" value="<?=(int)$i['id']?>"><select name="status"><option value="open" <?=$i['status']==='open'?'selected':''?>>Open</option><option value="in_progress" <?=$i['status']==='in_progress'?'selected':''?>>In progress</option><option value="resolved" <?=$i['status']==='resolved'?'selected':''?>>Resolved</option></select><button class="secondary-button" type="submit">Save</button></form></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<section class="panel" id="materials"><div class="panel-head"><div><h2>Material Requests</h2><p class="ops-count">Approve, reject or mark requests as delivered</p></div></div>
<?php if(!$materials): ?><p class="ops-empty">No material requests have been submitted.</p><?php else: ?><div class="table-wrap"><table class="ops-table"><thead><tr><th>Material</th><th>Project / Supervisor</th><th>Quantity</th><th>Needed by</th><th>Notes</th><th>Status</th><th>Update</th></tr></thead><tbody>
<?php foreach($materials as $m): ?><tr><td><strong><?=h((string)$m['item'])?></strong></td><td><?=h((string)($m['project_title']??'Project unavailable'))?><small><?=h((string)($m['supervisor_name']??'Unknown'))?></small></td><td><?=h((string)$m['quantity'])?></td><td><?=h((string)($m['needed_by']??'—'))?></td><td><?=nl2br(h((string)($m['notes']??'')))?></td><td><span class="status <?=h((string)$m['status'])?>"><?=h(op_status((string)$m['status']))?></span></td><td><form method="post" class="ops-update"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="kind" value="material"><input type="hidden" name="id" value="<?=(int)$m['id']?>"><select name="status"><option value="pending" <?=$m['status']==='pending'?'selected':''?>>Pending</option><option value="approved" <?=$m['status']==='approved'?'selected':''?>>Approved</option><option value="rejected" <?=$m['status']==='rejected'?'selected':''?>>Rejected</option><option value="delivered" <?=$m['status']==='delivered'?'selected':''?>>Delivered</option></select><button class="secondary-button" type="submit">Save</button></form></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
</main><script>(function(){var header=document.querySelector('.admin-header'),toggle=document.querySelector('.admin-menu-toggle');if(!header||!toggle)return;toggle.addEventListener('click',function(){var open=header.classList.toggle('menu-open');toggle.setAttribute('aria-expanded',open?'true':'false');});document.addEventListener('keydown',function(e){if(e.key==='Escape'){header.classList.remove('menu-open');toggle.setAttribute('aria-expanded','false');}});header.querySelectorAll('.admin-nav-panel a').forEach(function(a){a.addEventListener('click',function(){header.classList.remove('menu-open');toggle.setAttribute('aria-expanded','false');});});})();</script></body></html>