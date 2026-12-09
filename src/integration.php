<?php
declare(strict_types=1);
function integration_issue(int $cid,int $actor,array $data):string {
    $m=current_membership($actor,$cid);if(!$m||$m['role']!=='company_admin')throw new DomainException('Sin permisos.');
    $name=checked_text($data['name']??'',100);
    $days=filter_var($data['days']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>90]]);
    if($days===false)throw new DomainException('Vigencia no válida.');
    $token='fp360_'.bin2hex(random_bytes(32));
    db()->beginTransaction();
    try{
        query('INSERT INTO integration_keys(company_id,name,token_hash,created_by,expires_at) VALUES(?,?,?,?,?)',[$cid,$name,hash('sha256',$token),$actor,gmdate('Y-m-d H:i:s',time()+$days*86400)]);
        audit($cid,$actor,'integration.issued',['id'=>(int)db()->lastInsertId()]);db()->commit();return $token;
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function integration_revoke(int $cid,int $actor,int $id):void {
    $m=current_membership($actor,$cid);if(!$m||$m['role']!=='company_admin')throw new DomainException('Sin permisos.');
    db()->beginTransaction();
    try{
        if(!query('UPDATE integration_keys SET revoked_at=UTC_TIMESTAMP() WHERE company_id=? AND id=? AND revoked_at IS NULL',[$cid,$id])->rowCount())throw new DomainException('Clave no disponible.');
        audit($cid,$actor,'integration.revoked',['id'=>$id]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function integration_token(string $header):?string {
    return preg_match('/^Bearer (fp360_[a-f0-9]{64})$/D',$header,$m)?$m[1]:null;
}
function integration_auth(string $header):?array {
    $token=integration_token($header);if(!$token)return null;
    $r=query('SELECT k.id,k.company_id,k.created_by FROM integration_keys k JOIN companies c ON c.id=k.company_id JOIN memberships m ON m.company_id=k.company_id AND m.user_id=k.created_by JOIN users u ON u.id=k.created_by WHERE k.token_hash=? AND k.revoked_at IS NULL AND k.expires_at>UTC_TIMESTAMP() AND c.active=1 AND m.active=1 AND m.role=\'company_admin\' AND u.active=1',[hash('sha256',$token)])->fetch()?:null;
    return $r&&current_membership((int)$r['created_by'],(int)$r['company_id'])?$r:null;
}
