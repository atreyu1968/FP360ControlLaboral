<?php
declare(strict_types=1);
function bank_signed(int $minutes):string {
    return ($minutes<0?'−':($minutes>0?'+':'' )).clock_duration(abs($minutes)*60);
}
function bank_day_bounds(string $date,string $zone):array {
    shift_date($date);$a=new DateTimeImmutable($date.' 00:00:00',new DateTimeZone($zone));
    return [$a->getTimestamp(),$a->modify('+1 day')->getTimestamp()];
}
function bank_nominal(?array $today,?array $previous):?int {
    $carry=$previous && $previous['mode']==='fixed'?max(0,(int)$previous['end_min']-1440):0;
    if(!$today)return null;
    if($today['mode']==='fixed'){
        $start=(int)$today['start_min'];
        if($carry>$start)return null;
        return $carry+min(1440,(int)$today['end_min'])-$start+
            ($today['second_start_min']===null?0:(int)$today['second_end_min']-(int)$today['second_start_min']);
    }
    if($today['mode']==='flexible' && $carry>0)return null;
    return $carry+(int)$today['target_min'];
}
function bank_day(array $history,string $date,string $zone,?array $today,?array $prev,bool $excused,int $now,bool $pending=false):array{
    [$a,$b]=bank_day_bounds($date,$zone);
    $worked=(int)floor(clock_summary($history,min($now,$b),$a)['work']/60);
    $planned=bank_nominal($today,$prev);
    $flag='';
    if($now<$b)$flag='Día sin cerrar';
    elseif($pending)$flag='Rectificación pendiente';
    elseif($excused)$flag='Ausencia o festivo: revisar';
    elseif($b-$a!==86400)$flag='Cambio horario: revisar';
    elseif($planned===null)$flag='Sin planificación completa o solapamiento';
    elseif(!$prev)$flag='Falta planificación del día anterior';
    elseif(clock_summary($history,$b,0)['state']!=='out'){
        // A legitimate overnight shift remains open at midnight; defer authorisation
        // until its final exit has actually been recorded.
        $closed=false;
        foreach($history as $e){
            $at=(new DateTimeImmutable($e['recorded_at'],new DateTimeZone('UTC')))->getTimestamp();
            if($at>=$b && $at<=$now && $e['kind']==='exit'){$closed=true;break;}
        }
        if(!$closed)$flag='Jornada abierta: revisar';
    }
    return ['date'=>$date,'worked'=>$worked,'planned'=>$planned,'delta'=>$flag===''?$worked-$planned:null,'flag'=>$flag];
}
function bank_report(int $cid,int $uid,string $from,string $to,string $zone):array{
    [$a,$b]=leave_dates($from,$to);
    if($a->diff($b)->days>31)throw new DomainException('Seleccione un intervalo de hasta 32 días.');
    $before=$a->modify('-1 day')->format('Y-m-d');
    $schedule=shift_range($cid,$before,$to,$uid)[$uid]??[];
    $history=effective_history($cid,$uid);
    $leave=query("SELECT start_date,end_date FROM leave_requests WHERE company_id=? AND user_id=? AND status='approved' AND start_date<=? AND end_date>=?",[$cid,$uid,$to,$before])->fetchAll();
    $holidays=query('SELECT h.holiday_date FROM workplace_holidays h JOIN employees e ON e.company_id=h.company_id AND e.workplace_id=h.workplace_id WHERE e.company_id=? AND e.user_id=? AND h.holiday_date BETWEEN ? AND ?',[$cid,$uid,$before,$to])->fetchAll(PDO::FETCH_COLUMN);
    $pending=(bool)query("SELECT id FROM clock_corrections WHERE company_id=? AND user_id=? AND status='pending' LIMIT 1",[$cid,$uid])->fetch();
    $out=[];
    for($d=$a;$d<=$b;$d=$d->modify('+1 day')){
        $date=$d->format('Y-m-d');$prev=$d->modify('-1 day')->format('Y-m-d');
        $carry=isset($schedule[$prev]) && $schedule[$prev]['mode']==='fixed' && (int)$schedule[$prev]['end_min']>1440;
        $excused=in_array($date,$holidays,true)||($carry&&in_array($prev,$holidays,true));
        foreach($leave as $r)if(($r['start_date']<=$date&&$r['end_date']>=$date)||($carry&&$r['start_date']<=$prev&&$r['end_date']>=$prev))$excused=true;
        $out[]=bank_day($history,$date,$zone,$schedule[$date]??null,$schedule[$prev]??null,$excused,time(),$pending);
    }
    return $out;
}
function bank_effect(array $entry):int{
    return match($entry['kind']){'credit'=>(int)$entry['minutes'],'compensation'=>-(int)$entry['minutes'],'paid'=>0,'reversal'=>(int)$entry['effect'],default=>throw new DomainException('Movimiento desconocido.')};
}
function bank_rows(int $cid,int $uid):array{
    return query("SELECT b.*, CASE WHEN b.kind='reversal' THEN CASE s.kind WHEN 'credit' THEN -CAST(s.minutes AS SIGNED) WHEN 'compensation' THEN CAST(s.minutes AS SIGNED) ELSE 0 END ELSE 0 END AS effect FROM time_bank_entries b LEFT JOIN time_bank_entries s ON s.id=b.source_id AND s.company_id=b.company_id AND s.user_id=b.user_id WHERE b.company_id=? AND b.user_id=? ORDER BY b.id",[$cid,$uid])->fetchAll();
}
function bank_totals(array $rows):array{
    $balance=0;$allocated=[];$reversed=[];
    foreach($rows as $r)if($r['kind']==='reversal')$reversed[(int)$r['source_id']]=true;
    foreach($rows as $r){
        $balance+=bank_effect($r);
        if(in_array($r['kind'],['credit','paid'],true)&&!isset($reversed[(int)$r['id']]))$allocated[$r['work_date']]=($allocated[$r['work_date']]??0)+(int)$r['minutes'];
    }
    return ['balance'=>$balance,'allocated'=>$allocated];
}
function bank_add(int $cid,int $actor,string $zone,array $data):void{
    shift_manager($cid,$actor);$uid=(int)($data['employee']??0);
    if($uid===$actor)throw new DomainException('No puede autorizar su propia bolsa.');
    $kind=$data['kind']??'';if(!in_array($kind,['credit','paid','compensation','reversal'],true))throw new DomainException('Operación no válida.');
    $reason=checked_text($data['reason']??'',500);
    $date=shift_date((string)($data['date']??''))->format('Y-m-d');
    if($date>(new DateTimeImmutable('today',new DateTimeZone($zone)))->format('Y-m-d'))throw new DomainException('Fecha futura no válida.');
    $minutes=filter_var($data['minutes']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1440]]);
    $source=null;$snapshot=[];
    db()->beginTransaction();
    try{
        leave_lock_employee($cid,$uid);$rows=bank_rows($cid,$uid);$totals=bank_totals($rows);
        if($kind==='reversal'){
            $source=(int)($data['source']??0);$old=null;
            foreach($rows as $r){if((int)$r['id']===$source)$old=$r;if($r['kind']==='reversal'&&(int)$r['source_id']===$source)throw new DomainException('Movimiento ya anulado.');}
            if(!$old||$old['kind']==='reversal')throw new DomainException('Movimiento no válido.');
            if($old['kind']==='credit'&&$totals['balance']<(int)$old['minutes'])throw new DomainException('Saldo insuficiente para anular ese abono.');
            $minutes=(int)$old['minutes'];$snapshot=['reversed_kind'=>$old['kind'],'original_date'=>$old['work_date']];
        }else{
            if($minutes===false)throw new DomainException('Minutos no válidos.');
            if($kind==='compensation'){
                if($minutes>$totals['balance'])throw new DomainException('Saldo insuficiente.');
                $snapshot=['balance_before'=>$totals['balance']];
            }else{
                $day=bank_report($cid,$uid,$date,$date,$zone)[0];
                $available=max(0,($day['delta']??0)-($totals['allocated'][$date]??0));
                if($day['delta']===null||$minutes>$available)throw new DomainException('Desviación no disponible o insuficiente para autorizar.');
                $snapshot=$day+['available_before'=>$available];
            }
        }
        query('INSERT INTO time_bank_entries(company_id,user_id,work_date,kind,minutes,source_id,decision_snapshot,reason,actor_id) VALUES(?,?,?,?,?,?,?,?,?)',[$cid,$uid,$date,$kind,$minutes,$source,json_encode($snapshot,JSON_THROW_ON_ERROR),$reason,$actor]);
        audit($cid,$actor,'bank.'.$kind,['id'=>(int)db()->lastInsertId()]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
