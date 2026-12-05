<?php
require_once __DIR__ . '/../includes/bootstrap.php';
admin_required();
$id = filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) ?: 0;
$project = ['title'=>'','category'=>'','location'=>'','description'=>'','cover_image'=>'','media_type'=>'upload','media_url'=>'','status'=>'draft','featured'=>0,'completion_date'=>'','progress_status'=>'not_started'];
if($id){$stmt=db()->prepare('SELECT * FROM projects WHERE id=?');$stmt->execute([$id]);$found=$stmt->fetch();if(!$found){http_response_code(404);exit('Project not found');}$project=array_merge($project,$found);}
$error='';
function make_slug(string $title): string { $slug=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-', $title),'-'));return $slug ?: 'project'; }
function valid_media_url(string $url): bool { return filter_var($url,FILTER_VALIDATE_URL) && strtolower((string)parse_url($url,PHP_URL_SCHEME))==='https'; }
function facebook_embed_src(string $value): ?string {
 $value=trim($value);
 if(preg_match("~<iframe\\b[^>]*\\bsrc\\s*=\\s*([\\\"'])(.*?)\\1~is",$value,$match))$value=html_entity_decode($match[2],ENT_QUOTES|ENT_HTML5,'UTF-8');
 $value=html_entity_decode(trim($value),ENT_QUOTES|ENT_HTML5,'UTF-8');
 if(str_starts_with($value,'//'))$value='https:'.$value;
 if(!filter_var($value,FILTER_VALIDATE_URL))return null;
 $parts=parse_url($value);
 $host=strtolower((string)($parts['host']??''));
 $path=(string)($parts['path']??'');
 if(strtolower((string)($parts['scheme']??''))!=='https'||$host!=='www.facebook.com'||!preg_match('~^/plugins/(post|video)\\.php$~',$path))return null;
 return $value;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 foreach(['title','category','location','description','media_url'] as $key)$project[$key]=trim((string)($_POST[$key]??''));
 $project['media_type']=in_array($_POST['media_type']??'',['upload','url','iframe'],true)?$_POST['media_type']:'upload';
 $project['status']=($_POST['status']??'draft')==='published'?'published':'draft';
 $project['progress_status']=in_array($_POST['progress_status']??'',['not_started','in_progress','completed'],true)?$_POST['progress_status']:'not_started';
 $project['featured']=isset($_POST['featured'])?1:0;
 $date=trim((string)($_POST['completion_date']??''));$project['completion_date']=$date ?: null;
 if($project['title']==='')$error='Project title is required.';
 elseif(strlen($project['title'])>200)$error='Title is too long (200 characters maximum).';
 elseif(strlen($project['category'])>100||strlen($project['location'])>180)$error='Category or location is too long.';
 elseif(strlen($project['description'])<5)$error='Please provide a project description.';
 elseif($date && !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))$error='Invalid completion date.';
 elseif($project['media_type']==='url' && !valid_media_url($project['media_url']))$error='Please enter a valid HTTPS direct image URL.';
 elseif($project['media_type']==='iframe'){ $facebookSrc=facebook_embed_src($project['media_url']); if(!$facebookSrc)$error='Please paste a Facebook Post or Video embed URL/code from Facebook. Other Facebook page links are not supported.'; else $project['media_url']=$facebookSrc; }
 $oldCover=$project['cover_image'];
 if(!$error && $project['media_type']==='upload'){
  $upload=$_FILES['cover']??null;
  if($upload && $upload['error']!==UPLOAD_ERR_NO_FILE){
   if($upload['error']!==UPLOAD_ERR_OK)$error='Image upload failed. Please try again.';
   elseif($upload['size']>5*1024*1024)$error='Image must be smaller than 5 MB.';
   else{
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if(!isset($allowed[$mime]))$error='Please upload a JPG, PNG or WebP image.';
    else{
     $dir=__DIR__.'/uploads/projects';
     if(!is_dir($dir)&&!mkdir($dir,0755,true))$error='Could not create upload directory.';
     if(!$error){$filename=bin2hex(random_bytes(16)).'.'.$allowed[$mime];if(!move_uploaded_file($upload['tmp_name'],$dir.'/'.$filename))$error='Could not save uploaded image.';else $project['cover_image']='admin/uploads/projects/'.$filename;}
    }
   }
  }
  if(!$error && !$project['cover_image'])$error='Please upload an image for this project.';
 } else if(!$error) { $project['cover_image']=''; }
 // Validate extra gallery images
 $galleryFiles=$_FILES['gallery_files']??null;
 $galleryUrls=array_values(array_filter(array_map('trim',preg_split('/\\r?\\n/',trim((string)($_POST['gallery_urls']??''))))));
 if(!$error&&count($galleryUrls)>10)$error='Maximum 10 additional image URLs.';
 foreach($galleryUrls as $galleryUrl){if(!valid_media_url($galleryUrl)){$error='Gallery URLs must be valid HTTPS links.';break;}}
 if(!$error&&$galleryFiles&&count($galleryFiles['name'])>10)$error='Maximum 10 additional uploaded pictures.';
 if(!$error&&$galleryFiles){foreach($galleryFiles['error'] as $i=>$e){if($e===UPLOAD_ERR_NO_FILE)continue;if($e!==UPLOAD_ERR_OK){$error='An additional picture failed to upload.';break;}if($galleryFiles['size'][$i]>5*1024*1024){$error='Each gallery picture must be under 5 MB.';break;}$mime=(new finfo(FILEINFO_MIME_TYPE))->file($galleryFiles['tmp_name'][$i]);if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)){$error='Gallery pictures must be JPG, PNG or WebP.';break;}}}
 if(!$error){
  $slug=make_slug($project['title']);
  $check=db()->prepare('SELECT id FROM projects WHERE slug=? AND id<>?');$check->execute([$slug,$id]);
  if($check->fetch())$slug.='-'.substr(bin2hex(random_bytes(3)),0,6);
  if($id){
   $sql='UPDATE projects SET title=?,slug=?,category=?,location=?,description=?,cover_image=?,media_type=?,media_url=?,status=?,progress_status=?,featured=?,completion_date=? WHERE id=?';
   db()->prepare($sql)->execute([$project['title'],$slug,$project['category'],$project['location'],$project['description'],$project['cover_image'],$project['media_type'],$project['media_url'],$project['status'],$project['progress_status'],$project['featured'],$project['completion_date'],$id]);
  }else{
   $sql='INSERT INTO projects(title,slug,category,location,description,cover_image,media_type,media_url,status,progress_status,featured,completion_date) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)';
   db()->prepare($sql)->execute([$project['title'],$slug,$project['category'],$project['location'],$project['description'],$project['cover_image'],$project['media_type'],$project['media_url'],$project['status'],$project['progress_status'],$project['featured'],$project['completion_date']]);$id=(int)db()->lastInsertId();
  }
  $galleryOrder=(int)db()->query('SELECT COALESCE(MAX(sort_order),0)+1 FROM project_images WHERE project_id='.(int)$id)->fetchColumn();
  if($galleryFiles){$galleryDir=__DIR__.'/uploads/projects';if(!is_dir($galleryDir))mkdir($galleryDir,0755,true);foreach($galleryFiles['name'] as $i=>$original){if($galleryFiles['error'][$i]===UPLOAD_ERR_NO_FILE)continue;$tmp=$galleryFiles['tmp_name'][$i];$mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime];$filename=bin2hex(random_bytes(16)).'.'.$ext;if(move_uploaded_file($tmp,$galleryDir.'/'.$filename))db()->prepare('INSERT INTO project_images(project_id,image_path,caption,sort_order) VALUES(?,?,?,?)')->execute([$id,'admin/uploads/projects/'.$filename,basename((string)$original),$galleryOrder++]);}}
  foreach($galleryUrls as $galleryUrl)db()->prepare('INSERT INTO project_images(project_id,image_path,caption,sort_order) VALUES(?,?,?,?)')->execute([$id,$galleryUrl,'',$galleryOrder++]);
  if($oldCover && $oldCover!==$project['cover_image'] && str_starts_with($oldCover,'admin/uploads/projects/')){$oldPath=dirname(__DIR__).'/'.$oldCover;if(is_file($oldPath))unlink($oldPath);}
  header('Location: projects.php?success=1');exit;
 }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $id?'Edit':'Add' ?> Project · Vertex</title><link rel="stylesheet" href="assets/admin.css?v=20261204-team">  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=4">
  <link rel="shortcut icon" href="/favicon.svg?v=4">
  <link rel="apple-touch-icon" href="/favicon.svg?v=4">
  <meta name="theme-color" content="#22292E">
</head><body><header class="admin-header"><a class="admin-brand" href="index.php"><img src="../assets/img/vertex-mark.svg" alt=""><span class="brand-name">VERTEX</span><span class="brand-admin">ADMIN</span></a><button class="admin-menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="admin-nav-panel"><span></span><span></span><span></span></button><div class="admin-nav-panel" id="admin-nav-panel"><nav class="admin-sidebar-nav"><span class="sidebar-label">WORKSPACE</span><a href="index.php">▦ <span>Dashboard</span></a><a href="projects.php">▧ <span>Projects</span></a><a href="services.php">◇ <span>Services</span></a><a href="inquiries.php">✉ <span>Enquiries</span></a><a href="testimonials.php">☆ <span>Testimonials</span></a><?php if (is_operations_account()): ?><a href="site-operations.php">⌂ <span>Site Operations</span></a><?php endif; ?><?php if (is_developer_account()): ?><a href="settings.php">⚙ <span>Website settings</span></a><?php endif; ?><?php if (is_developer_account()): ?><a href="team.php">♙ <span>Team management</span></a><?php endif; ?></nav><div class="sidebar-bottom"><a href="../index.php" target="_blank">↗ <span>View website</span></a><a href="logout.php">⇥ <span>Log out</span></a></div></div></header><main class="admin-main"><div class="admin-heading"><div><p class="kicker">PORTFOLIO</p><h1><?= $id?'Edit project':'Add project' ?></h1><p>Details entered here will be stored in your project database.</p></div></div><section class="panel"><form class="project-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><?php if($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?><div class="form-grid"><label>Project title *<input name="title" maxlength="200" value="<?= h($project['title']) ?>" required></label><label>Category<input name="category" maxlength="100" placeholder="Residential, Commercial, Infrastructure…" value="<?= h($project['category']) ?>"></label><label>Location<input name="location" maxlength="180" placeholder="City / area" value="<?= h($project['location']) ?>"></label><label>Completion date<input type="date" name="completion_date" value="<?= h((string)($project['completion_date']??'')) ?>"></label><label class="wide">Description *<textarea name="description" rows="7" required><?= h($project['description']) ?></textarea></label><label class="wide">Media type<select name="media_type" id="media-type"><option value="upload" <?= $project['media_type']==='upload'?'selected':'' ?>>Upload an image</option><option value="url" <?= $project['media_type']==='url'?'selected':'' ?>>Image URL</option><option value="iframe" <?= $project['media_type']==='iframe'?'selected':'' ?>>Embed iframe link</option></select><small>Choose whichever option you want to use for this project.</small></label><div class="wide media-option" id="media-upload"><label>Choose cover image (JPG, PNG or WebP; max 5 MB)<input type="file" name="cover" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><?php if($project['media_type']==='upload' && $project['cover_image']): ?><img class="cover-preview" src="../<?= h($project['cover_image']) ?>" alt="Current cover"><?php endif; ?></label></div><div class="wide media-option" id="media-url"><label>Direct image URL *<input type="url" name="media_url" value="<?= h($project['media_type']==='url'?$project['media_url']:'') ?>" placeholder="https://example.com/project-photo.jpg"><small>Use a direct HTTPS link to an image (not a webpage link).</small><?php if($project['media_type']==='url' && $project['media_url']): ?><img class="cover-preview" src="<?= h($project['media_url']) ?>" alt="Current linked image" onerror="this.hidden=true"><?php endif; ?></label></div><div class="wide"><label>Additional pictures — select multiple<input type="file" id="gallery-files" name="gallery_files[]" accept="image/jpeg,image/png,image/webp" multiple><small>Up to 10 extra pictures, 5 MB each.</small><div id="gallery-selected-preview" class="gallery-preview"></div></label></div><div class="wide"><label>Additional picture URLs (one per line)<textarea name="gallery_urls" rows="3" placeholder="https://example.com/photo1.jpg&#10;https://example.com/photo2.jpg"></textarea><small>Direct HTTPS image links.</small></label></div><?php if($id): $gs=db()->prepare('SELECT image_path FROM project_images WHERE project_id=? ORDER BY sort_order,id');$gs->execute([$id]);$gallerySaved=$gs->fetchAll();if($gallerySaved): ?><div class="wide"><strong>Current gallery pictures</strong><div class="gallery-preview"><?php foreach($gallerySaved as $gi): ?><img src="<?= h($gi['image_path']) ?>" alt="Gallery photo"><?php endforeach; ?></div></div><?php endif; endif; ?><div class="wide media-option" id="media-iframe"><label>Facebook post/video embed *<textarea name="media_url" rows="4" placeholder="Paste the Facebook embed URL or the complete iframe code here"><?= h($project['media_type']==='iframe'?$project['media_url']:'') ?></textarea><small>In Facebook, open the public post/video menu, choose Embed, and paste the iframe code or its URL. Only Facebook's official post/video embed links are accepted. The post must be public.</small></label><?php if($project['media_type']==='iframe' && $project['media_url']): ?><div class="embed-preview"><iframe src="<?= h($project['media_url']) ?>" title="Current Facebook embed preview" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" allowfullscreen></iframe></div><?php endif; ?></div><label>Construction progress<select name="progress_status"><option value="not_started" <?= $project['progress_status']==='not_started'?'selected':'' ?>>Not started / Planned</option><option value="in_progress" <?= $project['progress_status']==='in_progress'?'selected':'' ?>>In progress / Under construction</option><option value="completed" <?= $project['progress_status']==='completed'?'selected':'' ?>>Completed</option></select></label><label>Status<select name="status"><option value="draft" <?= $project['status']==='draft'?'selected':'' ?>>Draft (not public)</option><option value="published" <?= $project['status']==='published'?'selected':'' ?>>Published</option></select></label><label class="check-label"><input type="checkbox" name="featured" value="1" <?= $project['featured']?'checked':'' ?>> Mark as featured project</label></div><div class="form-actions"><a class="secondary-button" href="projects.php">Cancel</a><button class="action-button" type="submit"><?= $id?'Save changes':'Create project' ?></button></div></form></section></main><script>
(function(){const select=document.getElementById('media-type');const options={upload:document.getElementById('media-upload'),url:document.getElementById('media-url'),iframe:document.getElementById('media-iframe')};function toggle(){Object.keys(options).forEach(k=>{options[k].hidden=k!==select.value;options[k].querySelectorAll('input').forEach(i=>i.disabled=k!==select.value);});}select.addEventListener('change',toggle);toggle();const files=document.getElementById('gallery-files');const preview=document.getElementById('gallery-selected-preview');if(files&&preview){files.addEventListener('change',()=>{preview.innerHTML='';Array.from(files.files||[]).forEach(file=>{if(!file.type.startsWith('image/'))return;const img=document.createElement('img');img.alt=file.name;img.src=URL.createObjectURL(file);preview.appendChild(img);});});}})();
</script><script>
(function(){var header=document.querySelector('.admin-header'),toggle=document.querySelector('.admin-menu-toggle');if(!header||!toggle)return;toggle.addEventListener('click',function(){var open=header.classList.toggle('menu-open');toggle.setAttribute('aria-expanded',open?'true':'false');toggle.setAttribute('aria-label',open?'Close navigation menu':'Open navigation menu');});document.addEventListener('keydown',function(e){if(e.key==='Escape'&&header.classList.contains('menu-open')){header.classList.remove('menu-open');toggle.setAttribute('aria-expanded','false');toggle.setAttribute('aria-label','Open navigation menu');toggle.focus();}});header.querySelectorAll('.admin-nav-panel a').forEach(function(a){a.addEventListener('click',function(){header.classList.remove('menu-open');toggle.setAttribute('aria-expanded','false');});});})();
</script></body></html>
