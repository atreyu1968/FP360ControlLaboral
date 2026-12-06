<?php
declare(strict_types=1);
foreach(['bootstrap','staff_admin','photos','brand_logo'] as $m)require __DIR__.'/../src/'.$m.'.php';
header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('Cross-Origin-Resource-Policy: same-origin');
begin_session();
try{
    $u=current_user();$cid=(int)($_SESSION['company']??0);
    if($_SERVER['REQUEST_METHOD']!=='GET'||!$u||!$cid||$cid!==(int)($_GET['company']??0))throw new DomainException('No disponible.');
    $jpeg=brand_logo_read($cid,(int)$u['id']);if($jpeg===null)throw new DomainException('No disponible.');
    session_write_close();header('Content-Type: image/jpeg');header('Content-Length: '.strlen($jpeg));echo $jpeg;
}catch(DomainException $e){http_response_code(404);}
catch(Throwable $e){http_response_code(500);error_log('FP360 logo: '.get_class($e));}
