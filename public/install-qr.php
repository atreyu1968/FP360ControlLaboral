<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
require __DIR__.'/../src/terminal.php';
header('Cache-Control: no-store, private, max-age=0');
header('X-Content-Type-Options: nosniff');
header('Cross-Origin-Resource-Policy: same-origin');
try {
    if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit;}
    begin_session();
    $u=current_user();
    $cid=$u&&!$u['platform_admin']?account_company((int)$u['id']):null;
    $m=$cid?current_membership((int)$u['id'],$cid):null;
    if(!$u||(!$u['platform_admin']&&($m['role']??null)!=='company_admin')){http_response_code(403);exit;}
    session_write_close();
    $app=$_GET['app']??'';
    $path=match($app){'worker'=>'/worker/install.php','tablet'=>'/tablet/',default=>null};
    if($path===null){http_response_code(404);exit;}
    $png=terminal_png(terminal_origin().$path);
    header('Content-Type: image/png');
    if(($_GET['download']??'')==='1')header('Content-Disposition: attachment; filename="fp360-instalar-'.$app.'.png"');
    header('Content-Length: '.strlen($png));echo $png;
} catch(Throwable $e){http_response_code(503);error_log('FP360 installation QR: '.get_class($e));}
