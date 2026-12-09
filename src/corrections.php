<?php
declare(strict_types=1);
function correction_timestamp(string $local,string $zone): string {
    $dt=DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i',$local,new DateTimeZone($zone));
    if(!$dt || $dt->format('Y-m-d\\TH:i')!==$local) throw new DomainException('Fecha u hora local no válida.');
    // Refuse ambiguous repeated wall-clock times; require a later workflow with explicit UTC offset.
    $wall=$dt->getTimestamp()+$dt->getOffset();
    $tz=new DateTimeZone($zone);
    $trans=$tz->getTransitions($dt->getTimestamp()-86400,$dt->getTimestamp()+86400);
    if(is_array($trans)) for($i=1;$i<count($trans);$i++){
        $a=$trans[$i-1]['offset'];$b=$trans[$i]['offset'];$t=$trans[$i]['ts'];
        if($b<$a && $wall >= $t+$b && $wall < $t+$a) throw new DomainException('Hora ambigua por cambio horario. Consulte con RRHH.');
    }
    if($dt->getTimestamp()>time()) throw new DomainException('No se permiten fichajes futuros.');
    return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
}
function correction_apply(array $original,array $approved): array {
    $events=[];foreach($original as $e){$e['source']='original';$events[(string)$e['id']]=$e;}
    foreach($approved as $c){
        $op=$c['operation'];$target=(string)$c['target_id'];
        if($op!=='insert'){
            if(!isset($events[$target])) throw new DomainException('El fichaje original ya ha sido rectificado.');
            unset($events[$target]);
        }
        if($op!=='remove') $events['c'.$c['id']]=['id'=>'c'.$c['id'],'kind'=>$c['proposed_kind'],'recorded_at'=>$c['proposed_at'],'source'=>'correction'];
    }
    $events=array_values($events);
    usort($events,fn($a,$b)=>strcmp($a['recorded_at'],$b['recorded_at'])?:strcmp((string)$a['id'],(string)$b['id']));
    $state='out';$last=null;
    foreach($events as $e){
        if($last!==null && $last===$e['recorded_at']) throw new DomainException('Dos movimientos tienen la misma marca temporal.');
        $state=clock_next($state,$e['kind']);$last=$e['recorded_at'];
    }
    return $events;
}
function correction_history(int $cid,int $uid): array {
    $original=query('SELECT ce.id,ce.kind,ce.recorded_at,ce.channel,ce.terminal_workplace_id,ce.tablet_device_id,cl.status AS location_status,cl.distance_m,cl.accuracy_m FROM clock_events ce LEFT JOIN clock_location cl ON cl.event_id=ce.id WHERE ce.company_id=? AND ce.user_id=? ORDER BY ce.id',[$cid,$uid])->fetchAll();
    $approved=query("SELECT * FROM clock_corrections WHERE company_id=? AND user_id=? AND status='approved' ORDER BY decided_at,id",[$cid,$uid])->fetchAll();
    return [$original,$approved];
}
function correction_request(int $cid,int $uid,string $zone,array $data): void {
    $op=$data['operation']??'';
    if(!in_array($op,['insert','replace','remove'],true)) throw new DomainException('Tipo de solicitud no válido.');
    $reason=checked_text($data['reason']??'',1000);
    $target=$op==='insert'?null:(int)($data['target_id']??0);
    $kind=$op==='remove'?null:($data['kind']??'');
    if($kind!==null && !in_array($kind,['entry','pause','resume','exit'],true)) throw new DomainException('Movimiento no válido.');
    $at=$op==='remove'?null:correction_timestamp((string)($data['local_at']??''),$zone);
    db()->beginTransaction();
    try{
        if(!query("SELECT e.user_id FROM employees e JOIN memberships m ON m.company_id=e.company_id AND m.user_id=e.user_id WHERE e.company_id=? AND e.user_id=? AND m.active=1 AND m.role='employee' FOR UPDATE",[$cid,$uid])->fetch()) throw new DomainException('Empleado no autorizado.');
        if($target!==null && !query('SELECT id FROM clock_events WHERE id=? AND company_id=? AND user_id=?',[$target,$cid,$uid])->fetch()) throw new DomainException('Fichaje no autorizado.');
        query('INSERT INTO clock_corrections(company_id,user_id,operation,target_id,proposed_kind,proposed_at,reason) VALUES(?,?,?,?,?,?,?)',[$cid,$uid,$op,$target,$kind,$at,$reason]);
        audit($cid,$uid,'correction.requested',['id'=>(int)db()->lastInsertId()]);
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function correction_decide(int $cid,int $actor,int $id,string $decision,string $reason): void {
    if(!in_array($decision,['approved','rejected'],true))throw new DomainException('Resolución no válida.');
    $reason=checked_text($reason,1000);
    $m=current_membership($actor,$cid);
    if(!$m || !can_manage_people($m['role']))throw new DomainException('Sin permisos de resolución.');
    $c=query('SELECT user_id FROM clock_corrections WHERE company_id=? AND id=?',[$cid,$id])->fetch();
    if(!$c || (int)$c['user_id']===$actor)throw new DomainException('Solicitud no autorizada.');
    $uid=(int)$c['user_id'];
    db()->beginTransaction();
    try{
        if(!query('SELECT user_id FROM employees WHERE company_id=? AND user_id=? FOR UPDATE',[$cid,$uid])->fetch())throw new DomainException('Empleado no encontrado.');
        $c=query('SELECT * FROM clock_corrections WHERE company_id=? AND id=? FOR UPDATE',[$cid,$id])->fetch();
        if(!$c||(int)$c['user_id']!==$uid)throw new DomainException('Solicitud no autorizada.');
        if($c['status']!=='pending')throw new DomainException('La solicitud ya fue resuelta.');
        if($decision==='approved'){
            [$original,$approved]=correction_history($cid,$uid);
            correction_apply($original,array_merge($approved,[$c]));
        }
        query('UPDATE clock_corrections SET status=?,decided_by=?,decided_at=UTC_TIMESTAMP(6),decision_reason=? WHERE company_id=? AND id=?',[$decision,$actor,$reason,$cid,$id]);
        audit($cid,$actor,'correction.'.$decision,['id'=>$id]);
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function effective_history(int $cid,int $uid): array {
    [$original,$approved]=correction_history($cid,$uid);
    return correction_apply($original,$approved);
}
function effective_today(int $cid,int $uid,string $zone): array {
    $from=(new DateTimeImmutable('today',new DateTimeZone($zone)))->getTimestamp();
    $history=effective_history($cid,$uid);
    $events=array_values(array_filter($history,fn($e)=>(new DateTimeImmutable($e['recorded_at'],new DateTimeZone('UTC')))->getTimestamp()>=$from));
    return clock_summary($history,time(),$from)+['events'=>$events];
}
