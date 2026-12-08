<?php
$ownPhoto=(bool)query('SELECT 1 FROM employee_photos WHERE company_id=? AND user_id=?',[$tenant['id'],$user['id']])->fetchColumn();
$geoPolicy=query('SELECT e.workplace_id,e.remote_allowed,w.geo_enabled,w.qr_required FROM employees e LEFT JOIN workplaces w ON w.company_id=e.company_id AND w.id=e.workplace_id WHERE e.company_id=? AND e.user_id=?',[$tenant['id'],$user['id']])->fetch()?:[];
if(!empty($geoPolicy['geo_enabled'])&&!privacy_geo_ready((int)$tenant['id']))$geoPolicy['geo_enabled']=0;
$clock=effective_today((int)$tenant['id'],(int)$user['id'],$tenant['timezone']);
$labels=['entry'=>'Entrada','pause'=>'Inicio de descanso','resume'=>'Reanudación','exit'=>'Salida'];
$states=['out'=>'Fuera de jornada','working'=>'Jornada activa','paused'=>'En descanso'];
$actions=match($clock['state']){'out'=>['entry'],'working'=>['pause','exit'],'paused'=>['resume','exit']};
?>
<section class="panel clock-panel" id="fichaje">
<div class="clock-heading"><div class="employee-cell"><?=photo_avatar((int)$tenant['id'],(int)$user['id'],$user['name'],$ownPhoto)?><div><h2>Mi registro de jornada</h2><p><?=h($tenant['name'])?> · <?=h((new DateTimeImmutable('now',new DateTimeZone($tenant['timezone'])))->format('d/m/Y'))?></p></div></div><span class="clock-status <?=h($clock['state'])?>"><?=h($states[$clock['state']])?></span></div>
<div class="clock-time" id="local-clock" data-timezone="<?=h($tenant['timezone'])?>"><?=h((new DateTimeImmutable('now',new DateTimeZone($tenant['timezone'])))->format('H:i:s'))?></div>
<div class="clock-metrics"><div><small>Trabajo efectivo hoy</small><strong><?=h(clock_duration($clock['work']))?></strong></div><div><small>Descansos hoy</small><strong><?=h(clock_duration($clock['pause']))?></strong></div></div>
<?php
$qrReady=false;
if(!empty($_SESSION['terminal_token'])){
    try{$claims=terminal_verify($_SESSION['terminal_token'],terminal_secret(),time());$qrReady=$claims['company']===(int)$tenant['id']&&$claims['workplace']===(int)($geoPolicy['workplace_id']??0);if(!$qrReady)unset($_SESSION['terminal_token'],$_SESSION['terminal_company']);}
    catch(DomainException $e){unset($_SESSION['terminal_token'],$_SESSION['terminal_company']);}
}
?>
<?php if($qrReady):?><p class="qr-ready">QR validado. Selecciona tu movimiento antes de que caduque.</p><?php elseif(!empty($geoPolicy['qr_required'])):?><p class="qr-ready qr-required">Escanea el QR del centro antes de fichar.</p><?php endif;?>
<?php if(!empty($geoPolicy['geo_enabled'])):?><p class="clock-note">Este centro comprueba la ubicación al fichar. No se realiza seguimiento continuo ni se conservan coordenadas personales.</p><?php endif;?><p id="geo-message" role="status" aria-live="polite"></p>
<div class="clock-actions"><?php foreach($actions as $kind): ?><form method="post" data-geo="<?=!empty($geoPolicy['geo_enabled'])?'1':'0'?>"><?=csrf_field()?><input type="hidden" name="action" value="clock"><input type="hidden" name="kind" value="<?=h($kind)?>"><input type="hidden" name="request_id" value="<?=h(bin2hex(random_bytes(16)))?>"><input type="hidden" name="latitude"><input type="hidden" name="longitude"><input type="hidden" name="accuracy"><?php if(!empty($geoPolicy['remote_allowed'])&&!$qrReady):?><label class="check-inline"><input type="checkbox" name="remote" value="1"> Teletrabajo</label><?php endif;?><button class="clock-button <?=h($kind)?>"><?=h(match($kind){'entry'=>'Fichar entrada','exit'=>'Finalizar jornada','pause'=>'Iniciar descanso','resume'=>'Reanudar jornada'})?></button></form><?php endforeach;?></div>
<?php require __DIR__."/qr-camera.php"; ?><a class="mobile-history-link" href="#movimientos-hoy">Ver movimientos de hoy <span aria-hidden="true">›</span></a><p class="clock-note">Los fichajes utilizan la hora del servidor. Los totales se actualizan al recargar la página.</p>
</section>
<section class="panel" id="movimientos-hoy"><a class="mobile-history-link history-back" href="#fichaje">‹ Volver a fichar</a><h2>Movimientos de hoy</h2><div class="scroll"><table><thead><tr><th>Movimiento</th><th>Hora local</th><th>Ubicación</th></tr></thead><tbody><?php foreach(array_reverse($clock['events']) as $e): ?><tr><td><?=h($labels[$e['kind']])?><?=($e['source']??'')==='correction'?' (rectificado)':''?></td><td><?=h((new DateTimeImmutable($e['recorded_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($tenant['timezone']))->format('H:i:s'))?></td><td><?=h(($e['source']??'')==='correction'?'Rectificado':geo_label(query('SELECT status FROM clock_location WHERE event_id=?',[(int)$e['id']])->fetchColumn()?:null))?></td></tr><?php endforeach;?></tbody></table></div><?php if(!$clock['events']): ?><p>Sin movimientos de hoy.</p><?php endif;?></section>
<script src="/assets/clock.js" defer></script><script src="/assets/location.js" defer></script>
