<?php
require_once __DIR__ . '/../includes/bootstrap.php';
admin_required();
$id = filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) ?: 0;
$project = ['title'=>'','category'=>'','location'=>'','description'=>'','cover_image'=>'','status'=>'draft','featured'=>0,'completion_date'=>''];
if($id){$stmt=db()->prepare('SELECT * FROM projects WHERE id=?');$stmt->execute([$id]);$found=$stmt->fetch();if(!$found){http_response_code(404);exit('Project not found');}$project=$found;}
$error='';
function make_slug(string $title): string { $slug=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-', $title),'-'));return $slug ?: 'project'; }
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 $project['title']=trim((string)($_POST['title']??''));
 $project['category']=trim((string)($_POST['category']??''));
 $project['location']=trim((string)($_POST['location']??''));
 $project['description']=trim((string)($_POST['description']??''));
 $project['status']=($_POST['status']??'draft')==='published'?'published':'draft';
 $project['featured']=isset($_POST['featured'])?1:0;
 $date=trim((string)($_POST['completion_date']??''));$project['completion_date']=$date ?: null;
 if($project['title']==='')$error='Project title is required.';
 elseif(strlen($project['title'])>200)$error='Title is too long (200 characters maximum).';
 elseif(strlen($project['category'])>100||strlen($project['location'])>180)$error='Category or location is too long.';
 elseif(strlen($project['description'])<5)$error='Please provide a project description.';
 elseif($date && !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))$error='Invalid completion date.';
 $upload=$_FILES['cover']??null;
 if(!$error && $upload && $upload['error']!==UPLOAD_ERR_NO_FILE){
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
 if(!$error){
  $slug=make_slug($project['title']);
  $check=db()->prepare('SELECT id FROM projects WHERE slug=? AND id<>?');$check->execute([$slug,$id]);
  if($check->fetch())$slug.='-'.substr(bin2hex(random_bytes(3)),0,6);
  if($id){
   $sql='UPDATE projects SET title=?,slug=?,category=?,location=?,description=?,cover_image=?,status=?,featured=?,completion_date=? WHERE id=?';
   db()->prepare($sql)->execute([$project['title'],$slug,$project['category'],$project['location'],$project['description'],$project['cover_image'],$project['status'],$project['featured'],$project['completion_date'],$id]);
  }else{
   $sql='INSERT INTO projects(title,slug,category,location,description,cover_image,status,featured,completion_date) VALUES(?,?,?,?,?,?,?,?,?)';
   db()->prepare($sql)->execute([$project['title'],$slug,$project['category'],$project['location'],$project['description'],$project['cover_image'],$project['status'],$project['featured'],$project['completion_date']]);
  }
  header('Location: projects.php?success=1');exit;
 }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $id?'Edit':'Add' ?> Project · Vertex</title><link rel="stylesheet" href="assets/admin.css"></head><body><header class="admin-header"><a class="admin-brand" href="index.php"><img src="../assets/img/vertex-mark.svg" alt=""> VERTEX <span>ADMIN</span></a><nav><a href="projects.php">Projects</a><a href="index.php">Dashboard</a><a href="logout.php">Log out</a></nav></header><main class="admin-main"><div class="admin-heading"><div><p class="kicker">PORTFOLIO</p><h1><?= $id?'Edit project':'Add project' ?></h1><p>Details entered here will be stored in your project database.</p></div></div><section class="panel"><form class="project-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><?php if($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?><div class="form-grid"><label>Project title *<input name="title" maxlength="200" value="<?= h($project['title']) ?>" required></label><label>Category<input name="category" maxlength="100" placeholder="Residential, Commercial, Infrastructure…" value="<?= h($project['category']) ?>"></label><label>Location<input name="location" maxlength="180" placeholder="City / area" value="<?= h($project['location']) ?>"></label><label>Completion date<input type="date" name="completion_date" value="<?= h((string)($project['completion_date']??'')) ?>"></label><label class="wide">Description *<textarea name="description" rows="7" required><?= h($project['description']) ?></textarea></label><label class="wide">Cover image (JPG, PNG or WebP; max 5 MB)<input type="file" name="cover" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><?php if($project['cover_image']): ?><img class="cover-preview" src="../<?= h($project['cover_image']) ?>" alt="Current cover"><?php endif; ?></label><label>Status<select name="status"><option value="draft" <?= $project['status']==='draft'?'selected':'' ?>>Draft (not public)</option><option value="published" <?= $project['status']==='published'?'selected':'' ?>>Published</option></select></label><label class="check-label"><input type="checkbox" name="featured" value="1" <?= $project['featured']?'checked':'' ?>> Mark as featured project</label></div><div class="form-actions"><a class="secondary-button" href="projects.php">Cancel</a><button class="action-button" type="submit"><?= $id?'Save changes':'Create project' ?></button></div></form></section></main></body></html>
