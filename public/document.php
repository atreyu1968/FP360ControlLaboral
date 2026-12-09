<?php
declare(strict_types=1);
require_once __DIR__.'/../src/bootstrap.php';
require __DIR__.'/../src/portal.php';
header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');header('X-Frame-Options: DENY');
begin_session();
try{
    if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Utilice el portal documental.');}
    csrf_check();$u=current_user();if(!$u)throw new DomainException('Acceso no autorizado.');
    $cid=(int)($_SESSION['company']??0);$uid=(int)$u['id'];$id=(int)($_POST['id']??0);
    $d=portal_document($cid,$uid,$id);$path=portal_path($d['storage_key']);
    if(!is_file($path)||!hash_equals($d['sha256'],(string)hash_file('sha256',$path)))throw new DomainException('Documento no disponible.');
    audit($cid,$uid,'document.downloaded',['id'=>$id]);
    header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="FP360-documento-'.$id.'.pdf"');
    header('Content-Length: '.filesize($path));readfile($path);
}catch(DomainException $e){http_response_code(403);exit('Documento no disponible o acceso no autorizado.');}
catch(Throwable $e){http_response_code(500);error_log('FP360 download error: '.get_class($e));exit('No se pudo descargar.');}
