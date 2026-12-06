<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
require __DIR__.'/../src/terminal.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; frame-ancestors 'none'; base-uri 'none'");
begin_session();
try{
    $u=current_user();$cid=(int)($_SESSION['company']??0);
    $m=$u?current_membership((int)$u['id'],$cid):null;
    if(!$m||!can_manage_people($m['role'])){http_response_code(403);exit('Acceso restringido.');}
    $wid=(int)($_GET['workplace']??0);
    $w=query('SELECT name FROM workplaces WHERE company_id=? AND id=?',[$cid,$wid])->fetch();
    if(!$w){http_response_code(404);exit('Centro no encontrado.');}
    if(isset($_GET['image'])){
        $png=terminal_png(terminal_url($cid,$wid));
        header('Content-Type: image/png');echo $png;exit;
    }
    terminal_origin();terminal_secret();
}catch(Throwable $e){http_response_code(503);exit('Terminal no disponible. Revise la configuración y qrencode.');}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Terminal · FP360</title><link rel="icon" href="/assets/icon-192.svg"><link rel="stylesheet" href="/assets/style.css"><link rel="stylesheet" href="/assets/shell.css"></head><body><header><div class="brand"><img width="40" height="40" src="/assets/icon-192.svg" alt=""><div><strong>FP360 Control Laboral</strong><small>Terminal presencial supervisado</small></div></div><a class="header-link" href="/">Volver</a></header><main><section class="panel terminal-card"><p class="eyebrow">TERMINAL DE FICHAJE</p><h1><?=h($w['name'])?></h1><p><?=h($m['name'])?> · Escanea con la cámara de tu móvil.</p><img id="terminal-qr" width="300" height="300" src="/terminal.php?workplace=<?=h($wid)?>&amp;image=1" alt="Código QR temporal de fichaje"><p id="terminal-countdown" aria-live="polite">Renovación automática cada 30 segundos</p><p>Identifícate con tu cuenta y selecciona el movimiento. El QR caduca a los 90 segundos.</p><small>Uso supervisado: no dejes una sesión administrativa accesible en un terminal público.</small></section></main><script src="/assets/terminal.js" defer></script></body></html>
