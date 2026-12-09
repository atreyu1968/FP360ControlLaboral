<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
require __DIR__.'/../src/privacy.php';
header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');header("Content-Security-Policy: default-src 'self'; style-src 'self'; frame-ancestors 'none'; base-uri 'none'");
begin_session();
try{
    $u=current_user();$cid=(int)($_SESSION['company']??0);
    $m=$u?current_membership((int)$u['id'],$cid):null;
    if(!$m||$m['role']!=='company_admin')throw new DomainException();
    $v=query('SELECT * FROM privacy_notices WHERE company_id=? AND version=?',[$cid,(int)($_GET['version']??0)])->fetch();
    if(!$v){http_response_code(404);exit('Aviso no disponible.');}
}catch(Throwable $e){http_response_code(403);exit('Acceso no autorizado.');}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Información de privacidad</title><link rel="stylesheet" href="/assets/style.css"></head><body><main><section class="panel"><a href="/#privacidad">Volver</a><h1>Información de privacidad · versión <?=h($v['version'])?></h1><p><?=h($m['name'])?> · <?=h($v['published_at'])?> UTC</p><?php foreach(privacy_fields() as $k=>$label):if(trim((string)$v[$k])==='')continue;?><h2><?=h($label)?></h2><p><?=nl2br(h($v[$k]))?></p><?php endforeach;?><h2>Recepciones registradas</h2><ul><?php foreach(query('SELECT u.name,r.acknowledged_at FROM privacy_receipts r JOIN users u ON u.id=r.user_id WHERE r.company_id=? AND r.version=? ORDER BY u.name',[$cid,$v['version']])->fetchAll() as $a):?><li><?=h($a['name'])?> · <?=h($a['acknowledged_at'])?> UTC</li><?php endforeach;?></ul></section></main></body></html>
