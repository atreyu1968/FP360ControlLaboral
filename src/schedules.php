<?php
declare(strict_types=1);
function shift_date(string $value): DateTimeImmutable {
    $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$value,new DateTimeZone('UTC'));
    if(!$dt||$dt->format('Y-m-d')!==$value||$value<'2000-01-01'||$value>'2100-12-31')throw new DomainException('Fecha no válida.');
    return $dt;
}
function shift_minute(string $value): int {
    if(!preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/D',$value,$m))throw new DomainException('Hora no válida.');
    return (int)$m[1]*60+(int)$m[2];
}
function shift_label(?int $minute): string {
    return $minute===null?'—':sprintf('%02d:%02d',intdiv($minute%1440,60),$minute%60).($minute>=1440?' (+1)':'');
}
function shift_spec(array $data): array {
    $mode=$data['mode']??'';
    if($mode==='off')return ['mode'=>'off','start'=>null,'end'=>null,'second_start'=>null,'second_end'=>null,'target'=>0];
    if($mode==='flexible'){
        $target=filter_var($data['target']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1440]]);
        if($target===false)throw new DomainException('Duración flexible no válida.');
        return ['mode'=>$mode,'start'=>null,'end'=>null,'second_start'=>null,'second_end'=>null,'target'=>$target];
    }
    if($mode!=='fixed')throw new DomainException('Tipo de turno no válido.');
    $a=shift_minute((string)($data['start']??''));$b=shift_minute((string)($data['end']??''));
    if($b===$a)throw new DomainException('Inicio y fin no pueden coincidir.');
    if($b<$a)$b+=1440;
    $c=$d=null;
    if(($data['second_start']??'')!==''||($data['second_end']??'')!==''){
        $c=shift_minute((string)($data['second_start']??''));$d=shift_minute((string)($data['second_end']??''));
        if($c<$b||$d<=$c||$b>=1440)throw new DomainException('El segundo tramo debe ser posterior al primero y del mismo día.');
    }
    return ['mode'=>$mode,'start'=>$a,'end'=>$b,'second_start'=>$c,'second_end'=>$d,'target'=>$b-$a+($c===null?0:$d-$c)];
}
function shift_manager(int $cid,int $actor):void{
    $m=current_membership($actor,$cid);
    if(!$m||!can_manage_people($m['role']))throw new DomainException('Sin permisos de planificación.');
}
function shift_create(int $cid,int $actor,array $data):void{
    shift_manager($cid,$actor);$name=checked_text($data['name']??'',100);$s=shift_spec($data);
    db()->beginTransaction();
    try{
        query('INSERT INTO shift_templates(company_id,name,mode,start_min,end_min,second_start_min,second_end_min,target_min) VALUES(?,?,?,?,?,?,?,?)',[$cid,$name,$s['mode'],$s['start'],$s['end'],$s['second_start'],$s['second_end'],$s['target']]);
        audit($cid,$actor,'shift.created',['id'=>(int)db()->lastInsertId()]);
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function shift_dates(string $from,string $to,array $days):array{
    $a=shift_date($from);$b=shift_date($to);
    if($b<$a||$a->diff($b)->days>92)throw new DomainException('Seleccione un intervalo de hasta 93 días.');
    $days=array_map('intval',$days);$out=[];
    for($d=$a;$d<=$b;$d=$d->modify('+1 day'))if(in_array((int)$d->format('N'),$days,true))$out[]=$d->format('Y-m-d');
    if(!$out)throw new DomainException('No se seleccionaron días.');
    return $out;
}
function shift_assign(int $cid,int $actor,array $data):void{
    shift_manager($cid,$actor);
    $ids=array_values(array_unique(array_filter(array_map('intval',(array)($data['employees']??[])),fn($x)=>$x>0)));
    if(!$ids||count($ids)>100)throw new DomainException('Seleccione entre 1 y 100 empleados.');
    sort($ids);$dates=shift_dates((string)($data['from']??''),(string)($data['to']??''),(array)($data['days']??[]));
    $sid=(int)($data['shift_id']??0);$overwrite=($data['overwrite']??'')==='1';
    db()->beginTransaction();
    try{
        if(!query('SELECT id FROM shift_templates WHERE company_id=? AND id=?',[$cid,$sid])->fetch())throw new DomainException('Turno no autorizado.');
        foreach($ids as $uid){
            if(!query('SELECT e.user_id FROM employees e JOIN memberships m ON m.company_id=e.company_id AND m.user_id=e.user_id JOIN users u ON u.id=e.user_id WHERE e.company_id=? AND e.user_id=? AND m.active=1 AND u.active=1 FOR UPDATE',[$cid,$uid])->fetch())throw new DomainException('Empleado no autorizado.');
            foreach($dates as $date){
                $old=query('SELECT shift_id FROM shift_assignments WHERE company_id=? AND user_id=? AND work_date=?',[$cid,$uid,$date])->fetch();
                if($old&&(int)$old['shift_id']===$sid)continue;
                if($old&&!$overwrite)throw new DomainException('Existen asignaciones previas. Active la sustitución explícita si procede.');
                if($old)query('UPDATE shift_assignments SET shift_id=?,assigned_by=?,assigned_at=UTC_TIMESTAMP(6) WHERE company_id=? AND user_id=? AND work_date=?',[$sid,$actor,$cid,$uid,$date]);
                else query('INSERT INTO shift_assignments(company_id,user_id,work_date,shift_id,assigned_by) VALUES(?,?,?,?,?)',[$cid,$uid,$date,$sid,$actor]);
                audit($cid,$actor,'shift.assigned',['employee'=>$uid,'date'=>$date,'previous'=>$old?(int)$old['shift_id']:null,'shift'=>$sid]);
            }
        }
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function shift_week(string $date):array{
    $m=shift_date($date)->modify('monday this week');
    return array_map(fn($i)=>$m->modify("+$i days")->format('Y-m-d'),range(0,6));
}
function shift_range(int $cid,string $from,string $to,?int $uid=null):array{
    $sql='SELECT a.user_id,a.work_date,s.name,s.mode,s.start_min,s.end_min,s.second_start_min,s.second_end_min,s.target_min FROM shift_assignments a JOIN shift_templates s ON s.company_id=a.company_id AND s.id=a.shift_id WHERE a.company_id=? AND a.work_date BETWEEN ? AND ?';
    $params=[$cid,$from,$to];if($uid!==null){$sql.=' AND a.user_id=?';$params[]=$uid;}
    $out=[];foreach(query($sql,$params)->fetchAll() as $r)$out[$r['user_id']][$r['work_date']]=$r;
    return $out;
}
function shift_description(array $s):string{
    if($s['mode']==='off')return 'Descanso';
    if($s['mode']==='flexible')return clock_duration((int)$s['target_min']*60).' flexible';
    return shift_label((int)$s['start_min']).'–'.shift_label((int)$s['end_min']).($s['second_start_min']===null?'':' / '.shift_label((int)$s['second_start_min']).'–'.shift_label((int)$s['second_end_min']));
}
