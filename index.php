<?php
declare(strict_types=1);

// Start a secure session for the homepage enquiry form (supports HTTPS behind hosting proxies).
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
    || (strpos((string)($_SERVER['HTTP_CF_VISITOR'] ?? ''), '"scheme":"https"') !== false);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly'=>true,'secure'=>$isHttps,'samesite'=>'Lax','path'=>'/']);
    session_start();
}
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
$homeFormFeedback = isset($_GET['sent']) ? 'Thanks — your enquiry has been sent. Our team will follow up.' : '';
$homeFormError = isset($_GET['error']) ? match ($_GET['error']) {
    'invalid' => 'Please check your name, contact details and message, then try again.',
    'slow' => 'Please wait a few minutes before sending another enquiry.',
    'csrf' => 'Your form session expired. Refresh the page and try again.',
    default => 'We could not send your enquiry right now. Please try again later.',
} : '';
$pageTitle = 'Vertex Construction & Engineering | Established 1986 | Islamabad & Rawalpindi';
$siteSettings=[];$dbServices=[];$dbTestimonials=[];$dbProjects=[];
if(is_file(__DIR__.'/config.php')){try{$cfg=require __DIR__.'/config.php';$pdo=new PDO('mysql:host='.$cfg['db_host'].';dbname='.$cfg['db_name'].';charset=utf8mb4',$cfg['db_user'],$cfg['db_pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);foreach($pdo->query('SELECT setting_key,setting_value FROM settings')->fetchAll() as $v)$siteSettings[$v['setting_key']]=$v['setting_value'];$dbServices=$pdo->query('SELECT title,description FROM services WHERE active=1 ORDER BY sort_order,id LIMIT 8')->fetchAll();$dbTestimonials=$pdo->query('SELECT client_name,client_role,quote FROM testimonials WHERE active=1 ORDER BY sort_order,id DESC LIMIT 6')->fetchAll();$dbProjects=$pdo->query("SELECT title,category,CASE WHEN media_type='url' THEN media_url ELSE cover_image END AS cover_image FROM projects WHERE status='published' AND (cover_image<>'' OR (media_type='url' AND media_url IS NOT NULL AND media_url<>'')) ORDER BY featured DESC,created_at DESC LIMIT 3")->fetchAll();}catch(Throwable $e){error_log('Homepage CMS load failed: '.$e->getMessage());}}
$companyName=$siteSettings['company_name']??'Vertex Construction & Engineering';$companyTagline=$siteSettings['company_tagline']??'Established 1986 • Islamabad & Rawalpindi';$companyWhatsapp=preg_replace('/[^0-9]/','',(string)($siteSettings['whatsapp_number']??''));

$services = [
 ['01','Construction & Civil Works','Construction of new houses and commercial buildings, delivered with care and attention to quality.'],
 ['02','Architectural Design','Architectural design shaped around your vision, site and practical requirements.'],
 ['03','Engineering & Planning','Practical engineering and thoughtful planning to support well-coordinated projects.'],
 ['04','Renovation & Fit-outs','Renovation, remodeling and fit-out work to improve and transform existing spaces.'],
 ['05','Interior Design','Interior solutions that bring together comfort, function and considered design.'],
];
if($dbServices){$services=[];foreach($dbServices as $i=>$s)$services[]=[str_pad((string)($i+1),2,'0',STR_PAD_LEFT),$s['title'],$s['description']];}
$projects = [
 ['Commercial','Commercial spaces','https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1000&q=85'],
 ['Residential','Modern residences','https://images.unsplash.com/photo-1600607914540-4e6f5f2b1a9a?auto=format&fit=crop&w=1000&q=85'],
 ['Infrastructure','Built environment','https://images.unsplash.com/photo-1541888946425-d81bb19240f5?auto=format&fit=crop&w=1000&q=85'],
];
if($dbProjects){$projects=[];foreach($dbProjects as $p)$projects[]=[($p['category']?:'Project'),$p['title'],$p['cover_image']];}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Established in 1986, Vertex Construction & Engineering provides residential and commercial construction, architectural design, engineering, interior works and renovations in Islamabad and Rawalpindi, Pakistan.">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css?v=20261201-theme1">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=4">
  <link rel="shortcut icon" href="/favicon.svg?v=4">
  <link rel="apple-touch-icon" href="/favicon.svg?v=4">
  <meta name="theme-color" content="#22292E">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=4">
</head>
<body>
<header class="site-header">
  <a class="brand" href="#home" aria-label="Vertex Construction and Engineering home">
    <img src="assets/img/vertex-mark.svg" alt="Vertex logo">
    <span class="brand-name">VERTEX <small>CONSTRUCTION &amp; ENGINEERING</small></span>
  </a>
  <button class="menu-toggle" aria-expanded="false" aria-controls="main-nav" aria-label="Toggle navigation"><span></span><span></span></button>
  <nav id="main-nav" class="main-nav">
    <a href="#home">Home</a><a href="about.php">About</a><a href="services.php">Services</a><a href="projects.php">Projects</a>
    <a class="nav-cta" href="contact.php">Let's Build <span>↗</span></a>
  </nav>
</header>
<main>
<section class="hero" id="home">
  <div class="hero-bg"></div>
  <div class="hero-content">
    <p class="eyebrow"><span class="orange-line"></span> <?= htmlspecialchars(strtoupper($companyTagline), ENT_QUOTES, 'UTF-8') ?></p>
    <h1>Building Excellence<br><span>Since 1986.</span></h1>
    <p class="hero-copy">Established in 1986, Vertex Construction &amp; Engineering delivers residential and commercial construction, architectural design, engineering, interior works and renovations across Islamabad and Rawalpindi.</p>
    <div class="hero-actions"><a href="projects.php" class="button button-orange">Explore our work <span>↗</span></a><a href="#services" class="text-link">Discover what we do <span>↓</span></a></div>
    <div class="hero-proof"><div class="proof-mark">40</div><span>Established in 1986<br>Serving Islamabad &amp; Rawalpindi</span></div>
  </div>
  <div class="hero-side-label">ESTABLISHED 1986&nbsp; / &nbsp;ISLAMABAD&nbsp; / &nbsp;RAWALPINDI</div>
</section>
<section class="intro section" id="about">
  <div class="section-kicker">01 / WHO WE ARE</div>
  <div class="intro-body"><h2>Experience you can trust.<br><span>Quality built to last.</span></h2><p>Established in 1986, Vertex Construction &amp; Engineering has been providing civil works and construction services in Islamabad and Rawalpindi. Our work includes new houses, commercial buildings, interior works, renovations and remodeling. We bring experience, careful planning and attention to detail to every project.</p><a class="underlined-link" href="about.php">Discover Vertex <span>↗</span></a></div>
</section>
<section class="services section" id="services">
  <div class="section-head"><div><div class="section-kicker">02 / WHAT WE DO</div><h2>From foundations<br><span>to finishing touches.</span></h2></div><p>Residential and commercial construction, design, engineering, interiors and renovation services across Islamabad and Rawalpindi.</p></div>
  <div class="service-grid"><?php foreach ($services as $service): ?><article class="service-card"><span class="service-number"><?= htmlspecialchars($service[0]) ?></span><div class="service-icon">↗</div><h3><?= htmlspecialchars($service[1]) ?></h3><p><?= htmlspecialchars($service[2]) ?></p><a href="#contact" aria-label="Discuss <?= htmlspecialchars($service[1]) ?>">Explore <span>↗</span></a></article><?php endforeach; ?></div>
</section>
<section class="projects section" id="projects">
  <div class="section-head"><div><div class="section-kicker">03 / SELECTED WORK</div><h2>Work built on<br><span>experience.</span></h2></div><p>Explore selected work from our residential, commercial, interior and renovation capabilities.</p></div>
  <div class="project-grid"><?php foreach ($projects as $i=>$project): ?><article class="project-card"><div class="project-image"><img src="<?= htmlspecialchars($project[2], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($project[1]) ?>" loading="lazy"><span class="project-arrow">↗</span></div><div class="project-meta"><span><?= htmlspecialchars($project[0]) ?></span><h3><?= htmlspecialchars($project[1]) ?></h3></div></article><?php endforeach; ?></div>
  <p class="portfolio-note"><?= $dbProjects?'Portfolio highlights are managed in the admin panel.':'Illustrative images are shown here. Add verified Vertex project photographs and descriptions through the admin panel.' ?></p>
</section>
<section class="statement"><div class="statement-symbol">V</div><p>Experience since 1986.<br><span>Built for what comes next.</span></p><a href="contact.php" class="button button-light">Start a conversation <span>↗</span></a></section>
<?php if($dbTestimonials): ?><section class="testimonials section"><div class="section-kicker">CLIENT FEEDBACK</div><div class="section-head"><div><h2>Built on <span>relationships.</span></h2></div><p>Feedback shared by clients about their experience working with Vertex.</p></div><div class="testimonial-grid"><?php foreach($dbTestimonials as $t): ?><article class="testimonial-card"><div class="quote-mark">“</div><p><?= htmlspecialchars($t['quote'],ENT_QUOTES,'UTF-8') ?></p><strong><?= htmlspecialchars($t['client_name'],ENT_QUOTES,'UTF-8') ?></strong><?php if($t['client_role']): ?><small><?= htmlspecialchars($t['client_role'],ENT_QUOTES,'UTF-8') ?></small><?php endif; ?></article><?php endforeach; ?></div></section><?php endif; ?>
<section class="contact section" id="contact"><div class="section-kicker">04 / ISLAMABAD &amp; RAWALPINDI</div><div class="contact-wrap"><div><h2>Your project.<br><span>Our experience.</span></h2><p>Planning a new house, commercial building, interior project or renovation? Tell us about your requirements and the Vertex team will be in touch.</p></div><form class="contact-form" action="/contact.php" method="post"><input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="return_to" value="home"><label class="honeypot" aria-hidden="true">Leave empty<input name="website" tabindex="-1" autocomplete="off"></label><?php if ($homeFormFeedback): ?><div class="form-feedback success" role="status" aria-live="polite"><?= htmlspecialchars($homeFormFeedback, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><?php if ($homeFormError): ?><div class="form-feedback error" role="alert" aria-live="assertive"><?= htmlspecialchars($homeFormError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><label>Your name<input type="text" name="name" maxlength="150" placeholder="Full name" autocomplete="name" required></label><label>Email or phone<input type="text" name="contact" maxlength="180" placeholder="How can we reach you?" autocomplete="email" required></label><label>Tell us about your project<textarea name="details" rows="3" maxlength="5000" placeholder="A few details about your project..."></textarea></label><button class="button button-orange" type="submit">Send project enquiry <span>↗</span></button><small>We save your enquiry securely so our team can respond. Please don't include sensitive personal or financial information.</small></form></div></section>
</main>
<footer class="footer"><div class="footer-brand"><img src="assets/img/vertex-mark.svg" alt=""><span><?= htmlspecialchars(strtoupper($companyName),ENT_QUOTES,'UTF-8') ?> <small>CONSTRUCTION &amp; ENGINEERING</small></span></div><span>Established 1986 · Islamabad &amp; Rawalpindi · © <?= date('Y') ?> <?= htmlspecialchars($companyName,ENT_QUOTES,'UTF-8') ?>.</span><a href="https://www.facebook.com/profile.php?id=100054394845760" target="_blank" rel="noopener noreferrer">Facebook ↗</a><?php if($companyWhatsapp): ?><a href="https://wa.me/<?= htmlspecialchars($companyWhatsapp,ENT_QUOTES,'UTF-8') ?>" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a><?php endif; ?><a class="footer-login" href="admin/login.php">Team Login <span>↗</span></a><a href="#home">Back to top ↑</a></footer>
<script src="assets/js/main.js"></script>
</body></html>
