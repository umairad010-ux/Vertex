<?php
$pageTitle = 'Services | Vertex Construction & Engineering | Established 1986';
$servicesDB = [];
if (is_file(__DIR__ . '/config.php')) {
    try {
        $cfg = require __DIR__ . '/config.php';
        $pdo = new PDO(
            'mysql:host=' . $cfg['db_host'] . ';dbname=' . $cfg['db_name'] . ';charset=utf8mb4',
            $cfg['db_user'],
            $cfg['db_pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );
        $servicesDB = $pdo->query('SELECT title,description FROM services WHERE active=1 ORDER BY sort_order,id')->fetchAll();
    } catch (Throwable $e) {
        error_log('Services page query failed: ' . $e->getMessage());
    }
}

$services = [
    ['01', 'Construction & Civil Works', 'Residential and commercial construction, delivered with careful coordination from groundwork and foundations through structural work and finishing.', 'New houses, commercial buildings, site coordination, construction and finishing'],
    ['02', 'Architectural Design', 'Architectural design that considers function, context, detail and the people who will use the space.', 'Concept development, layouts, design coordination and detailing'],
    ['03', 'Engineering & Planning', 'Practical engineering and project planning to support informed decisions from the earliest stage.', 'Technical coordination, project planning, documentation and feasibility support'],
    ['04', 'Renovation & Fit-outs', 'Upgrade, reconfigure and renew existing spaces with a considered approach to their condition and intended use.', 'Interior upgrades, refurbishment, fit-outs, repairs and remodeling'],
    ['05', 'Interior Design', 'Interior design focused on making residential and commercial spaces comfortable, functional and considered.', 'Interior concepts, space planning, finishes and design coordination']
];

if ($servicesDB) {
    $services = [];
    foreach ($servicesDB as $i => $r) {
        $services[] = [str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT), $r['title'], $r['description'], ''];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="Explore Vertex Construction & Engineering services: residential and commercial construction, architectural design, engineering, interior design and renovations in Islamabad and Rawalpindi. Established 1986.">
<title><?= htmlspecialchars($pageTitle) ?></title>
<link rel="stylesheet" href="assets/css/style.css?v=20261201-theme1">
<link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3">
<link rel="shortcut icon" href="/favicon.svg?v=3">
<link rel="apple-touch-icon" href="/favicon.svg?v=3">
<meta name="theme-color" content="#22292E">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php"><img src="assets/img/vertex-mark.svg" alt="Vertex logo"><span class="brand-name">VERTEX <small>CONSTRUCTION &amp; ENGINEERING</small></span></a>
    <button class="menu-toggle" aria-expanded="false" aria-controls="main-nav" aria-label="Toggle navigation"><span></span><span></span></button>
    <nav id="main-nav" class="main-nav"><a href="index.php">Home</a><a href="about.php">About</a><a href="services.php">Services</a><a href="projects.php">Projects</a><a class="nav-cta" href="contact.php">Let's Build <span>↗</span></a></nav>
</header>
<main>
    <section class="subhero">
        <span class="eyebrow"><span class="orange-line"></span> OUR CAPABILITIES · ESTABLISHED 1986</span>
        <h1>Building, design<br><span>and engineering.</span></h1>
        <p>Vertex Construction &amp; Engineering provides construction, design, engineering and renovation services across Islamabad and Rawalpindi.</p>
    </section>
    <section class="page-content">
        <div class="service-detail-grid">
            <?php foreach ($services as $s): ?>
                <article class="service-detail">
                    <span class="num"><?= htmlspecialchars($s[0]) ?> / SERVICE</span>
                    <h2><?= htmlspecialchars($s[1]) ?></h2>
                    <p><?= htmlspecialchars($s[2]) ?></p>
                    <?php if ($s[3]): ?><p><strong>Capabilities:</strong> <?= htmlspecialchars($s[3]) ?></p><?php endif; ?>
                    <a class="underlined-link" href="contact.php">Discuss this service <span>↗</span></a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="statement"><p>Have a brief in mind?<br><span>Let's make a plan.</span></p><a href="contact.php" class="button button-light">Request a consultation ↗</a></section>
</main>
<footer class="footer">
    <div class="footer-brand"><img src="assets/img/vertex-mark.svg" alt=""><span>VERTEX <small>CONSTRUCTION &amp; ENGINEERING</small></span></div>
    <span>Established 1986 · Islamabad &amp; Rawalpindi · © <?= date('Y') ?> Vertex.</span>
    <a class="footer-login" href="admin/login.php">Admin Login <span>↗</span></a>
    <a href="#">Back to top ↑</a>
</footer>
<script src="assets/js/main.js"></script>
</body>
</html>