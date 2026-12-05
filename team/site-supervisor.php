<?php
require_once __DIR__ . '/../includes/bootstrap.php';
team_required('site_supervisor');

$supervisorId = (int)$_SESSION['team_id'];
$pdo = db();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $projectId = (int)($_POST['project_id'] ?? 0);
    $projectCheck = $pdo->prepare("SELECT id FROM projects WHERE id = ? AND status = 'published' LIMIT 1");
    $projectCheck->execute([$projectId]);
    if (!$projectCheck->fetch()) {
        $errors[] = 'Please select a valid published project.';
    } elseif ($action === 'report') {
        $date = (string)($_POST['work_date'] ?? date('Y-m-d'));
        $workers = filter_var($_POST['workers_present'] ?? 0, FILTER_VALIDATE_INT);
        $completed = trim((string)($_POST['work_completed'] ?? ''));
        $planned = trim((string)($_POST['planned_work'] ?? ''));
        $delays = trim((string)($_POST['delays'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $workers === false || $workers < 0 || $workers > 10000 || $completed === '' || $planned === '') {
            $errors[] = 'Enter a valid date, worker count, completed work, and planned work.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO site_daily_reports (project_id, supervisor_id, work_date, workers_present, work_completed, planned_work, delays, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$projectId, $supervisorId, $date, $workers, $completed, $planned, $delays ?: null, $notes ?: null]);
            $success = 'Daily site report submitted.';
        }
    } elseif ($action === 'issue') {
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $priority = (string)($_POST['priority'] ?? 'normal');
        if ($title === '' || $description === '' || !in_array($priority, ['low','normal','high','urgent'], true)) {
            $errors[] = 'Enter an issue title, description, and valid priority.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO site_issues (project_id, supervisor_id, title, description, priority) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$projectId, $supervisorId, $title, $description, $priority]);
            $success = 'Site issue reported.';
        }
    } elseif ($action === 'material') {
        $item = trim((string)($_POST['item'] ?? ''));
        $quantity = trim((string)($_POST['quantity'] ?? ''));
        $neededBy = trim((string)($_POST['needed_by'] ?? ''));
        $notes = trim((string)($_POST['material_notes'] ?? ''));
        if ($item === '' || $quantity === '' || ($neededBy !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $neededBy))) {
            $errors[] = 'Enter the material, quantity, and a valid required date.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO site_material_requests (project_id, supervisor_id, item, quantity, needed_by, notes) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$projectId, $supervisorId, $item, $quantity, $neededBy ?: null, $notes ?: null]);
            $success = 'Material request submitted.';
        }
    } else {
        $errors[] = 'Unknown action. Please try again.';
    }
}

$projects = $pdo->query("SELECT id, title, location FROM projects WHERE status = 'published' ORDER BY title")->fetchAll();
$reportStmt = $pdo->prepare('SELECT r.*, p.title AS project_title FROM site_daily_reports r JOIN projects p ON p.id = r.project_id WHERE r.supervisor_id = ? ORDER BY r.work_date DESC, r.id DESC LIMIT 8');
$reportStmt->execute([$supervisorId]);
$reports = $reportStmt->fetchAll();
$issueStmt = $pdo->prepare('SELECT i.*, p.title AS project_title FROM site_issues i JOIN projects p ON p.id = i.project_id WHERE i.supervisor_id = ? ORDER BY i.id DESC LIMIT 8');
$issueStmt->execute([$supervisorId]);
$issues = $issueStmt->fetchAll();
$materialStmt = $pdo->prepare('SELECT m.*, p.title AS project_title FROM site_material_requests m JOIN projects p ON p.id = m.project_id WHERE m.supervisor_id = ? ORDER BY m.id DESC LIMIT 8');
$materialStmt->execute([$supervisorId]);
$materials = $materialStmt->fetchAll();
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM site_issues WHERE supervisor_id = ? AND status <> 'resolved'");
$countStmt->execute([$supervisorId]);
$openIssues = (int)$countStmt->fetchColumn();
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM site_material_requests WHERE supervisor_id = ? AND status = 'pending'");
$countStmt->execute([$supervisorId]);
$pendingMaterials = (int)$countStmt->fetchColumn();
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM site_daily_reports WHERE supervisor_id = ?');
$countStmt->execute([$supervisorId]);
$totalReports = (int)$countStmt->fetchColumn();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Site Supervisor · Vertex</title>
<link rel="stylesheet" href="../admin/assets/admin.css?v=20261205-supervisor">
<link rel="icon" type="image/svg+xml" href="/favicon.svg?v=4">
<style>
.team-content{max-width:1180px;margin:0 auto}.team-stats{margin-bottom:24px}.team-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;margin:20px 0}.team-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.team-form .full{grid-column:1/-1}.team-form label{display:block;font-weight:600;margin-bottom:6px}.team-form input,.team-form select,.team-form textarea{width:100%;box-sizing:border-box;padding:11px 12px;border:1px solid #d5dadd;border-radius:8px;font:inherit;background:#fff}.team-form textarea{min-height:90px;resize:vertical}.team-form button{border:0;border-radius:8px;padding:12px 18px;background:#e87532;color:#fff;font-weight:700;cursor:pointer}.team-note{padding:12px 15px;border-radius:8px;margin:0 0 16px;background:#eaf5ed;color:#205b31}.team-error{background:#fff0ed;color:#8b2c1d}.team-table{overflow-x:auto}.team-table table{width:100%;border-collapse:collapse;min-width:620px}.team-table th,.team-table td{text-align:left;padding:11px 12px;border-bottom:1px solid #e8ecee}.team-table th{font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#66727a}.team-muted{color:#69757c;font-size:13px}.team-section-title{display:flex;align-items:center;justify-content:space-between;gap:12px}.team-section-title h2{margin:0}@media(max-width:760px){.team-grid{grid-template-columns:1fr}.team-form{grid-template-columns:1fr}.team-form .full{grid-column:auto}.team-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
</head>
<body>
<header class="admin-header"><a class="admin-brand" href="#"><img src="../assets/img/vertex-mark.svg" alt=""><span class="brand-name">VERTEX</span><span class="brand-admin">TEAM</span></a><div class="sidebar-bottom"><a href="../admin/logout.php">⇥ <span>Log out</span></a></div></header>
<main class="admin-main"><div class="team-content">
<div class="admin-heading"><div><p class="kicker">TEAM WORKSPACE</p><h1>Site Supervisor</h1><p>Welcome, <?= h((string)($_SESSION['team_name'] ?? 'Team member')) ?>. Record site progress and raise requests.</p></div></div>
<?php if ($success): ?><div class="team-note"><?= h($success) ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="team-note team-error"><?= h($error) ?></div><?php endforeach; ?>
<?php if (!$projects): ?><div class="team-note team-error">No published projects are available yet. Ask an administrator to publish a project before submitting site updates.</div><?php endif; ?>
<section class="stat-grid team-stats"><article class="stat"><span>Daily reports submitted</span><strong><?= $totalReports ?></strong></article><article class="stat"><span>Open site issues</span><strong><?= $openIssues ?></strong></article><article class="stat"><span>Pending material requests</span><strong><?= $pendingMaterials ?></strong></article><article class="stat"><span>Available projects</span><strong><?= count($projects) ?></strong></article></section>
<div class="team-grid">
<section class="panel"><h2>Daily site report</h2><p class="team-muted">Record completed work, workforce, and the next day's plan.</p>
<form method="post" class="team-form"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="report">
<div class="full"><label for="report-project">Project</label><select id="report-project" name="project_id" required><?php foreach ($projects as $project): ?><option value="<?= (int)$project['id'] ?>"><?= h($project['title'] . ($project['location'] ? ' — ' . $project['location'] : '')) ?></option><?php endforeach; ?></select></div>
<div><label for="work-date">Work date</label><input id="work-date" type="date" name="work_date" value="<?= h(date('Y-m-d')) ?>" required></div><div><label for="workers">Workers present</label><input id="workers" type="number" name="workers_present" min="0" max="10000" value="0" required></div>
<div class="full"><label for="completed">Work completed</label><textarea id="completed" name="work_completed" required></textarea></div><div class="full"><label for="planned">Planned work</label><textarea id="planned" name="planned_work" required></textarea></div><div class="full"><label for="delays">Delays / blockers (optional)</label><textarea id="delays" name="delays"></textarea></div><div class="full"><label for="report-notes">Additional notes (optional)</label><textarea id="report-notes" name="notes"></textarea></div><div class="full"><button type="submit" <?= !$projects ? 'disabled' : '' ?>>Submit daily report</button></div></form></section>
<section class="panel"><h2>Report a site issue</h2><p class="team-muted">Raise a safety, quality, access, or scheduling issue.</p>
<form method="post" class="team-form"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="issue"><div class="full"><label for="issue-project">Project</label><select id="issue-project" name="project_id" required><?php foreach ($projects as $project): ?><option value="<?= (int)$project['id'] ?>"><?= h($project['title']) ?></option><?php endforeach; ?></select></div><div class="full"><label for="issue-title">Issue title</label><input id="issue-title" name="title" maxlength="180" required></div><div class="full"><label for="priority">Priority</label><select id="priority" name="priority"><option value="low">Low</option><option value="normal" selected>Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></div><div class="full"><label for="issue-description">Description</label><textarea id="issue-description" name="description" required></textarea></div><div class="full"><button type="submit" <?= !$projects ? 'disabled' : '' ?>>Submit issue</button></div></form></section>
<section class="panel"><h2>Request materials</h2><p class="team-muted">Send a material requirement for review.</p>
<form method="post" class="team-form"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="material"><div class="full"><label for="material-project">Project</label><select id="material-project" name="project_id" required><?php foreach ($projects as $project): ?><option value="<?= (int)$project['id'] ?>"><?= h($project['title']) ?></option><?php endforeach; ?></select></div><div><label for="item">Material</label><input id="item" name="item" maxlength="180" required></div><div><label for="quantity">Quantity / unit</label><input id="quantity" name="quantity" maxlength="80" placeholder="e.g. 20 bags" required></div><div><label for="needed-by">Needed by (optional)</label><input id="needed-by" type="date" name="needed_by"></div><div class="full"><label for="material-notes">Notes (optional)</label><textarea id="material-notes" name="material_notes"></textarea></div><div class="full"><button type="submit" <?= !$projects ? 'disabled' : '' ?>>Submit material request</button></div></form></section>
<section class="panel"><h2>Workspace guide</h2><ul><li>Daily reports are saved under your team account.</li><li>Issues remain open until reviewed.</li><li>Material requests begin as pending.</li></ul><p class="team-muted">Project assignment controls and management review are the next workflow stage.</p></section>
</div>
<section class="panel"><h2>Recent daily reports</h2><div class="team-table"><table><thead><tr><th>Date</th><th>Project</th><th>Workers</th><th>Completed work</th></tr></thead><tbody><?php if (!$reports): ?><tr><td colspan="4">No reports submitted yet.</td></tr><?php endif; ?><?php foreach ($reports as $report): ?><tr><td><?= h($report['work_date']) ?></td><td><?= h($report['project_title']) ?></td><td><?= (int)$report['workers_present'] ?></td><td><?= h($report['work_completed']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<div class="team-grid"><section class="panel"><h2>Recent site issues</h2><div class="team-table"><table><thead><tr><th>Issue</th><th>Project</th><th>Priority</th><th>Status</th></tr></thead><tbody><?php if (!$issues): ?><tr><td colspan="4">No issues reported.</td></tr><?php endif; ?><?php foreach ($issues as $issue): ?><tr><td><?= h($issue['title']) ?></td><td><?= h($issue['project_title']) ?></td><td><?= h(ucfirst($issue['priority'])) ?></td><td><?= h(str_replace('_',' ',ucfirst($issue['status']))) ?></td></tr><?php endforeach; ?></tbody></table></div></section><section class="panel"><h2>Recent material requests</h2><div class="team-table"><table><thead><tr><th>Material</th><th>Project</th><th>Quantity</th><th>Status</th></tr></thead><tbody><?php if (!$materials): ?><tr><td colspan="4">No material requests submitted.</td></tr><?php endif; ?><?php foreach ($materials as $material): ?><tr><td><?= h($material['item']) ?></td><td><?= h($material['project_title']) ?></td><td><?= h($material['quantity']) ?></td><td><?= h(ucfirst($material['status'])) ?></td></tr><?php endforeach; ?></tbody></table></div></section></div>
</div></main>
</body></html>
