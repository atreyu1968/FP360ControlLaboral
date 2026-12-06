<?php
declare(strict_types=1);
function analytics_staff(int $cid,int $wid,string $department):array {
    $sql="SELECT e.user_id,u.name,e.department,e.workplace_id FROM employees e JOIN users u ON u.id=e.user_id JOIN memberships m ON m.company_id=e.company_id AND m.user_id=e.user_id WHERE e.company_id=? AND m.active=1 AND u.active=1 AND m.role='employee'";
    $params=[$cid];
    if($wid>0){$sql.=' AND e.workplace_id=?';$params[]=$wid;}
    if($department!==''){$sql.=' AND e.department=?';$params[]=$department;}
    return query($sql.' ORDER BY u.name LIMIT 201',$params)->fetchAll();
}
function analytics_day(array $daily,?array $shift,?array $previous,bool $excused,bool $pending,string $zone,int $now):array {
    [$a,$b]=bank_day_bounds($daily['date'],$zone);
    $planned=bank_nominal($shift,$previous);
    // Compare closed days only, and conservatively exclude overnight, open, DST and exceptional days.
    $comparable=$b<=$now&&$b-$a===86400&&!$excused&&!$pending&&$planned!==null&&$previous!==null
        &&$daily['status']!=='Jornada abierta al cierre civil'
        &&!($shift&&$shift['mode']==='fixed'&&(int)$shift['end_min']>1440)
        &&!($previous&&$previous['mode']==='fixed'&&(int)$previous['end_min']>1440);
    $arrival=null;
    if($comparable&&$shift['mode']==='fixed'){
        foreach($daily['events'] as $e)if($e['kind']==='entry'){
            $ts=(new DateTimeImmutable($e['recorded_at'],new DateTimeZone('UTC')))->getTimestamp();
            $arrival=$ts-($a+(int)$shift['start_min']*60);break;
        }
    }
    return ['recorded'=>$daily['work'],'comparable'=>$comparable,'planned'=>$comparable?$planned*60:0,'worked'=>$comparable?$daily['work']:0,'no_record'=>$comparable&&$planned>0&&$daily['work']===0&&count($daily['events'])===0,'arrival'=>$arrival];
}
function analytics_build(int $cid,int $actor,string $month,int $wid=0,string $department=''):array {
    $m=current_membership($actor,$cid);
    if(!$m||!can_manage_people($m['role']))throw new DomainException('Sin permisos de estadísticas.');
    $zone=$m['timezone'];$tz=new DateTimeZone($zone);$now=time();
    $today=(new DateTimeImmutable('today',$tz))->format('Y-m-d');
    if(!preg_match('/^[0-9]{4}-[0-9]{2}$/D',$month))throw new DomainException('Mes no válido.');
    $first=shift_date($month.'-01');$from=$first->format('Y-m-d');$to=min($first->modify('last day of this month')->format('Y-m-d'),$today);
    if($to<$from)throw new DomainException('El mes aún no ha comenzado.');
    $staff=analytics_staff($cid,$wid,$department);if(count($staff)>200)throw new DomainException('Seleccione un centro o departamento con un máximo de 200 empleados.');
    $prev=$first->modify('-1 day')->format('Y-m-d');$schedule=shift_range($cid,$prev,$to);
    $holidayRows=query('SELECT workplace_id,holiday_date FROM workplace_holidays WHERE company_id=? AND holiday_date BETWEEN ? AND ?',[$cid,$prev,$to])->fetchAll();
    $holidays=[];foreach($holidayRows as $r)$holidays[$r['workplace_id']][$r['holiday_date']]=true;
    $leaves=query("SELECT user_id,start_date,end_date FROM leave_requests WHERE company_id=? AND status='approved' AND start_date<=? AND end_date>=?",[$cid,$to,$prev])->fetchAll();
    $byLeave=[];foreach($leaves as $r)$byLeave[$r['user_id']][]=$r;
    $pendingRows=query("SELECT DISTINCT user_id FROM clock_corrections WHERE company_id=? AND status='pending'",[$cid])->fetchAll(PDO::FETCH_COLUMN);
    $pending=array_fill_keys($pendingRows,true);
    $series=[];for($d=$first;$d->format('Y-m-d')<=$to;$d=$d->modify('+1 day'))$series[$d->format('Y-m-d')]=['recorded'=>0,'planned'=>0,'worked'=>0];
    $presence=['working'=>0,'paused'=>0,'out'=>0];$comparable=0;$review=0;$noRecord=0;$approvedAbsence=0;$onTime=0;$late=0;$recorded=0;$planned=0;$worked=0;
    foreach($staff as $p){
        $uid=(int)$p['user_id'];$history=effective_history($cid,$uid);$last=$history?end($history):null;$presence[clock_state($last['kind']??null)]++;
        foreach(report_daily($history,$from,$to,$zone,$now) as $day){
            $date=$day['date'];$previous=shift_date($date)->modify('-1 day')->format('Y-m-d');
            $absence=false;foreach($byLeave[$uid]??[] as $l)if($l['start_date']<=$date&&$l['end_date']>=$date){$absence=true;break;}
            if($absence)$approvedAbsence++;
            $excused=$absence||isset($holidays[$p['workplace_id']??0][$date]);
            $r=analytics_day($day,$schedule[$uid][$date]??null,$schedule[$uid][$previous]??null,$excused,isset($pending[$uid]),$zone,$now);
            foreach(['recorded','planned','worked'] as $k)$series[$date][$k]+=$r[$k];
            $recorded+=$r['recorded'];$planned+=$r['planned'];$worked+=$r['worked'];
            if($r['comparable']){$comparable++;if($r['no_record'])$noRecord++;if($r['arrival']!==null){if($r['arrival']<=0)$onTime++;else $late++;}}
            elseif($date<$today)$review++;
        }
    }
    return compact('series','presence','comparable','review','noRecord','approvedAbsence','onTime','late','recorded','planned','worked')+['staff'=>count($staff),'from'=>$from,'to'=>$to,'zone'=>$zone];
}
