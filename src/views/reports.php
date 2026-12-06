<?php
$cid=(int)$tenant['id'];$uid=(int)$user['id'];
$staff=[];
$now=new DateTimeImmutable('now',new DateTimeZone($tenant['timezone']));
$from=$now->format('Y-m-01');$to=$now->format('Y-m-d');$grant=null;
if($role==='auditor'){
    $grant=query('SELECT range_start,range_end,valid_until FROM report_access WHERE company_id=? AND user_id=? AND valid_until>UTC_TIMESTAMP()',[$cid,$uid])->fetch();
    if($grant){$from=$grant['range_start'];$to=min($grant['range_end'],shift_date($from)->modify('+30 days')->format('Y-m-d'));}
}
if($role!=='auditor'||$grant)$staff=report_staff($cid,$uid,$role);
?>
<section class="panel" id="informes"><h2><?=$role==='auditor'?'Consulta de inspección y auditoría':'Informes de registro horario'?></h2><p>Seleccione el periodo (máximo 31 días) y el formato. Los informes distinguen fichajes originales y rectificados.</p>
<?php if($role==='auditor'&&!$grant):?><p class="error">La autorización temporal ha caducado o no existe.</p><?php else:?>
<?php if($grant):?><p class="report-access-note">Acceso de solo lectura · Periodo autorizado: <?=h($grant['range_start'])?> a <?=h($grant['range_end'])?> · Vigente hasta <?=h($grant['valid_until'])?> UTC.</p><?php endif;?>
<form method="post" action="/reports.php" class="formgrid"><?=csrf_field()?><label>Empleado<select name="employee"><?php if($role!=='employee'):?><option value="0">Todos los empleados</option><?php endif;?><?php foreach($staff as $p):?><option value="<?=h($p['user_id'])?>"><?=h($p['name'])?> · <?=h($p['employee_code'])?></option><?php endforeach;?></select></label><label>Desde<input type="date" name="from" required value="<?=h($from)?>"></label><label>Hasta<input type="date" name="to" required value="<?=h($to)?>"></label><div class="report-actions"><button name="format" value="html">Ver / imprimir PDF</button><button name="format" value="xlsx">Descargar Excel</button><button name="format" value="csv_daily">CSV jornadas</button><button name="format" value="csv_events">CSV fichajes</button><button name="format" value="csv_changes">CSV rectificaciones</button></div></form>
<?php endif;?></section>
<?php if($role==='company_admin'):$grants=query("SELECT a.*,u.name,u.email,m.active FROM report_access a JOIN users u ON u.id=a.user_id JOIN memberships m ON m.company_id=a.company_id AND m.user_id=a.user_id WHERE a.company_id=? ORDER BY a.valid_until DESC",[$cid])->fetchAll();?>
<section class="panel" id="inspeccion"><h2>Autorizar acceso temporal de consulta</h2><p>Cuenta individual de solo lectura, limitada a esta empresa y a un intervalo de fechas. Entregue las credenciales por un canal seguro y revoque el acceso cuando termine la consulta.</p>
<form method="post" class="formgrid"><?=csrf_field()?><input type="hidden" name="action" value="report_grant"><label>Nombre<input name="name" required maxlength="180"></label><label>Correo de cuenta nueva<input name="email" type="email" required></label><label>Contraseña inicial<input name="password" type="password" minlength="12" maxlength="72" required autocomplete="new-password"></label><label>Desde<input type="date" name="from" required></label><label>Hasta<input type="date" name="to" required></label><label>Vigencia en horas (1–168)<input name="hours" type="number" min="1" max="168" value="24" required></label><button>Autorizar acceso</button></form>
<div class="scroll report-grants"><table><thead><tr><th>Cuenta</th><th>Periodo</th><th>Vigencia UTC</th><th>Acción</th></tr></thead><tbody><?php foreach($grants as $g):?><tr><td><?=h($g['name'])?> · <?=h($g['email'])?></td><td><?=h($g['range_start'])?> – <?=h($g['range_end'])?></td><td><?=h($g['valid_until'])?></td><td><?php if($g['active']):?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="report_revoke"><input type="hidden" name="target" value="<?=h($g['user_id'])?>"><button>Revocar</button></form><?php else:?>Revocado<?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section><?php endif;?>
