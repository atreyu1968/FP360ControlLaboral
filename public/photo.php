<?php
declare(strict_types=1);
foreach(['bootstrap','schedules','employee_profile','photos'] as $m)require __DIR__.'/../src/'.$m.'.php';
header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');header('Cross-Origin-Resource-Policy: same-origin');
begin_session();
try{
    if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit;}
    $u=current_user();$cid=(int)($_SESSION['company']??0);
    if(!$u||$cid<1||$cid!==(int)($_GET['company']??0))throw new DomainException('Foto no disponible.');
    $jpeg=photo_read($cid,(int)$u['id'],(int)($_GET['id']??0));
    if($jpeg===null){http_response_code(404);exit;}
    session_write_close();
    header('Content-Type: image/jpeg');header('Content-Length: '.strlen($jpeg));echo $jpeg;
}catch(DomainException $e){http_response_code(404);}
catch(Throwable $e){http_response_code(500);error_log('FP360 photo: '.get_class($e));}
