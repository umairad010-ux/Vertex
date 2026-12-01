<?php
declare(strict_types=1);

$configPath=__DIR__.'/config.php';
if(is_file($configPath)){require_once __DIR__.'/includes/bootstrap.php';}
elseif(session_status()!==PHP_SESSION_ACTIVE){$secure=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||(strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO']??''))==='https')||(strpos((string)($_SERVER['HTTP_CF_VISITOR']??''),'"scheme":"https"')!==false);session_set_cookie_params(['httponly'=>true,'secure'=>$secure,'samesite'=>'Lax','path'=>'/']);session_start();}
if(!function_exists('h')){function h(string $value):string{return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}}
if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));
$pageTitle='Contact | Vertex Construction & Engineering';
$contactSettings=[];
if(is_file($configPath)){try{$contactSettings=db()->query('SELECT setting_key,setting_value FROM settings')->fetchAll();$contactSettings=array_column($contactSettings,'setting_value','setting_key');}catch(Throwable $e){$contactSettings=[];error_log('Contact settings query failed: '.$e->getMessage());}}
$companyPhone=$contactSettings['company_phone']??'';$companyEmail=$contactSettings['company_email']??'';$companyAddress=$contactSettings['company_address']??'';$companyWhatsapp=preg_replace('/[^0-9]/','',(string)($contactSettings['whatsapp_number']??''));

$feedback='';$feedbackType='';
if(isset($_GET['sent'])){$feedback='Thank you. Your enquiry has been received. Our team can review it in the admin area.';$feedbackType='success';}
elseif(isset($_GET['error'])){$feedback=match($_GET['error']){'invalid'=>'Please check the fields and try again.','slow'=>'Please wait a few minutes before sending another enquiry.','unavailable'=>'The form is temporarily unavailable. Please try again later.','csrf'=>'Your form session expired. Refresh the page and try again.',default=>'We could not submit your enquiry. Please try again.'};$feedbackType='error';}
$values=['name'=>'','contact'=>'','project_type'=>'','details'=>''];
if($_SERVER['REQUEST_METHOD']==='POST'){
 $returnHome = (($_POST['return_to'] ?? '') === 'home');
 $redirectBase = $returnHome ? 'index.php' : 'contact.php';
 $redirect = static function(string $query) use ($redirectBase): void { header('Location: '.$redirectBase.$query); exit; };
 foreach($values as $key=>$value)$values[$key]=trim((string)($_POST[$key]??''));
 // Honeypot: quietly discard bots; do not disclose the trap.
 if(!empty($_POST['website'])){$redirect('?sent=1');}
 $token=$_POST['csrf']??'';
 if(!is_string($token)||!hash_equals($_SESSION['csrf']??'',$token)){$redirect('?error=csrf');}
 if(!is_file($configPath)){$redirect('?error=unavailable');}
 $name=$values['name'];$contactValue=$values['contact'];$type=$values['project_type'];$message=$values['details'];
 $allowedTypes=['','Construction / Civil Works','Architectural Design','Engineering / Planning','Renovation / Fit-out','Other'];
 $validContact=(filter_var($contactValue,FILTER_VALIDATE_EMAIL)!==false)||(preg_match('/^[+()0-9 .-]{7,30}$/',$contactValue)===1);
 if($name===''||mb_strlen($name)>150||!$validContact||strlen($contactValue)>180||!in_array($type,$allowedTypes,true)||mb_strlen($message)>5000){$redirect('?error=invalid');}
 try{
  $ip=$_SERVER['REMOTE_ADDR']??'unknown';$secret=(string)($config['setup_key']??$config['db_pass']??'vertex-contact-rate-limit');
  $ipHash=hash_hmac('sha256',$ip,$secret);
  $recent=db()->prepare('SELECT COUNT(*) FROM inquiries WHERE ip_hash=? AND created_at>=DATE_SUB(NOW(),INTERVAL 5 MINUTE)');
  $recent->execute([$ipHash]);
  if((int)$recent->fetchColumn()>=3){$redirect('?error=slow');}
  $stmt=db()->prepare('INSERT INTO inquiries (name,contact,project_type,message,ip_hash) VALUES (?,?,?,?,?)');
  $stmt->execute([$name,$contactValue,$type,$message,$ipHash]);
  $_SESSION['csrf']=bin2hex(random_bytes(32));
  $redirect('?sent=1');
 }catch(Throwable $e){error_log('Vertex enquiry submission failed: '.$e->getMessage());$redirect('?error=unavailable');}
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="Contact Vertex Construction & Engineering to discuss your construction, design or engineering project."><title><?= h($pageTitle) ?></title><link rel="stylesheet" href="assets/css/style.css?v=20261201-theme1">  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
  <link rel="shortcut icon" href="/favicon.svg?v=2">
  <link rel="apple-touch-icon" href="/favicon.svg?v=2">
  <meta name="theme-color" content="#22292E">
</head><body><header class="site-header"><a class="brand" href="index.php"><img src="assets/img/vertex-mark.svg" alt="Vertex logo"><span class="brand-name">VERTEX <small>CONSTRUCTION &amp; ENGINEERING</small></span></a><button class="menu-toggle" aria-expanded="false" aria-controls="main-nav" aria-label="Toggle navigation"><span></span><span></span></button><nav id="main-nav" class="main-nav"><a href="index.php">Home</a><a href="about.php">About</a><a href="services.php">Services</a><a href="projects.php">Projects</a><a class="nav-cta" href="contact.php">Let's Build <span>↗</span></a></nav></header><main><section class="subhero"><span class="eyebrow"><span class="orange-line"></span> CONTACT OUR TEAM</span><h1>Let's build<br><span>something great.</span></h1><p>Share a little about your project. We'll help you identify a next step.</p></section><section class="page-content two-col"><div><div class="section-kicker">START A CONVERSATION</div><h2 style="font-size:clamp(32px,4vw,48px);margin:18px 0">Tell us what<br>you're planning.</h2><div class="page-copy"><p>Outline your project type, timeline and what you'd like help with. Your message is securely saved for our team to review in the website admin area.</p></div><div class="contact-info"><div><small>PROJECT TYPES</small><strong>Construction · Design · Engineering · Renovation</strong></div><div><small>RESPONSE</small><strong>We'll follow up once your enquiry reaches us.</strong></div><?php if($companyPhone): ?><div><small>PHONE</small><strong><a href="tel:<?= h($companyPhone) ?>"><?= h($companyPhone) ?></a></strong></div><?php endif;?><?php if($companyEmail): ?><div><small>EMAIL</small><strong><a href="mailto:<?= h($companyEmail) ?>"><?= h($companyEmail) ?></a></strong></div><?php endif;?><?php if($companyAddress): ?><div><small>LOCATION / SERVICE AREA</small><strong><?= h($companyAddress) ?></strong></div><?php endif;?><?php if($companyWhatsapp): ?><div><small>WHATSAPP</small><strong><a href="https://wa.me/<?= h($companyWhatsapp) ?>" target="_blank" rel="noopener noreferrer">Message us on WhatsApp ↗</a></strong></div><?php endif;?></div></div><form class="page-form" action="/contact.php" method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><label class="honeypot" aria-hidden="true">Leave empty<input name="website" tabindex="-1" autocomplete="off"></label><?php if($feedback): ?><div class="form-feedback <?= h($feedbackType) ?>" role="status" aria-live="polite"><?= h($feedback) ?></div><?php endif; ?><label>Name *<input name="name" required maxlength="150" placeholder="Your full name" autocomplete="name"></label><label>Email or phone *<input name="contact" required maxlength="180" placeholder="Email address or phone number" autocomplete="email"></label><label>Project type<select name="project_type"><option value="">Choose a project type</option><?php foreach(['Construction / Civil Works','Architectural Design','Engineering / Planning','Renovation / Fit-out','Other'] as $type): ?><option value="<?= h($type) ?>"><?= h($type) ?></option><?php endforeach; ?></select></label><label>Project details<textarea name="details" rows="5" maxlength="5000" placeholder="Location, approximate scope, timeline..."></textarea></label><button class="button button-orange" type="submit">Send enquiry ↗</button><small style="display:block;margin-top:12px;color:#858c91;font-size:10px">Avoid including sensitive personal or financial information. This form accepts a valid email address or phone number.</small></form></section></main><footer class="footer"><div class="footer-brand"><img src="assets/img/vertex-mark.svg" alt=""><span>VERTEX <small>CONSTRUCTION &amp; ENGINEERING</small></span></div><span>Built with purpose. © <?= date('Y') ?> Vertex.</span><a class="footer-login" href="admin/login.php">Admin Login <span>↗</span></a><a href="#">Back to top ↑</a></footer><script src="assets/js/main.js"></script></body></html>
