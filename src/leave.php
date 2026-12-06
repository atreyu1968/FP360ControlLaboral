<?php
declare(strict_types=1);
function leave_dates(string $start,string $end):array {
    $a=shift_date($start);$b=shift_date($end);
    if($b<$a||$a->diff($b)->days>365)throw new DomainException('Intervalo no válido (máximo 366 días).');
    return [$a,$b];
}
function leave_days(string $start,string $end):int {
    [$a,$b]=leave_dates($start,$end);
    if($a->format('Y')!==$b->format('Y'))throw new DomainException('Divida las vacaciones en solicitudes por año natural.');
    return (int)$a->diff($b)->days+1;
}
function leave_balance(int $cid,int $uid,int $year):array {
    $row=query('SELECT days_allowed FROM leave_allowances WHERE company_id=? AND user_id=? AND leave_year=?',[$cid,$uid,$year])->fetch();
    $used=query("SELECT COALESCE(SUM(charged_days),0) AS n FROM leave_requests WHERE company_id=? AND user_id=? AND kind='vacation' AND status='approved' AND start_date BETWEEN ? AND ?",[$cid,$uid,sprintf('%04d-01-01',$year),sprintf('%04d-12-31',$year)])->fetch();
    $pending=query("SELECT COALESCE(SUM(charged_days),0) AS n FROM leave_requests WHERE company_id=? AND user_id=? AND kind='vacation' AND status='pending' AND start_date BETWEEN ? AND ?",[$cid,$uid,sprintf('%04d-01-01',$year),sprintf('%04d-12-31',$year)])->fetch();
    $allowed=$row?(int)$row['days_allowed']:null;$taken=(int)$used['n'];
    return ['allowed'=>$allowed,'used'=>$taken,'pending'=>(int)$pending['n'],'remaining'=>$allowed===null?null:$allowed-$taken];
}
function leave_lock_employee(int $cid,int $uid):void {
    if(!query('SELECT user_id FROM employees WHERE company_id=? AND user_id=? FOR UPDATE',[$cid,$uid])->fetch())throw new DomainException('Empleado no autorizado.');
}
function leave_allowance(int $cid,int $actor,array $data):void {
    shift_manager($cid,$actor);$uid=(int)($data['employee']??0);
    $year=filter_var($data['year']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>2000,'max_range'=>2100]]);
    $days=filter_var($data['days']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>366]]);
    if($year===false||$days===false)throw new DomainException('Saldo no válido.');
    db()->beginTransaction();
    try{
        leave_lock_employee($cid,$uid);$old=leave_balance($cid,$uid,$year);
        if($days<$old['used'])throw new DomainException('El saldo no puede ser menor que las vacaciones aprobadas.');
        query('INSERT INTO leave_allowances(company_id,user_id,leave_year,days_allowed) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE days_allowed=VALUES(days_allowed)',[$cid,$uid,$year,$days]);
        audit($cid,$actor,'leave.allowance',['employee'=>$uid,'year'=>$year,'old'=>$old['allowed'],'new'=>$days]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function leave_overlap(int $cid,int $uid,string $start,string $end,int $exclude=0):bool {
    return (bool)query("SELECT id FROM leave_requests WHERE company_id=? AND user_id=? AND id<>? AND status IN ('pending','approved') AND start_date<=? AND end_date>=? LIMIT 1",[$cid,$uid,$exclude,$end,$start])->fetch();
}
function leave_request(int $cid,int $uid,array $data):void {
    $m=current_membership($uid,$cid);
    if(!$m||$m['role']!=='employee')throw new DomainException('Empleado no autorizado.');
    $kind=$data['kind']??'';if(!in_array($kind,['vacation','paid','unpaid','other'],true))throw new DomainException('Tipo no válido.');
    $start=(string)($data['start']??'');$end=(string)($data['end']??'');leave_dates($start,$end);
    $days=$kind==='vacation'?leave_days($start,$end):0;
    $note=trim((string)($data['note']??''));if(mb_strlen($note)>500)throw new DomainException('Observación demasiado larga.');
    db()->beginTransaction();
    try{
        leave_lock_employee($cid,$uid);
        if(leave_overlap($cid,$uid,$start,$end))throw new DomainException('Ya existe una solicitud pendiente o aprobada en esas fechas.');
        if($days){
            $b=leave_balance($cid,$uid,(int)substr($start,0,4));
            if($b['remaining']===null||$days>$b['remaining']-$b['pending'])throw new DomainException('Saldo insuficiente o no configurado.');
        }
        query('INSERT INTO leave_requests(company_id,user_id,kind,start_date,end_date,charged_days,note) VALUES(?,?,?,?,?,?,?)',[$cid,$uid,$kind,$start,$end,$days,$note]);
        audit($cid,$uid,'leave.requested',['id'=>(int)db()->lastInsertId()]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function leave_decide(int $cid,int $actor,int $id,string $decision,string $note):void {
    if(!in_array($decision,['approved','rejected','cancelled'],true))throw new DomainException('Decisión no válida.');
    if($decision!=='cancelled')shift_manager($cid,$actor);
    else { $m=current_membership($actor,$cid);if(!$m||$m['role']!=='employee')throw new DomainException('Operación no autorizada.'); }
    $note=checked_text($note,500);
    $r=query('SELECT user_id FROM leave_requests WHERE company_id=? AND id=?',[$cid,$id])->fetch();
    if(!$r)throw new DomainException('Solicitud no encontrada.');
    $uid=(int)$r['user_id'];
    db()->beginTransaction();
    try{
        leave_lock_employee($cid,$uid);
        $r=query('SELECT * FROM leave_requests WHERE company_id=? AND id=? FOR UPDATE',[$cid,$id])->fetch();
        if($r['status']!=='pending')throw new DomainException('Solo se pueden resolver solicitudes pendientes.');
        if($decision==='cancelled'?$actor!==$uid:$actor===$uid)throw new DomainException('Operación no autorizada.');
        if($decision==='approved'){
            if(leave_overlap($cid,$uid,$r['start_date'],$r['end_date'],$id))throw new DomainException('Existe una solicitud solapada.');
            if($r['kind']==='vacation'){
                $b=leave_balance($cid,$uid,(int)substr($r['start_date'],0,4));
                if($b['remaining']===null||(int)$r['charged_days']>$b['remaining'])throw new DomainException('Saldo insuficiente.');
            }
        }
        query('UPDATE leave_requests SET status=?,decided_by=?,decided_at=UTC_TIMESTAMP(6),decision_note=? WHERE company_id=? AND id=?',[$decision,$actor,$note,$cid,$id]);
        audit($cid,$actor,'leave.'.$decision,['id'=>$id]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function holiday_create(int $cid,int $actor,array $data):void {
    shift_manager($cid,$actor);$wid=(int)($data['workplace']??0);$date=shift_date((string)($data['date']??''))->format('Y-m-d');
    $name=checked_text($data['name']??'',150);$scope=$data['scope']??'';
    if(!in_array($scope,['national','regional','island','municipal','company'],true))throw new DomainException('Ámbito no válido.');
    db()->beginTransaction();
    try{
        if(!query('SELECT id FROM workplaces WHERE company_id=? AND id=? FOR UPDATE',[$cid,$wid])->fetch())throw new DomainException('Centro no autorizado.');
        query('INSERT INTO workplace_holidays(company_id,workplace_id,holiday_date,name,scope) VALUES(?,?,?,?,?)',[$cid,$wid,$date,$name,$scope]);
        audit($cid,$actor,'holiday.created',['workplace'=>$wid,'date'=>$date]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
