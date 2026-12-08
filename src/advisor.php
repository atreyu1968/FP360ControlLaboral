<?php
declare(strict_types=1);
// A delegated advisory account only receives read-only attendance reports.
function advisor_grant(int $cid,int $actor,array $data):void{
    staff_admin($cid,$actor);$email=checked_email($data['email']??'');
    $mode=$data['mode']??'';
    if(!in_array($mode,['new','existing'],true))throw new DomainException('Seleccione el tipo de cuenta.');
    db()->beginTransaction();
    try{
        $u=query('SELECT id,active,platform_admin FROM users WHERE email=? FOR UPDATE',[$email])->fetch();
        if($mode==='new'){
            if($u)throw new DomainException('No se pudo crear esta cuenta. Si ya existe, utilice la delegación a cuenta existente.');
            $name=checked_text($data['name']??'',180);$password=checked_password($data['password']??'');
            query('INSERT INTO users(email,name,password_hash,company_scope_id) VALUES(?,?,?,?)',[$email,$name,hash_password($password),$cid]);
            $uid=(int)db()->lastInsertId();
        }else{
            if(!$u||!$u['active']||$u['platform_admin'])throw new DomainException('No se puede delegar a esta cuenta.');
            $uid=(int)$u['id'];
        }
        if(query('SELECT company_id FROM memberships WHERE user_id=? AND company_id<>? LIMIT 1',[$uid,$cid])->fetch())throw new DomainException('No se puede utilizar esta cuenta. Solicite una cuenta exclusiva de la empresa.');
        if($uid===$actor)throw new DomainException('No puede delegarse a sí mismo.');
        $m=query('SELECT role,active FROM memberships WHERE company_id=? AND user_id=? FOR UPDATE',[$cid,$uid])->fetch();
        if($m&&$m['role']!=='advisor')throw new DomainException('Ya existe una afiliación de otro tipo. No se modificará.');
        if($m)query("UPDATE memberships SET active=1 WHERE company_id=? AND user_id=? AND role='advisor'",[$cid,$uid]);
        else query("INSERT INTO memberships(company_id,user_id,role) VALUES(?,?,'advisor')",[$cid,$uid]);
        audit($cid,$actor,'advisor.granted',['user'=>$uid]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function advisor_revoke(int $cid,int $actor,int $target):void{
    staff_admin($cid,$actor);db()->beginTransaction();
    try{
        if(!query("UPDATE memberships SET active=0 WHERE company_id=? AND user_id=? AND role='advisor' AND active=1",[$cid,$target])->rowCount())throw new DomainException('Delegación no disponible.');
        audit($cid,$actor,'advisor.revoked',['user'=>$target]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
