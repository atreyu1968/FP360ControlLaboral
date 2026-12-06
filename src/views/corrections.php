<?php
$cid=(int)$tenant['id'];$uid=(int)$user['id'];
$kinds=['entry'=>'Entrada','pause'=>'Inicio de descanso','resume'=>'Reanudación','exit'=>'Salida'];
$ops=['insert'=>'Añadir fichaje','replace'=>'Rectificar fichaje','remove'=>'Anular fichaje'];
$statuses=['pending'=>'Pendiente','approved'=>'Aprobada','rejected'=>'Rechazada'];
$localDate=fn($s)=>$s?(new DateTimeImmutable($s,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($tenant['timezone']))->format('d/m/Y H:i:s'):'—';
$mine=$role==='employee';
$requests=$mine?query('SELECT c.*,u.name FROM clock_corrections c JOIN users u ON u.id=c.user_id WHERE c.company_id=? AND c.user_id=? ORDER BY c.id DESC LIMIT 100',[$cid,$uid])->fetchAll():query('SELECT c.*,u.name FROM clock_corrections c JOIN users u ON u.id=c.user_id WHERE c.company_id=? ORDER BY (c.status=\'pending\') DESC,c.id DESC LIMIT 100',[$cid])->fetchAll();
?>
<?php if($mine): $originals=query('SELECT id,kind,recorded_at FROM clock_events WHERE company_id=? AND user_id=? ORDER BY id DESC LIMIT 200',[$cid,$uid])->fetchAll(); ?>
<section class="panel" id="incidencias"><h2>Solicitar rectificación</h2><p>Si olvidaste fichar o cometiste un error, solicita una corrección. Tu registro original se conservará.</p>
<form method="post" class="formgrid"><?=csrf_field()?><input type="hidden" name="action" value="correction_request">
<label>Tipo de solicitud<select name="operation" id="correction-op"><?php foreach($ops as $k=>$label):?><option value="<?=h($k)?>"><?=h($label)?></option><?php endforeach;?></select></label>
<label id="correction-target">Fichaje original<select name="target_id"><option value="">Seleccionar</option><?php foreach($originals as $e):?><option value="<?=h($e['id'])?>"><?=h($kinds[$e['kind']].' · '.$localDate($e['recorded_at']))?></option><?php endforeach;?></select></label>
<label id="correction-kind">Movimiento propuesto<select name="kind"><?php foreach($kinds as $k=>$label):?><option value="<?=h($k)?>"><?=h($label)?></option><?php endforeach;?></select></label>
<label id="correction-date">Fecha y hora local<input type="datetime-local" name="local_at"></label>
<label class="wide">Motivo de la incidencia<textarea name="reason" maxlength="1000" required rows="3" placeholder="Explica el motivo de la solicitud"></textarea></label>
<button>Enviar solicitud</button></form></section>
<script src="/assets/corrections.js" defer></script>
<?php endif;?>
<section class="panel" id="incidencias-list"><div class="clock-heading"><div><h2><?= $mine?'Mis solicitudes':'Incidencias de registro horario' ?></h2><p><?= $mine?'Consulta el estado de tus solicitudes.':'Revisa las solicitudes de la plantilla y documenta cada decisión.' ?></p></div><span class="clock-status paused"><?=count(array_filter($requests,fn($r)=>$r['status']==='pending'))?> pendientes en este listado</span></div>
<?php if(!$requests):?><p>No hay solicitudes.</p><?php endif;?>
<?php foreach($requests as $r):?>
<article class="incident"><div class="clock-heading"><strong>#<?=h($r['id'])?> · <?=h($ops[$r['operation']])?><?=!$mine?' · '.h($r['name']):''?></strong><span class="clock-status <?=h(match($r['status']){'approved'=>'working','pending'=>'paused',default=>'out'})?>"><?=h($statuses[$r['status']])?></span></div>
<p class="incident-meta">Solicitada: <?=h($localDate($r['requested_at']))?> · Fichaje original: <?=h($r['target_id']??'—')?> · Propuesta: <?=h($kinds[$r['proposed_kind']]??'—')?> <?=h($localDate($r['proposed_at']))?></p><p><?=h($r['reason'])?></p>
<?php if($r['status']!=='pending'):?><p>Resolución: <?=h($r['decision_reason'])?> · <?=h($localDate($r['decided_at']))?></p>
<?php elseif(!$mine):?><form method="post" class="decision-form"><?=csrf_field()?><input type="hidden" name="action" value="correction_decide"><input type="hidden" name="id" value="<?=h($r['id'])?>"><label>Motivo de la resolución<textarea name="reason" rows="2" required maxlength="1000"></textarea></label><div class="clock-actions"><button class="clock-button entry" name="decision" value="approved">Aprobar</button><button class="clock-button exit" name="decision" value="rejected">Rechazar</button></div></form><?php endif;?></article>
<?php endforeach;?></section>
