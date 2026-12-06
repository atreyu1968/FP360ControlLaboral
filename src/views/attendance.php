<?php
$rows=query("SELECT u.name,e.employee_code, (SELECT ce.kind FROM clock_events ce WHERE ce.company_id=e.company_id AND ce.user_id=e.user_id ORDER BY ce.id DESC LIMIT 1) AS last_kind, (SELECT ce.recorded_at FROM clock_events ce WHERE ce.company_id=e.company_id AND ce.user_id=e.user_id ORDER BY ce.id DESC LIMIT 1) AS last_at FROM employees e JOIN users u ON u.id=e.user_id JOIN memberships m ON m.company_id=e.company_id AND m.user_id=e.user_id WHERE e.company_id=? AND u.active=1 AND m.active=1 ORDER BY u.name",[$tenant['id']])->fetchAll();
foreach($rows as &$row){
    $person=query('SELECT user_id FROM employees WHERE company_id=? AND employee_code=?',[$tenant['id'],$row['employee_code']])->fetch();
    $history=effective_history((int)$tenant['id'],(int)$person['user_id']);
    $last=$history?end($history):null;
    $row['last_kind']=$last['kind']??null;$row['last_at']=$last['recorded_at']??null;
}
unset($row);
$counts=['working'=>0,'paused'=>0,'out'=>0];foreach($rows as $r) $counts[clock_state($r['last_kind'])]++;
$stateLabels=['working'=>'Trabajando','paused'=>'En descanso','out'=>'Fuera de jornada'];
?>
<section class="panel" id="presencia"><h2>Control de presencia</h2><p>Estado al cargar esta página · <?=h($tenant['name'])?></p><div class="attendance-grid"><?php foreach($counts as $s=>$n):?><div><small><?=h($stateLabels[$s])?></small><strong><?=h($n)?></strong></div><?php endforeach;?></div><div class="scroll"><table><thead><tr><th>Código</th><th>Empleado</th><th>Estado</th><th>Último movimiento</th></tr></thead><tbody><?php foreach($rows as $r):$s=clock_state($r['last_kind']);?><tr><td><?=h($r['employee_code'])?></td><td><?=h($r['name'])?></td><td><span class="clock-status <?=h($s)?>"><?=h($stateLabels[$s])?></span></td><td><?=h($r['last_at']?(new DateTimeImmutable($r['last_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($tenant['timezone']))->format('d/m/Y H:i:s'):'Sin fichajes')?></td></tr><?php endforeach;?></tbody></table></div></section>
