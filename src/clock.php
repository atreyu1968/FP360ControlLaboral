<?php
declare(strict_types=1);
function clock_next(string $state,string $kind): string {
    return match ($state.':'.$kind) {
        'out:entry','paused:resume'=>'working',
        'working:pause'=>'paused',
        'working:exit','paused:exit'=>'out',
        default=>throw new DomainException('Movimiento incompatible con el estado actual.'),
    };
}
function clock_state(?string $last): string {
    return match($last) {'entry','resume'=>'working','pause'=>'paused',default=>'out'};
}
function clock_summary(array $events, int $now, int $from=0): array {
    $state='out'; $start=null; $work=0; $pause=0;
    foreach ($events as $e) {
        $at=(new DateTimeImmutable($e['recorded_at'],new DateTimeZone('UTC')))->getTimestamp();
        if ($at>$now) break;
        if ($start!==null) {
            $delta=max(0,$at-max($start,$from));
            if ($state==='working') $work+=$delta;
            if ($state==='paused') $pause+=$delta;
        }
        $state=clock_next($state,$e['kind']); $start=$at;
    }
    if ($start!==null) {
        $delta=max(0,$now-max($start,$from));
        if ($state==='working') $work+=$delta;
        if ($state==='paused') $pause+=$delta;
    }
    return ['state'=>$state,'work'=>$work,'pause'=>$pause];
}
function clock_duration(int $seconds): string {
    return sprintf('%02d:%02d',intdiv($seconds,3600),intdiv($seconds%3600,60));
}
function clock_record(int $company,int $uid,string $kind,string $request,string $terminalToken='',array $location=[],string $tabletToken=''): void {
    if (!preg_match('/^[a-f0-9]{32}$/D',$request)) throw new DomainException('Identificador no válido.');
    db()->beginTransaction();
    try {
        $person=query('SELECT e.user_id FROM employees e JOIN memberships m ON m.company_id=e.company_id AND m.user_id=e.user_id JOIN users u ON u.id=e.user_id JOIN companies c ON c.id=e.company_id WHERE e.company_id=? AND e.user_id=? AND m.active=1 AND m.role=\'employee\' AND u.active=1 AND c.active=1 AND (u.platform_admin=1 OR u.company_scope_id=e.company_id OR (u.company_scope_id IS NULL AND (SELECT COUNT(*) FROM memberships z WHERE z.user_id=u.id)=1)) FOR UPDATE',[$company,$uid])->fetch();
        if (!$person) throw new DomainException('Empleado no autorizado.');
        $old=query('SELECT kind FROM clock_events WHERE company_id=? AND user_id=? AND request_id=?',[$company,$uid,$request])->fetch();
        if ($old) {
            if ($old['kind']!==$kind) throw new DomainException('Solicitud ya utilizada.');
            db()->commit(); return;
        }
        $workplace=query('SELECT e.workplace_id,e.remote_allowed,w.qr_required,w.geo_enabled,w.geo_lat,w.geo_lon,w.geo_radius FROM employees e LEFT JOIN workplaces w ON w.company_id=e.company_id AND w.id=e.workplace_id WHERE e.company_id=? AND e.user_id=?',[$company,$uid])->fetch();
        $channel='web';$terminalWid=null;$deviceId=null;
        $remote=($location['remote']??'')==='1';
        if($remote&&$terminalToken!=='')throw new DomainException('Seleccione una modalidad de fichaje coherente.');
        if($remote&&empty($workplace['remote_allowed']))throw new DomainException('Teletrabajo no autorizado.');
        if($tabletToken!==''){
            if($remote||$terminalToken!=='')throw new DomainException('Modalidad incompatible.');
            if(!preg_match('/^[a-f0-9]{64}$/D',$tabletToken))throw new DomainException('Terminal no autorizado.');
            $d=query('SELECT id,company_id,workplace_id FROM tablet_devices WHERE device_hash=? AND revoked_at IS NULL FOR UPDATE',[hash('sha256',$tabletToken)])->fetch();
            if(!$d||(int)$d['company_id']!==$company||(int)$d['workplace_id']!==(int)$workplace['workplace_id'])throw new DomainException('Terminal no autorizado para este centro.');
            $channel='tablet';$terminalWid=(int)$d['workplace_id'];$deviceId=(int)$d['id'];
        }elseif($terminalToken!==''){
            $claims=terminal_verify($terminalToken,terminal_secret(),time());
            if($claims['company']!==$company || $claims['workplace']!==(int)$workplace['workplace_id'])throw new DomainException('El QR no corresponde a tu centro asignado.');
            $channel='qr';$terminalWid=$claims['workplace'];
        }elseif(!$remote&&!empty($workplace['qr_required']))throw new DomainException('Escanea el QR de tu centro antes de fichar.');
        $history=effective_history($company,$uid);
        $last=$history ? $history[count($history)-1] : null;
        clock_next(clock_state($last['kind']??null),$kind);
        query('INSERT INTO clock_events(company_id,user_id,kind,recorded_at,request_id,channel,terminal_workplace_id,tablet_device_id) VALUES(?,?,?,UTC_TIMESTAMP(6),?,?,?,?)',[$company,$uid,$kind,$request,$channel,$terminalWid,$deviceId]);
        $eventId=(int)db()->lastInsertId();
        if(!empty($workplace['geo_enabled'])&&!privacy_geo_ready($company))$workplace['geo_enabled']=0;
        [$geoStatus,$distance,$accuracy,$radius]=$deviceId!==null?['not_requested',null,null,null]:geo_evaluate($workplace,$location,$remote);
        query('INSERT INTO clock_location(event_id,status,distance_m,accuracy_m,radius_m) VALUES(?,?,?,?,?)',[$eventId,$geoStatus,$distance,$accuracy,$radius]);
        audit($company,$uid,'clock.'.$kind,['event_id'=>$eventId,'channel'=>$channel,'workplace'=>$terminalWid,'device'=>$deviceId,'location'=>$geoStatus]);
        db()->commit();
    } catch(Throwable $e) { if(db()->inTransaction()) db()->rollBack(); throw $e; }
}
function clock_today(int $company,int $uid,string $timezone): array {
    $tz=new DateTimeZone($timezone);
    $from=(new DateTimeImmutable('today',$tz))->setTimezone(new DateTimeZone('UTC'));
    $cut=$from->format('Y-m-d H:i:s');
    $previous=query('SELECT kind,recorded_at FROM clock_events WHERE company_id=? AND user_id=? AND recorded_at<? ORDER BY id DESC LIMIT 1',[$company,$uid,$cut])->fetch();
    $events=query('SELECT kind,recorded_at FROM clock_events WHERE company_id=? AND user_id=? AND recorded_at>=? ORDER BY id',[$company,$uid,$cut])->fetchAll();
    // A prior event establishes the state at midnight without replaying the complete history.
    $history=$events;
    if ($previous && clock_state($previous['kind'])!=='out') {
        $synthetic=['kind'=>'entry','recorded_at'=>$cut];
        $prefix=[$synthetic];
        if(clock_state($previous['kind'])==='paused') $prefix[]=['kind'=>'pause','recorded_at'=>$cut];
        $history=array_merge($prefix,$events);
    }
    return clock_summary($history,time(),$from->getTimestamp())+['events'=>$events];
}
