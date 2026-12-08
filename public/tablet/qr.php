<?php
declare(strict_types=1);
foreach(['bootstrap','terminal','tablet'] as $m)require __DIR__.'/../../src/'.$m.'.php';
header('Cache-Control: no-store, private');header('Referrer-Policy: no-referrer');header('X-Content-Type-Options: nosniff');header('Cross-Origin-Resource-Policy: same-origin');
try{
    if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit;}
    $d=tablet_auth((string)($_COOKIE['FP360TABLET']??''));if(!$d){http_response_code(403);exit;}
    $png=terminal_png(terminal_url((int)$d['company_id'],(int)$d['workplace_id']));
    header('Content-Type: image/png');echo $png;
}catch(Throwable $e){http_response_code(503);}
