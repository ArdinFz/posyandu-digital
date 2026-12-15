<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__.'/database.php';
function e($v){ return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function redirect($url){ header('Location: '.$url); exit; }
function is_logged_in(){ return !empty($_SESSION['user']); }
function user(){ return $_SESSION['user'] ?? null; }
function require_login(){ if(!is_logged_in()) redirect('login.php'); }
function require_admin(){ require_login(); if(user()['role']!=='admin'){ http_response_code(403); exit('Akses hanya untuk Admin.'); } }
function flash($type,$msg){ $_SESSION['flash']=['type'=>$type,'msg'=>$msg]; }
function csrf_token(){ if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_check(){ if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf']??'', $_POST['csrf']??'')){ http_response_code(419); exit('Token keamanan tidak valid. Muat ulang halaman.'); } }
function log_activity($action,$detail=''){ global $pdo; if(!is_logged_in()) return; $s=$pdo->prepare("INSERT INTO activity_logs(user_id,action,detail) VALUES(?,?,?)"); $s->execute([user()['id'],$action,$detail]); }
function active_count($category){ global $pdo; $s=$pdo->prepare("SELECT COUNT(*) FROM peserta WHERE kategori=? AND status='aktif'"); $s->execute([$category]); return (int)$s->fetchColumn(); }
function page_header($title,$active=''){
    require_once __DIR__.'/../includes/header.php';
}
