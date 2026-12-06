<?php
declare(strict_types=1);
function project_money(mixed $v):int {
    if(!is_string($v)||!preg_match('/^([0-9]{1,7})(?:[.,]([0-9]{1,2}))?$/D',$v,$m))throw new DomainException('Importe no válido.');
    return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
}
function project_cost(int $minutes,int $rate):int {
    return intdiv($minutes*$rate+30,60);
}
function project_create_client(int $cid,int $actor,array $data):void {
    shift_manager($cid,$actor);$name=checked_text($data['name']??'',150);
    db()->beginTransaction();
    try{query('INSERT INTO project_clients(company_id,name) VALUES(?,?)',[$cid,$name]);audit($cid,$actor,'project.client_created',['id'=>(int)db()->lastInsertId()]);db()->commit();}
    catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function project_create(int $cid,int $actor,array $data):void {
    shift_manager($cid,$actor);
    $name=checked_text($data['name']??'',150);$code=checked_text($data['code']??'',40);
    $budget=project_money($data['budget']??'0');$client=(int)($data['client']??0);
    db()->beginTransaction();
    try{
        if($client&&!query('SELECT id FROM project_clients WHERE company_id=? AND id=?',[$cid,$client])->fetch())throw new DomainException('Cliente no autorizado.');
        query('INSERT INTO work_projects(company_id,client_id,code,name,budget_cents) VALUES(?,?,?,?,?)',[$cid,$client?:null,$code,$name,$budget]);
        audit($cid,$actor,'project.created',['id'=>(int)db()->lastInsertId()]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function project_assign(int $cid,int $actor,array $data):void {
    shift_manager($cid,$actor);$uid=(int)($data['employee']??0);$pid=(int)($data['project']??0);$rate=project_money($data['rate']??'0');
    if($rate>1000000)throw new DomainException('Coste horario fuera de rango.');
    db()->beginTransaction();
    try{
        leave_lock_employee($cid,$uid);portal_employee($cid,$uid);
        if(!query('SELECT id FROM work_projects WHERE company_id=? AND id=? AND active=1',[$cid,$pid])->fetch())throw new DomainException('Proyecto no autorizado.');
        query('INSERT INTO project_members(company_id,project_id,user_id,rate_cents) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE rate_cents=VALUES(rate_cents)',[$cid,$pid,$uid,$rate]);
        audit($cid,$actor,'project.assigned',['project'=>$pid,'employee'=>$uid,'rate_cents'=>$rate]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function project_work_limit(int $cid,int $uid,string $date,string $zone):int{
    [$a,$b]=bank_day_bounds($date,$zone);
    if(time()<$b)throw new DomainException('Impute horas de días cerrados.');
    if(query("SELECT id FROM clock_corrections WHERE company_id=? AND user_id=? AND status='pending' LIMIT 1",[$cid,$uid])->fetch())throw new DomainException('Resuelva primero las rectificaciones pendientes.');
    $history=effective_history($cid,$uid);
    if(clock_summary($history,$b)['state']!=='out')throw new DomainException('Jornada abierta al cierre civil: requiere revisión.');
    return intdiv(clock_summary($history,$b,$a)['work'],60);
}
function project_validate_allocation(int $limit,int $already,int $minutes):void {
    if($minutes<1||$minutes>1440||$already+$minutes>$limit)throw new DomainException('La imputación supera los minutos efectivos registrados.');
}
function project_submit(int $cid,int $uid,string $zone,array $data):void {
    portal_employee($cid,$uid);$pid=(int)($data['project']??0);
    $date=shift_date((string)($data['date']??''))->format('Y-m-d');
    $minutes=filter_var($data['minutes']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1440]]);
    if($minutes===false)throw new DomainException('Duración no válida.');
    $note=checked_text($data['note']??'',500);
    db()->beginTransaction();
    try{
        leave_lock_employee($cid,$uid);
        $p=query('SELECT m.rate_cents FROM project_members m JOIN work_projects p ON p.company_id=m.company_id AND p.id=m.project_id WHERE m.company_id=? AND m.user_id=? AND m.project_id=? AND p.active=1',[$cid,$uid,$pid])->fetch();
        if(!$p)throw new DomainException('Proyecto no asignado.');
        $used=(int)query("SELECT COALESCE(SUM(minutes),0) AS n FROM project_time WHERE company_id=? AND user_id=? AND work_date=? AND status IN ('pending','approved')",[$cid,$uid,$date])->fetch()['n'];
        project_validate_allocation(project_work_limit($cid,$uid,$date,$zone),$used,$minutes);
        query('INSERT INTO project_time(company_id,project_id,user_id,work_date,minutes,rate_cents,note) VALUES(?,?,?,?,?,?,?)',[$cid,$pid,$uid,$date,$minutes,$p['rate_cents'],$note]);
        audit($cid,$uid,'project.time_submitted',['id'=>(int)db()->lastInsertId()]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function project_decide(int $cid,int $actor,string $zone,int $id,string $decision,string $note):void {
    shift_manager($cid,$actor);if(!in_array($decision,['approved','rejected'],true))throw new DomainException('Decisión no válida.');
    $note=checked_text($note,500);
    db()->beginTransaction();
    try{
        $r=query('SELECT user_id FROM project_time WHERE company_id=? AND id=?',[$cid,$id])->fetch();if(!$r)throw new DomainException('Imputación no encontrada.');
        $uid=(int)$r['user_id'];if($uid===$actor)throw new DomainException('No puede autorizar su propia imputación.');
        leave_lock_employee($cid,$uid);
        $r=query('SELECT * FROM project_time WHERE company_id=? AND id=? FOR UPDATE',[$cid,$id])->fetch();
        if($r['status']!=='pending')throw new DomainException('Imputación ya resuelta.');
        if($decision==='approved'){
            $used=(int)query("SELECT COALESCE(SUM(minutes),0) AS n FROM project_time WHERE company_id=? AND user_id=? AND work_date=? AND status='approved'",[$cid,$uid,$r['work_date']])->fetch()['n'];
            project_validate_allocation(project_work_limit($cid,$uid,$r['work_date'],$zone),$used,(int)$r['minutes']);
        }
        query('UPDATE project_time SET status=?,decided_by=?,decided_at=UTC_TIMESTAMP(6),decision_note=? WHERE company_id=? AND id=?',[$decision,$actor,$note,$cid,$id]);
        audit($cid,$actor,'project.time_'.$decision,['id'=>$id]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function project_summary(int $cid):array {
    return query("SELECT p.id,p.code,p.name,p.budget_cents,c.name AS client,COALESCE(SUM(CASE WHEN t.status='approved' THEN t.minutes ELSE 0 END),0) AS approved_minutes,COALESCE(SUM(CASE WHEN t.status='approved' THEN FLOOR((CAST(t.minutes AS SIGNED)*t.rate_cents+30)/60) ELSE 0 END),0) AS cost_cents FROM work_projects p LEFT JOIN project_clients c ON c.company_id=p.company_id AND c.id=p.client_id LEFT JOIN project_time t ON t.company_id=p.company_id AND t.project_id=p.id WHERE p.company_id=? GROUP BY p.id,p.code,p.name,p.budget_cents,c.name ORDER BY p.name",[$cid])->fetchAll();
}
