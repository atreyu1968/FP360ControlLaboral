<?php
declare(strict_types=1);
function report_period(string $from,string $to):array {
    $a=shift_date($from);$b=shift_date($to);
    if($b<$a||$a->diff($b)->days>30)throw new DomainException('Seleccione un intervalo de hasta 31 días.');
    return [$a,$b];
}
function report_access_check(int $cid,int $uid,string $from,string $to):array {
    report_period($from,$to);
    $m=current_membership($uid,$cid);
    if(!$m||!in_array($m['role'],['company_admin','hr','employee','auditor','advisor'],true))throw new DomainException('Acceso no autorizado.');
    if($m['role']==='auditor'){
        $g=query('SELECT range_start,range_end FROM report_access WHERE company_id=? AND user_id=? AND valid_until>UTC_TIMESTAMP()',[$cid,$uid])->fetch();
        if(!$g||$from<$g['range_start']||$to>$g['range_end'])throw new DomainException('Acceso temporal caducado o periodo no autorizado.');
    }
    return $m;
}
function report_staff(int $cid,int $uid,string $role):array {
    $sql='SELECT e.user_id,e.employee_code,u.name FROM employees e JOIN users u ON u.id=e.user_id WHERE e.company_id=?';
    $args=[$cid];
    if($role==='employee'){$sql.=' AND e.user_id=?';$args[]=$uid;}
    return query($sql.' ORDER BY u.name,e.user_id',$args)->fetchAll();
}
function report_seconds(int $s):string {
    return sprintf('%02d:%02d:%02d',intdiv($s,3600),intdiv($s%3600,60),$s%60);
}
function report_local(string $utc,string $zone):string {
    return (new DateTimeImmutable($utc,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($zone))->format('Y-m-d H:i:s P');
}
function report_daily(array $history,string $from,string $to,string $zone,int $now):array {
    [$a,$b]=report_period($from,$to);$out=[];
    for($d=$a;$d<=$b;$d=$d->modify('+1 day')){
        $date=$d->format('Y-m-d');
        [$start,$end]=bank_day_bounds($date,$zone);
        if($start>$now)continue;
        // Half-open local day: midnight events belong to the next day.
        $limit=min($end,$now);
        $summary=clock_summary($history,$limit,$start);
        $events=[];$stateAtEnd='out';
        foreach($history as $e){
            $ts=(new DateTimeImmutable($e['recorded_at'],new DateTimeZone('UTC')))->getTimestamp();
            if($ts>=$end||$ts>$now)break;
            $stateAtEnd=clock_state($e['kind']);
            if($ts>=$start)$events[]=$e;
        }
        $flag=$limit<$end?'Día en curso':($stateAtEnd!=='out'?'Jornada abierta al cierre civil':(!$events&&$summary['work']===0&&$summary['pause']===0?'Sin movimientos':'Registro cerrado'));
        $out[]=['date'=>$date,'work'=>$summary['work'],'pause'=>$summary['pause'],'status'=>$flag,'events'=>$events];
    }
    return $out;
}
function report_build(int $cid,int $actor,string $from,string $to,int $selected=0):array {
    $m=report_access_check($cid,$actor,$from,$to);
    $staff=report_staff($cid,$actor,$m['role']);
    if($selected){$staff=array_values(array_filter($staff,fn($p)=>(int)$p['user_id']===$selected));if(!$staff)throw new DomainException('Empleado no autorizado.');}
    if(count($staff)>100)throw new DomainException('Seleccione un empleado: máximo 100 por informe colectivo.');
    $zone=$m['timezone'];$people=[];$now=time();
    [$a]=bank_day_bounds($from,$zone);[, $b]=bank_day_bounds($to,$zone);
    foreach($staff as $p){
        $uid=(int)$p['user_id'];[$original,$approved]=correction_history($cid,$uid);
        $effective=correction_apply($original,$approved);$daily=report_daily($effective,$from,$to,$zone,$now);
        $inRange=fn($v)=>$v!==null&&($t=(new DateTimeImmutable($v,new DateTimeZone('UTC')))->getTimestamp())>=$a&&$t<$b&&$t<=$now;
        $originals=array_values(array_filter($original,fn($e)=>$inRange($e['recorded_at'])));
        $byId=[];foreach($original as $e)$byId[(int)$e['id']]=$e;
        $changes=[];
        foreach($approved as $c){
            $target=$byId[(int)$c['target_id']]??null;
            if($inRange($c['proposed_at'])||$inRange($target['recorded_at']??null)){
                $changes[]=['id'=>$c['id'],'operation'=>$c['operation'],'target_id'=>$c['target_id'],'original_at'=>$target['recorded_at']??null,'kind'=>$c['proposed_kind'],'proposed_at'=>$c['proposed_at'],'decided_at'=>$c['decided_at'],'decided_by'=>$c['decided_by']];
            }
        }
        $people[]=$p+['daily'=>$daily,'originals'=>$originals,'changes'=>$changes,'total_work'=>array_sum(array_column($daily,'work')),'total_pause'=>array_sum(array_column($daily,'pause'))];
    }
    return ['company'=>$m['name'],'timezone'=>$zone,'from'=>$from,'to'=>$to,'generated_at'=>gmdate('Y-m-d H:i:s'),'people'=>$people];
}
function report_csv_cell(mixed $v):string {
    $s=(string)$v;
    // Excel formula injection protection, including leading control characters.
    if(preg_match('/^[\x00-\x20]*[=+@-]/',$s)||preg_match('/^[\t\r\n]/',$s))return "'".$s;
    return $s;
}
function report_table(array $report,string $type):array {
    $rows=[];
    if($type==='daily'){
        $rows[]=['Empresa','Código','Empleado','Fecha local','Trabajo efectivo','Descansos','Estado','Zona horaria'];
        foreach($report['people'] as $p)foreach($p['daily'] as $d)$rows[]=[$report['company'],$p['employee_code'],$p['name'],$d['date'],report_seconds($d['work']),report_seconds($d['pause']),$d['status'],$report['timezone']];
    }elseif($type==='events'){
        $rows[]=['Empresa','Código','Empleado','Fuente','ID','Movimiento','Fecha hora UTC','Fecha hora local','Canal','Centro del terminal (ID)','Dispositivo (ID)','Comprobación de ubicación','Distancia (m)','Precisión (m)'];
        foreach($report['people'] as $p){
            foreach($p['originals'] as $e)$rows[]=[$report['company'],$p['employee_code'],$p['name'],'Original',$e['id'],$e['kind'],$e['recorded_at'],report_local($e['recorded_at'],$report['timezone']),$e['channel']??'',$e['terminal_workplace_id']??'',$e['tablet_device_id']??'',$e['location_status']??'',$e['distance_m']??'',$e['accuracy_m']??''];
            foreach($p['daily'] as $d)foreach($d['events'] as $e)$rows[]=[$report['company'],$p['employee_code'],$p['name'],'Efectivo',$e['id'],$e['kind'],$e['recorded_at'],report_local($e['recorded_at'],$report['timezone']),$e['channel']??'',$e['terminal_workplace_id']??'',$e['tablet_device_id']??'',$e['location_status']??'',$e['distance_m']??'',$e['accuracy_m']??''];
        }
    }elseif($type==='changes'){
        $rows[]=['Empresa','Código','Empleado','Rectificación','Operación','ID original','Original UTC','Movimiento propuesto','Propuesta UTC','Resolución UTC','Responsable ID'];
        foreach($report['people'] as $p)foreach($p['changes'] as $e)$rows[]=[$report['company'],$p['employee_code'],$p['name'],$e['id'],$e['operation'],$e['target_id'],$e['original_at'],$e['kind'],$e['proposed_at'],$e['decided_at'],$e['decided_by']];
    }else throw new DomainException('Informe no válido.');
    return $rows;
}
function report_csv(array $rows):string {
    $stream=fopen('php://temp','w+');
    fwrite($stream,"\xEF\xBB\xBF");
    foreach($rows as $row)fputcsv($stream,array_map('report_csv_cell',$row),';','"','');
    rewind($stream);$out=stream_get_contents($stream);fclose($stream);return $out;
}
function report_grant(int $cid,int $actor,array $data):void {
    $m=current_membership($actor,$cid);
    if(!$m||$m['role']!=='company_admin')throw new DomainException('Solo administración de empresa.');
    $email=checked_email($data['email']??'');$name=checked_text($data['name']??'',180);
    $password=checked_password($data['password']??'');
    $from=(string)($data['from']??'');$to=(string)($data['to']??'');
    [$a,$b]=leave_dates($from,$to);
    $hours=filter_var($data['hours']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>168]]);
    if($hours===false)throw new DomainException('Vigencia no válida.');
    db()->beginTransaction();
    try{
        query('INSERT INTO users(email,name,password_hash,company_scope_id) VALUES(?,?,?,?)',[$email,$name,hash_password($password),$cid]);
        $uid=(int)db()->lastInsertId();
        query("INSERT INTO memberships(company_id,user_id,role) VALUES(?,?,'auditor')",[$cid,$uid]);
        query('INSERT INTO report_access(company_id,user_id,valid_until,range_start,range_end,granted_by) VALUES(?,?,?,?,?,?)',[$cid,$uid,gmdate('Y-m-d H:i:s',time()+$hours*3600),$from,$to,$actor]);
        audit($cid,$actor,'report.granted',['user'=>$uid,'from'=>$from,'to'=>$to,'hours'=>$hours]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function report_revoke(int $cid,int $actor,int $target):void {
    $m=current_membership($actor,$cid);
    if(!$m||$m['role']!=='company_admin')throw new DomainException('Sin permisos.');
    db()->beginTransaction();
    try{
        if(!query("SELECT user_id FROM memberships WHERE company_id=? AND user_id=? AND role='auditor' FOR UPDATE",[$cid,$target])->fetch())throw new DomainException('Cuenta no autorizada.');
        query('UPDATE report_access SET valid_until=UTC_TIMESTAMP() WHERE company_id=? AND user_id=?',[$cid,$target]);
        query('UPDATE memberships SET active=0 WHERE company_id=? AND user_id=?',[$cid,$target]);
        audit($cid,$actor,'report.revoked',['user'=>$target]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
