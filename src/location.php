<?php
declare(strict_types=1);
require_once __DIR__.'/privacy.php';
function geo_number(mixed $v,float $min,float $max):?float{
    if(!is_scalar($v)||!is_numeric($v))return null;
    $n=(float)$v;return is_finite($n)&&$n>=$min&&$n<=$max?$n:null;
}
function geo_distance(float $lat1,float $lon1,float $lat2,float $lon2):float{
    $a=sin(deg2rad($lat2-$lat1)/2)**2+cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin(deg2rad($lon2-$lon1)/2)**2;
    return 6371000*2*asin(sqrt(min(1,max(0,$a))));
}
function geo_evaluate(array $policy,array $input,bool $remote):array{
    if($remote)return ['remote',null,null,null];
    if(empty($policy['geo_enabled']))return ['not_requested',null,null,null];
    $radius=(int)$policy['geo_radius'];
    $lat=geo_number($input['latitude']??null,-90,90);$lon=geo_number($input['longitude']??null,-180,180);$acc=geo_number($input['accuracy']??null,0,100000);
    if($lat===null||$lon===null||$acc===null||$policy['geo_lat']===null||$policy['geo_lon']===null)return ['unavailable',null,null,$radius];
    $dist=geo_distance((float)$policy['geo_lat'],(float)$policy['geo_lon'],$lat,$lon);
    $status=$dist+$acc<=$radius?'inside':($dist-$acc>$radius?'outside':'uncertain');
    return [$status,(int)round($dist),(int)ceil($acc),$radius];
}
function geo_policy(int $cid,int $actor,array $data):void{
    staff_admin($cid,$actor);$wid=(int)($data['workplace']??0);$enabled=($data['enabled']??'')==='1';
    $lat=geo_number($data['lat']??null,-90,90);$lon=geo_number($data['lon']??null,-180,180);
    $radius=filter_var($data['radius']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>20,'max_range'=>5000]]);
    if($enabled&&!privacy_geo_ready($cid))throw new DomainException('Publica primero la información específica de geolocalización en Protección de datos.');
    if($enabled&&($lat===null||$lon===null||$radius===false))throw new DomainException('Revise las coordenadas y radio (20–5000 m).');
    db()->beginTransaction();
    try{
        if(!query('SELECT id FROM workplaces WHERE company_id=? AND id=? FOR UPDATE',[$cid,$wid])->fetch())throw new DomainException('Centro no autorizado.');
        query('UPDATE workplaces SET geo_enabled=?,geo_lat=?,geo_lon=?,geo_radius=? WHERE company_id=? AND id=?',[$enabled?1:0,$enabled?$lat:null,$enabled?$lon:null,$enabled?$radius:150,$cid,$wid]);
        audit($cid,$actor,'location.policy',['workplace'=>$wid,'enabled'=>$enabled]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function geo_remote_policy(int $cid,int $actor,int $target,bool $allowed):void{
    staff_admin($cid,$actor);
    db()->beginTransaction();
    try{
        if(!query('SELECT user_id FROM employees WHERE company_id=? AND user_id=? FOR UPDATE',[$cid,$target])->fetch())throw new DomainException('Empleado no autorizado.');
        query('UPDATE employees SET remote_allowed=? WHERE company_id=? AND user_id=?',[$allowed?1:0,$cid,$target]);
        audit($cid,$actor,'location.remote_policy',['employee'=>$target,'allowed'=>$allowed]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function geo_label(?string $status):string{
    return ['not_requested'=>'No solicitada','remote'=>'Teletrabajo declarado','inside'=>'Dentro del radio','outside'=>'Fuera del radio · revisar','uncertain'=>'Precisión insuficiente · revisar','unavailable'=>'Ubicación no disponible · revisar'][$status??'']??'Sin información';
}
