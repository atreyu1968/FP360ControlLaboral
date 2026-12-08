<?php
declare(strict_types=1);
foreach(['bootstrap','terminal','staff_admin','tablet'] as $m)require __DIR__.'/../../src/'.$m.'.php';
header('Cache-Control: no-store, private');header('Referrer-Policy: no-referrer');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:; style-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('Permissions-Policy: camera=(), microphone=()');
$error='';
try{
    $device=tablet_auth((string)($_COOKIE['FP360TABLET']??''));
    if($_SERVER['REQUEST_METHOD']==='POST'){
        // Separate cookie-based CSRF challenge; no administrator session is opened.
        $challenge=(string)($_COOKIE['FP360TABLETCSRF']??'');
        if(!preg_match('/^[a-f0-9]{64}$/D',$challenge)||!csrf_valid((string)($_POST['csrf']??''),$challenge)){http_response_code(403);exit('Solicitud no autorizada.');}
        if(($_POST['action']??'')==='pair'&&!$device){
            $code=(string)($_POST['code']??'');
            if(!throttle_login('tablet-activation'))throw new DomainException('Demasiados intentos. Inténtelo más tarde.');
            tablet_cookie(tablet_pair($code));header('Location: /tablet/',true,303);exit;
        }
        throw new DomainException('Operación no disponible.');
    }
}catch(DomainException $e){$error=$e->getMessage();$device=null;}
catch(Throwable $e){http_response_code(503);exit('Terminal no disponible.');}
$csrf=bin2hex(random_bytes(32));
setcookie('FP360TABLETCSRF',$csrf,['expires'=>0,'path'=>'/tablet/','secure'=>getenv('FP360_DEV_HTTP')!=='1','httponly'=>true,'samesite'=>'Strict']);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#122b43"><title>FP360 Terminal QR</title><link rel="manifest" href="/tablet/manifest.webmanifest"><link rel="apple-touch-icon" href="/assets/pwa-icon.php?app=tablet&amp;size=180"><link rel="stylesheet" href="/assets/tablet.css"></head><body><main class="terminal-screen"><header><span class="mark">FP</span><div><strong>FP360 Terminal QR</strong><small>Registro presencial</small></div><button id="install-app" type="button" hidden>Instalar</button></header>
<?php if($device):?><section class="display"><div class="centre"><span class="eyebrow">CENTRO DE TRABAJO</span><h1><?=h($device['workplace'])?></h1><p><?=h($device['company'])?> · <?=h($device['name'])?></p></div><div class="qr-card"><img id="tablet-qr" width="360" height="360" alt="Código QR de fichaje" hidden><div id="tablet-offline">Conectando con el servidor…</div></div><div class="instructions"><h2>Escanea para fichar</h2><p>Abre FP360 Trabajador en tu móvil, pulsa «Escanear QR con cámara» y elige el movimiento de jornada.</p><p id="tablet-countdown" role="status">Comprobando conexión…</p><button id="wake" type="button">Mantener pantalla encendida</button><button id="fullscreen" type="button">Pantalla completa</button></div></section><script src="/assets/tablet.js" defer></script>
<?php else:?><section class="pair"><span class="eyebrow">ACTIVACIÓN DEL DISPOSITIVO</span><h1>Vincular tableta</h1><p>Solicita al administrador de tu empresa un código de activación para este centro. No utilices sus credenciales personales.</p><?php if($error):?><p role="alert"><?=h($error)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="pair"><label>Código de activación<input name="code" autocomplete="off" autocapitalize="characters" maxlength="24" required placeholder="XXXX-XXXX-XXXX-XXXX-XXXX"></label><button>Vincular dispositivo</button></form><p class="hint">Código de un solo uso, válido durante 10 minutos.</p></section><?php endif;?>
<p class="hint install-help">Para instalar: en Chrome, menú ⋮ → Instalar aplicación; en Safari, Compartir → Añadir a pantalla de inicio. Vincula el dispositivo dentro de la aplicación instalada.</p><footer>Terminal exclusivo de fichaje · Sin acceso a administración ni datos personales</footer></main><script src="/assets/pwa.js" defer></script></body></html>
