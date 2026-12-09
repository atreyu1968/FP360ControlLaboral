<?php
declare(strict_types=1);
foreach(['bootstrap','portal','acceptance'] as $m)require_once __DIR__.'/../src/'.$m.'.php';
header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');header("Content-Security-Policy: default-src 'self'; style-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
begin_session();
try{
    $u=current_user();$cid=(int)($_SESSION['company']??0);
    if(!$u||!$cid)throw new DomainException('No disponible.');
    $d=portal_document($cid,(int)$u['id'],(int)($_GET['id']??0));
    $a=query('SELECT a.*,u.name,c.name AS company FROM document_acceptances a JOIN users u ON u.id=a.user_id JOIN companies c ON c.id=a.company_id WHERE a.company_id=? AND a.document_id=? AND a.user_id=?',[$cid,$d['id'],$d['user_id']])->fetch();
    if(!$a||!hash_equals($d['sha256'],$a['sha256']))throw new DomainException('No disponible.');
}catch(DomainException $e){http_response_code(404);exit('Evidencia no disponible.');}
catch(Throwable $e){http_response_code(500);exit('No se pudo generar la evidencia.');}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Evidencia de aceptación</title><link rel="stylesheet" href="/assets/style.css"><link rel="stylesheet" href="/assets/reports.css"></head><body><main class="report-page"><div class="report-toolbar"><a href="<?=h(workspace_url())?>#documentos">Volver a documentos</a><button type="button" id="print-report">Imprimir / guardar PDF</button></div><section class="panel"><h1>Evidencia de aceptación electrónica</h1><p>Empresa: <?=h($a['company'])?></p><p>Destinatario: <?=h($a['name'])?></p><p>Documento: <?=h($d['title'])?> · ID <?=h($d['id'])?></p><p>Confirmación UTC: <?=h($a['accepted_at'])?></p><p>Huella SHA-256: <code><?=h($a['sha256'])?></code></p><p>Manifestación registrada: <?=h($a['statement_text'])?></p><p>Versión: <?=h($a['statement_version'])?> · Identificación mediante cuenta personal y contraseña confirmada.</p><p>Registro interno de aceptación. No constituye por sí mismo una firma electrónica avanzada o cualificada ni certifica la validez jurídica del contrato.</p></section></main><script src="/assets/reports.js" defer></script></body></html>
