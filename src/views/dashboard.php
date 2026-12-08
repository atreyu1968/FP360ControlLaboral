<?php
$dashCid=(int)($tenant['id']??0);
$dashRole=$role??'';
$dashName=$tenant['name']??($user['platform_admin']?'Administración global':'Cuenta sin empresa habilitada');
$dashDate=(new DateTimeImmutable('now',new DateTimeZone($tenant['timezone']??'Atlantic/Canary')))->format('d/m/Y');
?>
<section class="panel dashboard" id="inicio">
<div class="dash-welcome"><div><p class="eyebrow">ESPACIO DE TRABAJO · <?=h($dashDate)?></p><h2><?=h($dashName)?></h2><p><?=can_manage_people($dashRole)?'Resumen de plantilla y trámites pendientes.':($dashRole==='employee'?'Accede a tu jornada, horario y documentación.':'Gestiona tu acceso y consulta autorizada.')?></p></div><?php if($user['platform_admin']):?><a class="ui-outline" href="#empresa">Administrar empresas</a><?php endif;?></div>
<?php if($dashCid&&can_manage_people($dashRole)):
$staffCount=(int)query('SELECT COUNT(*) FROM employees e JOIN memberships m ON m.company_id=e.company_id AND m.user_id=e.user_id JOIN users u ON u.id=e.user_id WHERE e.company_id=? AND m.active=1 AND u.active=1',[$dashCid])->fetchColumn();
$pendingClock=(int)query("SELECT COUNT(*) FROM clock_corrections WHERE company_id=? AND status='pending'",[$dashCid])->fetchColumn();
$pendingLeave=(int)query("SELECT COUNT(*) FROM leave_requests WHERE company_id=? AND status='pending'",[$dashCid])->fetchColumn();
$pendingProject=(int)query("SELECT COUNT(*) FROM project_time WHERE company_id=? AND status='pending'",[$dashCid])->fetchColumn();
?>
<div class="dash-metrics">
<?php foreach([['Plantilla activa',$staffCount,'plantilla','people'],['Incidencias pendientes',$pendingClock,'incidencias-list','clock'],['Solicitudes de ausencia',$pendingLeave,'ausencias-solicitudes','calendar'],['Imputaciones pendientes',$pendingProject,'imputaciones','project']] as [$label,$value,$target,$glyph]):?>
<a class="dash-metric" href="#<?=h($target)?>"><span class="metric-icon <?=h($glyph)?>" aria-hidden="true"><?=h(match($glyph){'people'=>'▤','clock'=>'◷','calendar'=>'▦',default=>'▥'})?></span><span class="metric-label"><?=h($label)?></span><strong><?=h($value)?></strong><span class="metric-link">Consultar →</span></a>
<?php endforeach;?></div>
<h3>Accesos rápidos</h3><div class="dash-links"><a href="/analytics.php">Panel de dirección</a><a href="#presencia">Control de presencia</a><a href="#cuadrante">Cuadrante semanal</a><a href="#informes">Registro de jornada</a><a href="#documentos">Gestión documental</a><?php if($dashRole==='company_admin'):?><a href="#instalar-apps">Instalar aplicaciones · QR</a><a href="#privacidad">Protección de datos</a><?php endif;?></div>
<?php elseif($dashRole==='employee'):?><div class="dash-links"><a href="#fichaje">Fichar jornada</a><a href="#cuadrante">Mi horario</a><a href="#vacaciones">Vacaciones y permisos</a><a href="#documentos">Mis documentos</a><a href="#privacidad">Protección de datos</a></div>
<?php elseif(in_array($dashRole,['auditor','advisor'],true)):?><div class="dash-links"><a href="#informes">Consulta de registros</a></div><?php else:?><div class="dash-links"><?php if($user['platform_admin']):?><a href="#empresa">Ver empresas</a><a href="#nueva-empresa">Crear empresa</a><a href="#sistema">Estado del sistema</a><a href="#instalar-apps">Instalar aplicaciones · QR</a><?php else:?><p>Contacte con el superadministrador para habilitar su empresa. No puede elegir otra empresa.</p><?php endif;?></div><?php endif;?>
</section>
