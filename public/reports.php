<?php
declare(strict_types=1);
foreach(['bootstrap','clock','corrections','schedules','leave','time_bank','reports','report_xlsx','staff_admin','brand_logo'] as $module)require_once __DIR__.'/../src/'.$module.'.php';
header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
begin_session();
try{
    if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Utilice el formulario de informes.');}
    csrf_check();$user=current_user();if(!$user)throw new DomainException('Inicie sesión.');
    $cid=(int)($_SESSION['company']??0);$uid=(int)$user['id'];
    $from=(string)($_POST['from']??'');$to=(string)($_POST['to']??'');$selected=(int)($_POST['employee']??0);
    $format=$_POST['format']??'html';if(!in_array($format,['html','csv_daily','csv_events','csv_changes','xlsx'],true))throw new DomainException('Formato no válido.');
    db()->beginTransaction();
    $report=report_build($cid,$uid,$from,$to,$selected);
    $data=null;$mime=null;$ext=null;
    if($format==='xlsx'){
        $data=report_xlsx(['Jornadas'=>report_table($report,'daily'),'Fichajes'=>report_table($report,'events'),'Rectificaciones'=>report_table($report,'changes')]);
        $mime='application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';$ext='xlsx';
    }elseif(str_starts_with($format,'csv_')){
        $data=report_csv(report_table($report,substr($format,4)));$mime='text/csv; charset=UTF-8';$ext='csv';
    }
    audit($cid,$uid,'report.generated',['format'=>$format,'from'=>$from,'to'=>$to,'employee'=>$selected]);db()->commit();
    if($data!==null){header('Content-Type: '.$mime);header('Content-Disposition: attachment; filename="fp360-'.$from.'-'.$to.'-'.$format.'.'.$ext.'"');echo $data;exit;}
}catch(DomainException $e){if(db()->inTransaction())db()->rollBack();http_response_code(400);exit(h($e->getMessage()));}
catch(Throwable $e){if(db()->inTransaction())db()->rollBack();http_response_code(500);error_log('FP360 report failed: '.get_class($e));exit('No se pudo generar el informe.');}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Informe de jornada · FP360</title><link rel="stylesheet" href="/assets/style.css"><link rel="stylesheet" href="/assets/reports.css"><link rel="stylesheet" href="/assets/staff.css"></head><body><main class="report-page"><div class="report-toolbar"><a href="<?=h(workspace_url())?>#informes">Volver a informes</a><button type="button" id="print-report">Imprimir / guardar PDF</button></div><section class="panel"><div class="report-brand"><?php if(brand_logo_exists((int)$cid)):?><?=brand_mark((int)$cid,brand_get((int)$cid))?><?php else:?><img src="/assets/icon-192.svg" width="48" height="48" alt=""><?php endif;?><div><h1>Registro de jornada</h1><p>FP360 Control Laboral · <?=h($report['company'])?></p></div></div><p>Periodo: <?=h($from)?> a <?=h($to)?> · Zona: <?=h($report['timezone'])?> · Generado UTC: <?=h($report['generated_at'])?></p><p>Informe de desarrollo, no certificado. Los tiempos se agrupan por día civil local; las jornadas abiertas deben revisarse.</p></section>
<?php foreach($report['people'] as $p):?><section class="panel report-person"><h2><?=h($p['name'])?> · <?=h($p['employee_code'])?></h2><p>Trabajo efectivo: <strong><?=h(report_seconds($p['total_work']))?></strong> · Descansos: <?=h(report_seconds($p['total_pause']))?></p><div class="scroll"><table><thead><tr><th>Fecha local</th><th>Trabajo efectivo</th><th>Descansos</th><th>Estado</th></tr></thead><tbody><?php foreach($p['daily'] as $d):?><tr><td><?=h($d['date'])?></td><td><?=h(report_seconds($d['work']))?></td><td><?=h(report_seconds($d['pause']))?></td><td><?=h($d['status'])?></td></tr><?php endforeach;?></tbody></table></div>
<h3>Fichajes efectivos</h3><div class="scroll"><table><thead><tr><th>ID</th><th>Movimiento</th><th>Fecha y hora local</th><th>Fuente</th><th>Canal</th><th>Ubicación</th></tr></thead><tbody><?php foreach($p['daily'] as $d)foreach($d['events'] as $e):?><tr><td><?=h($e['id'])?></td><td><?=h($e['kind'])?></td><td><?=h(report_local($e['recorded_at'],$report['timezone']))?></td><td><?=h($e['source'])?></td><td><?=h($e['channel']??'—')?></td><td><?=h($e['location_status']??'—')?></td></tr><?php endforeach;?></tbody></table></div>
<h3>Fichajes originales</h3><div class="scroll"><table><thead><tr><th>ID</th><th>Movimiento</th><th>Fecha y hora UTC</th><th>Canal</th><th>Ubicación</th></tr></thead><tbody><?php foreach($p['originals'] as $e):?><tr><td><?=h($e['id'])?></td><td><?=h($e['kind'])?></td><td><?=h($e['recorded_at'])?></td><td><?=h($e['channel']??'—')?></td><td><?=h($e['location_status']??'—')?></td></tr><?php endforeach;?></tbody></table></div>
<h3>Rectificaciones aprobadas</h3><div class="scroll"><table><thead><tr><th>ID</th><th>Operación</th><th>Original</th><th>Propuesta UTC</th><th>Resolución UTC</th><th>Responsable ID</th></tr></thead><tbody><?php foreach($p['changes'] as $e):?><tr><td><?=h($e['id'])?></td><td><?=h($e['operation'])?></td><td><?=h($e['target_id'])?></td><td><?=h($e['proposed_at'])?></td><td><?=h($e['decided_at'])?></td><td><?=h($e['decided_by'])?></td></tr><?php endforeach;?></tbody></table></div></section><?php endforeach;?>
</main><script src="/assets/reports.js" defer></script></body></html>
