<?php
declare(strict_types=1);
function platform_guard(int $actor):void{
    if(!query('SELECT id FROM users WHERE id=? AND active=1 AND platform_admin=1',[$actor])->fetch())throw new DomainException('Operación exclusiva del superadministrador.');
}
function platform_companies(int $actor):array{
    platform_guard($actor);
    return query("SELECT c.id,c.name,c.timezone,c.active,(SELECT COUNT(*) FROM memberships m JOIN users u ON u.id=m.user_id WHERE m.company_id=c.id AND m.role='company_admin' AND m.active=1 AND u.active=1 AND u.platform_admin=0 AND (u.company_scope_id=c.id OR (u.company_scope_id IS NULL AND (SELECT COUNT(*) FROM memberships z WHERE z.user_id=u.id)=1))) AS administrators FROM companies c ORDER BY c.name,c.id")->fetchAll();
}
function platform_new_admin(int $cid,array $data):int{
    $name=checked_text($data['admin_name']??'',180);$email=checked_email($data['admin_email']??'');$password=checked_password($data['admin_password']??'');
    query('INSERT INTO users(email,name,password_hash,company_scope_id) VALUES(?,?,?,?)',[$email,$name,hash_password($password),$cid]);$uid=(int)db()->lastInsertId();
    query("INSERT INTO memberships(company_id,user_id,role) VALUES(?,?,'company_admin')",[$cid,$uid]);return $uid;
}
function platform_create_company(int $actor,array $data):int{
    platform_guard($actor);$name=checked_text($data['name']??'',180);$tz=checked_text($data['timezone']??'',64);
    if(!in_array($tz,DateTimeZone::listIdentifiers(),true))throw new DomainException('Zona horaria no válida.');
    db()->beginTransaction();try{
        query('INSERT INTO companies(name,timezone) VALUES(?,?)',[$name,$tz]);$cid=(int)db()->lastInsertId();
        $uid=platform_new_admin($cid,$data);audit($cid,$actor,'company.created',['administrator'=>$uid]);db()->commit();return $cid;
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function platform_add_admin(int $actor,int $cid,array $data):void{
    platform_guard($actor);db()->beginTransaction();try{
        if(!query('SELECT id FROM companies WHERE id=? AND active=1 FOR UPDATE',[$cid])->fetch())throw new DomainException('Empresa no disponible.');
        $uid=platform_new_admin($cid,$data);audit($cid,$actor,'company.admin_created',['administrator'=>$uid]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function platform_enter_company(int $actor,int $cid):array{
    platform_guard($actor);db()->beginTransaction();try{
        if(!query('SELECT id FROM companies WHERE id=? AND active=1 FOR UPDATE',[$cid])->fetch())throw new DomainException('Empresa no disponible.');
        $m=query('SELECT role,active FROM memberships WHERE company_id=? AND user_id=? FOR UPDATE',[$cid,$actor])->fetch();
        if(!$m)query("INSERT INTO memberships(company_id,user_id,role) VALUES(?,?,'company_admin')",[$cid,$actor]);
        elseif($m['role']!=='company_admin'||!$m['active'])throw new DomainException('La afiliación existente no autoriza esta gestión. Revísela antes de acceder.');
        audit($cid,$actor,'platform.company_entered',[]);db()->commit();
        return current_membership($actor,$cid)??throw new DomainException('Empresa no disponible.');
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function platform_scope_conflicts(int $actor):array{
    platform_guard($actor);
    return query("SELECT u.id,u.name,u.email,c.id AS company_id,c.name AS company_name,m.role,(m.active AND c.active) AS active FROM users u JOIN memberships m ON m.user_id=u.id JOIN companies c ON c.id=m.company_id WHERE u.platform_admin=0 AND u.company_scope_id IS NULL AND (SELECT COUNT(*) FROM memberships z WHERE z.user_id=u.id)>1 ORDER BY u.id,c.name")->fetchAll();
}
function platform_resolve_scope(int $actor,int $uid,int $cid):void{
    platform_guard($actor);db()->beginTransaction();try{
        $u=query('SELECT platform_admin,company_scope_id FROM users WHERE id=? FOR UPDATE',[$uid])->fetch();
        if(!$u||$u['platform_admin']||$u['company_scope_id']!==null)throw new DomainException('Cuenta no pendiente de resolución.');
        if((int)query('SELECT COUNT(*) FROM memberships WHERE user_id=?',[$uid])->fetchColumn()<2||!query('SELECT m.user_id FROM memberships m JOIN companies c ON c.id=m.company_id WHERE m.user_id=? AND m.company_id=? AND m.active=1 AND c.active=1',[$uid,$cid])->fetch())throw new DomainException('Seleccione una afiliación activa existente.');
        query('UPDATE users SET company_scope_id=? WHERE id=?',[$cid,$uid]);
        audit($cid,$actor,'company.scope_resolved',['user'=>$uid]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
