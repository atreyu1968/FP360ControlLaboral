<?php
declare(strict_types=1);
function tablet_issue(int $cid,int $actor,array $data):string{
    staff_admin($cid,$actor);$name=checked_text($data['name']??'',100);$wid=(int)($data['workplace']??0);
    terminal_origin();terminal_secret();
    $code=strtoupper(bin2hex(random_bytes(10)));
    db()->beginTransaction();try{
        if(!query('SELECT id FROM workplaces WHERE company_id=? AND id=? FOR UPDATE',[$cid,$wid])->fetch())throw new DomainException('Centro no autorizado.');
        query('INSERT INTO tablet_devices(company_id,workplace_id,name,pairing_hash,pairing_until,created_by) VALUES(?,?,?,?,UTC_TIMESTAMP(6)+INTERVAL 10 MINUTE,?)',[$cid,$wid,$name,hash('sha256',$code),$actor]);
        audit($cid,$actor,'tablet.created',['device'=>(int)db()->lastInsertId(),'workplace'=>$wid]);db()->commit();return $code;
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function tablet_pair(string $raw):string{
    $code=strtoupper(str_replace(['-',' '],'',trim($raw)));
    if(!preg_match('/^[A-F0-9]{20}$/D',$code))throw new DomainException('Código no válido o caducado.');
    $token=bin2hex(random_bytes(32));
    db()->beginTransaction();try{
        $d=query('SELECT d.id,d.company_id,d.created_by FROM tablet_devices d JOIN companies c ON c.id=d.company_id WHERE d.pairing_hash=? AND d.pairing_until>UTC_TIMESTAMP(6) AND d.revoked_at IS NULL AND d.device_hash IS NULL AND c.active=1 FOR UPDATE',[hash('sha256',$code)])->fetch();
        if(!$d)throw new DomainException('Código no válido o caducado.');
        query('UPDATE tablet_devices SET pairing_hash=NULL,pairing_until=NULL,device_hash=?,paired_at=UTC_TIMESTAMP(6) WHERE id=?',[hash('sha256',$token),$d['id']]);
        audit((int)$d['company_id'],(int)$d['created_by'],'tablet.paired',['device'=>$d['id'],'actor_type'=>'device_activation']);db()->commit();return $token;
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function tablet_auth(string $token):?array{
    if(!preg_match('/^[a-f0-9]{64}$/D',$token))return null;
    return query('SELECT d.id,d.company_id,d.workplace_id,d.name,w.name AS workplace,c.name AS company FROM tablet_devices d JOIN workplaces w ON w.company_id=d.company_id AND w.id=d.workplace_id JOIN companies c ON c.id=d.company_id WHERE d.device_hash=? AND d.revoked_at IS NULL AND c.active=1',[hash('sha256',$token)])->fetch()?:null;
}
function tablet_revoke(int $cid,int $actor,int $id):void{
    staff_admin($cid,$actor);
    db()->beginTransaction();try{
        if(!query('UPDATE tablet_devices SET revoked_at=UTC_TIMESTAMP(6),pairing_hash=NULL,device_hash=NULL WHERE id=? AND company_id=? AND revoked_at IS NULL',[$id,$cid])->rowCount())throw new DomainException('Terminal no disponible.');
        audit($cid,$actor,'tablet.revoked',['device'=>$id]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function tablet_cookie(string $value):void{
    setcookie('FP360TABLET',$value,['expires'=>$value===''?time()-3600:time()+31536000,'path'=>'/tablet/','secure'=>getenv('FP360_DEV_HTTP')!=='1','httponly'=>true,'samesite'=>'Strict']);
}

function tablet_clock(string $token,array $data):void {
    $device=tablet_auth($token);
    if(!$device)throw new DomainException('Terminal no autorizado.');
    $email=checked_email($data['email']??'');
    $password=$data['password']??null;
    $kind=$data['kind']??'';
    $request=$data['request_id']??'';
    if(!is_string($password)||strlen($password)>72||!is_string($kind)||!is_string($request)||!in_array($kind,['entry','pause','resume','exit'],true)||!throttle_login('tablet-clock:'.$email,'tablet:'.$device['id'],240))throw new DomainException('No se pudo identificar al trabajador.');
    $cid=(int)$device['company_id'];$wid=(int)$device['workplace_id'];
    $u=query("SELECT u.id,u.password_hash FROM users u JOIN employees e ON e.user_id=u.id AND e.company_id=? JOIN memberships m ON m.company_id=e.company_id AND m.user_id=u.id WHERE u.email=? AND u.active=1 AND u.platform_admin=0 AND m.active=1 AND m.role='employee' AND e.workplace_id=? AND (u.company_scope_id=e.company_id OR (u.company_scope_id IS NULL AND (SELECT COUNT(*) FROM memberships z WHERE z.user_id=u.id)=1))",[$cid,$email,$wid])->fetch();
    $ok=password_verify($password,$u['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
    if(!$u||!$ok)throw new DomainException('No se pudo identificar al trabajador.');
    clock_record($cid,(int)$u['id'],$kind,$request,'',[],$token);
}
