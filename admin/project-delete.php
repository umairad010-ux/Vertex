<?php
require_once __DIR__ . '/../includes/bootstrap.php';
admin_required();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed');}
csrf_check();
$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
if($id){$stmt=db()->prepare('SELECT cover_image FROM projects WHERE id=?');$stmt->execute([$id]);$p=$stmt->fetch();db()->prepare('DELETE FROM projects WHERE id=?')->execute([$id]);if($p && $p['cover_image'] && str_starts_with($p['cover_image'],'admin/uploads/projects/')){$path=dirname(__DIR__).'/../'.$p['cover_image'];if(is_file($path))unlink($path);}}
header('Location: projects.php');exit;
