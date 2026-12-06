<?php
declare(strict_types=1);
function rotation_dates(string $from,string $to,array $pattern):array{
    $a=shift_date($from);$b=shift_date($to);
    if($b<$a||$a->diff($b)->days>365||!$pattern||count($pattern)>28)throw new DomainException('Intervalo o ciclo no válido (máximo 366 días y 28 posiciones).');
    foreach($pattern as $s)if(!is_int($s)||$s<1)throw new DomainException('Seleccione un turno en cada posición.');
    $out=[];$i=0;
    for($d=$a;$d<=$b;$d=$d->modify('+1 day'))$out[$d->format('Y-m-d')]=$pattern[$i++%count($pattern)];
    return $out;
}
function rotation_conflict(array $a,array $b):bool{
    if($a['mode']!=='fixed'||(int)$a['end_min']<=1440)return false;
    return $b['mode']==='flexible'||($b['mode']==='fixed'&&(int)$b['start_min']<(int)$a['end_min']-1440);
}
function rotation_apply(int $cid,int $actor,array $data,string $today):int{
    shift_manager($cid,$actor);
    $from=(string)($data['from']??'');$to=(string)($data['to']??'');
    if($from<$today)throw new DomainException('La rotación solo se aplica desde hoy.');
    $raw=(string)($data['pattern']??'');
    if(!preg_match('/^[1-9][0-9]{0,17}(?:,[1-9][0-9]{0,17}){0,27}$/D',$raw))throw new DomainException('Introduzca identificadores de turnos separados por comas.');
    $pattern=array_map('intval',explode(',',$raw));
    $plan=rotation_dates($from,$to,$pattern);
    $ids=array_values(array_unique(array_filter(array_map('intval',(array)($data['employees']??[])),fn($x)=>$x>0)));
    if(!$ids||count($ids)>50||count($ids)*count($plan)>10000)throw new DomainException('Máximo 50 empleados y 10.000 asignaciones por operación.');
    sort($ids);$overwrite=($data['overwrite']??'')==='1';$changes=0;
    db()->beginTransaction();
    try{
        $templates=[];foreach(query('SELECT * FROM shift_templates WHERE company_id=?',[$cid])->fetchAll() as $s)$templates[(int)$s['id']]=$s;
        foreach($pattern as $sid)if(!isset($templates[$sid]))throw new DomainException('Turno no autorizado.');
        foreach($ids as $uid){
            if(!query("SELECT e.user_id FROM employees e JOIN memberships m ON m.company_id=e.company_id AND m.user_id=e.user_id JOIN users u ON u.id=e.user_id WHERE e.company_id=? AND e.user_id=? AND m.active=1 AND m.role='employee' AND u.active=1 FOR UPDATE",[$cid,$uid])->fetch())throw new DomainException('Empleado no autorizado.');
            $existing=[];
            foreach(query('SELECT work_date,shift_id FROM shift_assignments WHERE company_id=? AND user_id=? AND work_date BETWEEN ? AND ?',[$cid,$uid,shift_date($from)->modify('-1 day')->format('Y-m-d'),shift_date($to)->modify('+1 day')->format('Y-m-d')])->fetchAll() as $r)$existing[$r['work_date']]=(int)$r['shift_id'];
            $merged=array_replace($existing,$plan);ksort($merged);
            foreach($plan as $date=>$sid){
                $old=$existing[$date]??null;
                if($old!==null&&$old!==$sid&&!$overwrite)throw new DomainException('Hay asignaciones previas distintas; no se ha guardado ningún cambio.');
                foreach([-1,1] as $offset){
                    $other=shift_date($date)->modify(($offset>0?'+':'').$offset.' day')->format('Y-m-d');
                    if(isset($merged[$other])&&($offset<0?rotation_conflict($templates[$merged[$other]],$templates[$sid]):rotation_conflict($templates[$sid],$templates[$merged[$other]])))throw new DomainException('Solapamiento nocturno en '.$date.'.');
                }
                if($old===$sid)continue;
                query('INSERT INTO shift_assignments(company_id,user_id,work_date,shift_id,assigned_by) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE shift_id=VALUES(shift_id),assigned_by=VALUES(assigned_by),assigned_at=UTC_TIMESTAMP(6)',[$cid,$uid,$date,$sid,$actor]);
                audit($cid,$actor,'shift.rotated',['employee'=>$uid,'date'=>$date,'previous'=>$old,'shift'=>$sid]);$changes++;
            }
        }
        db()->commit();return $changes;
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function profile_update_professional(int $cid,int $actor,int $target,array $data):void{
    shift_manager($cid,$actor);$code=checked_text($data['code']??'',40);
    $department=trim((string)($data['department']??''));if(mb_strlen($department)>120)throw new DomainException('Departamento demasiado largo.');
    $wid=(int)($data['workplace']??0);
    db()->beginTransaction();
    try{
        $p=query('SELECT employee_code,department,workplace_id FROM employees WHERE company_id=? AND user_id=? FOR UPDATE',[$cid,$target])->fetch();
        if(!$p)throw new DomainException('Empleado no autorizado.');
        if($wid&&!query('SELECT id FROM workplaces WHERE company_id=? AND id=?',[$cid,$wid])->fetch())throw new DomainException('Centro no autorizado.');
        query('UPDATE employees SET employee_code=?,department=?,workplace_id=? WHERE company_id=? AND user_id=?',[$code,$department,$wid?:null,$cid,$target]);
        audit($cid,$actor,'employee.professional_updated',['employee'=>$target,'previous'=>$p,'new'=>['employee_code'=>$code,'department'=>$department,'workplace_id'=>$wid?:null]]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function annual_calendar(int $cid,int $actor,int $target,int $year):array{
    $p=profile_load($cid,$actor,$target);
    if($year<2000||$year>2100)throw new DomainException('Año no válido.');
    $from=$year.'-01-01';$to=$year.'-12-31';
    $shifts=shift_range($cid,$from,$to,$target)[$target]??[];
    $holidays=query('SELECT holiday_date,name FROM workplace_holidays WHERE company_id=? AND workplace_id=? AND holiday_date BETWEEN ? AND ?',[$cid,$p['workplace_id'],$from,$to])->fetchAll();
    $holidayMap=array_column($holidays,'name','holiday_date');
    $leaves=query("SELECT start_date,end_date,kind FROM leave_requests WHERE company_id=? AND user_id=? AND status='approved' AND start_date<=? AND end_date>=?",[$cid,$target,$to,$from])->fetchAll();
    $days=[];$sum=0;
    for($d=shift_date($from);$d<=shift_date($to);$d=$d->modify('+1 day')){
        $date=$d->format('Y-m-d');$s=$shifts[$date]??null;$absence=null;
        foreach($leaves as $l)if($l['start_date']<=$date&&$l['end_date']>=$date){$absence=$l['kind'];break;}
        $holiday=$holidayMap[$date]??null;$minutes=(int)($s['target_min']??0);$sum+=$minutes;
        $days[$date]=['shift'=>$s,'holiday'=>$holiday,'absence'=>$absence,'minutes'=>$minutes,'class'=>$absence?'absence':($holiday?'holiday':($s?($s['mode']==='off'?'off':($s['mode']==='flexible'?'flexible':'fixed')):'unassigned'))];
    }
    return ['person'=>$p,'days'=>$days,'nominal'=>$sum];
}
