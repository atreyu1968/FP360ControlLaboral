<?php
declare(strict_types=1);
function privacy_latest(int $cid):?array {
    return query('SELECT * FROM privacy_notices WHERE company_id=? ORDER BY version DESC LIMIT 1',[$cid])->fetch()?:null;
}
function privacy_geo_ready(int $cid):bool {
    $p=privacy_latest($cid);return $p!==null&&trim((string)$p['location_info'])!=='';
}
function privacy_publish(int $cid,int $actor,array $data):int {
    staff_admin($cid,$actor);
    $fields=[];
    foreach(['controller'=>180,'contact'=>254,'purposes'=>8000,'recipients'=>8000,'retention'=>8000,'rights'=>8000] as $field=>$limit)$fields[$field]=checked_text($data[$field]??'',$limit);
    $geo=trim((string)($data['location_info']??''));
    if(mb_strlen($geo)>8000)throw new DomainException('Información de ubicación demasiado extensa.');
    if(($data['confirm']??'')!=='1')throw new DomainException('Confirma que la información es correcta y se ha revisado para tu empresa.');
    db()->beginTransaction();
    try{
        if(!query('SELECT id FROM companies WHERE id=? AND active=1 FOR UPDATE',[$cid])->fetch())throw new DomainException('Empresa no disponible.');
        $version=(int)(privacy_latest($cid)['version']??0)+1;
        query('INSERT INTO privacy_notices(company_id,version,controller,contact,purposes,recipients,retention,rights,location_info,published_by) VALUES(?,?,?,?,?,?,?,?,?,?)',[$cid,$version,...array_values($fields),$geo!==''?$geo:null,$actor]);
        audit($cid,$actor,'privacy.published',['version'=>$version]);db()->commit();return $version;
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function privacy_read(int $cid,int $uid):?array{
    $m=current_membership($uid,$cid);
    if(!$m||!in_array($m['role'],['employee','company_admin'],true))throw new DomainException('Acceso no autorizado.');
    return privacy_latest($cid);
}
function privacy_ack(int $cid,int $uid,int $version):void {
    $m=current_membership($uid,$cid);if(!$m||$m['role']!=='employee')throw new DomainException('Acceso no autorizado.');
    db()->beginTransaction();
    try{
        if(!query('SELECT id FROM companies WHERE id=? FOR UPDATE',[$cid])->fetch())throw new DomainException('Empresa no disponible.');
        $p=privacy_latest($cid);
        if(!$p||(int)$p['version']!==$version)throw new DomainException('Hay una nueva versión de la información. Consulta el aviso actualizado.');
        $n=query('INSERT IGNORE INTO privacy_receipts(company_id,version,user_id) VALUES(?,?,?)',[$cid,$version,$uid])->rowCount();
        if($n)audit($cid,$uid,'privacy.informed',['version'=>$version]);
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function privacy_fields():array{
    return ['controller'=>'Responsable del tratamiento (identidad y domicilio)','contact'=>'Contacto de privacidad / DPD si procede','purposes'=>'Finalidades, bases jurídicas y obligatoriedad','recipients'=>'Destinatarios, encargados y transferencias internacionales','retention'=>'Plazos de conservación por categoría','rights'=>'Derechos, procedimiento y reclamación ante la AEPD','location_info'=>'Geolocalización: finalidad, base, alcance, necesidad y derechos'];
}
