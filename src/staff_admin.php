<?php
declare(strict_types=1);
function staff_admin(int $cid,int $actor):void{
    $m=current_membership($actor,$cid);
    if(!$m||$m['role']!=='company_admin')throw new DomainException('Solo administración de empresa.');
}
function staff_csv(string $raw):array{
    if(strlen($raw)>262144||!mb_check_encoding($raw,'UTF-8'))throw new DomainException('CSV UTF-8 de hasta 256 KB.');
    $raw=preg_replace('/^\xEF\xBB\xBF/','',$raw);
    $f=fopen('php://temp','w+');fwrite($f,$raw);rewind($f);
    try{
        $header=fgetcsv($f,0,';','"','');
        if($header!==['nombre','correo','codigo','departamento','centro_id'])throw new DomainException('Cabecera esperada: nombre;correo;codigo;departamento;centro_id');
        $rows=[];$emails=[];$codes=[];
        while(($r=fgetcsv($f,0,';','"',''))!==false){
            if($r===[null])continue;
            if(count($r)!==5||count($rows)>=100)throw new DomainException('Cinco columnas y máximo 100 empleados por lote.');
            [$name,$email,$code,$dep,$wid]=$r;
            $name=checked_text($name,180);$email=checked_email($email);$code=checked_text($code,40);$dep=trim($dep);
            if(mb_strlen($dep)>120||!preg_match('/^(?:0|[1-9][0-9]{0,17})$/D',$wid))throw new DomainException('Departamento o identificador de centro no válido.');
            $ck=mb_strtolower($code);
            if(isset($emails[$email])||isset($codes[$ck]))throw new DomainException('Correo o código repetido dentro del lote.');
            $emails[$email]=true;$codes[$ck]=true;$rows[]=['name'=>$name,'email'=>$email,'code'=>$code,'department'=>$dep,'workplace'=>(int)$wid];
        }
        if(!$rows)throw new DomainException('CSV sin empleados.');
        return $rows;
    }finally{fclose($f);}
}
function staff_validate(int $cid,array $rows):void{
    foreach($rows as $i=>$r){
        if(query('SELECT id FROM users WHERE email=?',[$r['email']])->fetch())throw new DomainException('Fila '.($i+2).': cuenta existente. No se vincula automáticamente.');
        if(query('SELECT user_id FROM employees WHERE company_id=? AND employee_code=?',[$cid,$r['code']])->fetch())throw new DomainException('Fila '.($i+2).': código existente.');
        if($r['workplace']&&!query('SELECT id FROM workplaces WHERE company_id=? AND id=?',[$cid,$r['workplace']])->fetch())throw new DomainException('Fila '.($i+2).': centro no autorizado.');
    }
}
function staff_import(int $cid,int $actor,string $raw):array{
    staff_admin($cid,$actor);$rows=staff_csv($raw);$credentials=[];
    db()->beginTransaction();
    try{
        staff_validate($cid,$rows);
        foreach($rows as $r){
            $password=bin2hex(random_bytes(16));
            query('INSERT INTO users(email,name,password_hash,company_scope_id) VALUES(?,?,?,?)',[$r['email'],$r['name'],hash_password($password),$cid]);
            $uid=(int)db()->lastInsertId();
            query("INSERT INTO memberships(company_id,user_id,role) VALUES(?,?,'employee')",[$cid,$uid]);
            query('INSERT INTO employees(company_id,user_id,employee_code,department,workplace_id) VALUES(?,?,?,?,?)',[$cid,$uid,$r['code'],$r['department'],$r['workplace']?:null]);
            if($r['department']!=='')query('INSERT IGNORE INTO company_departments(company_id,name) VALUES(?,?)',[$cid,$r['department']]);
            audit($cid,$actor,'employee.imported',['id'=>$uid]);
            $credentials[]=['email'=>$r['email'],'password'=>$password];
        }
        db()->commit();return $credentials;
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function staff_membership(int $cid,int $actor,int $target,bool $active,string $reason):void{
    staff_admin($cid,$actor);$reason=checked_text($reason,500);
    if($actor===$target)throw new DomainException('No puede modificar su propia afiliación.');
    db()->beginTransaction();
    try{
        if(!query('SELECT user_id FROM employees WHERE company_id=? AND user_id=? FOR UPDATE',[$cid,$target])->fetch())throw new DomainException('Empleado no autorizado.');
        $m=query("SELECT m.active,u.active AS user_active FROM memberships m JOIN users u ON u.id=m.user_id WHERE m.company_id=? AND m.user_id=? AND m.role='employee' FOR UPDATE",[$cid,$target])->fetch();
        if(!$m)throw new DomainException('Afiliación no autorizada.');
        if($active&&!$m['user_active'])throw new DomainException('La cuenta global está desactivada.');
        if((bool)$m['active']===$active){db()->commit();return;}
        if(!$active){$history=effective_history($cid,$target);$last=$history?end($history):null;if(clock_state($last['kind']??null)!=='out')throw new DomainException('Cierre o rectifique primero la jornada abierta.');}
        query('UPDATE memberships SET active=? WHERE company_id=? AND user_id=?',[$active?1:0,$cid,$target]);
        audit($cid,$actor,$active?'employee.reactivated':'employee.deactivated',['employee'=>$target,'reason'=>$reason]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function staff_department(int $cid,int $actor,string $name):void{
    staff_admin($cid,$actor);$name=checked_text($name,120);
    db()->beginTransaction();try{query('INSERT INTO company_departments(company_id,name) VALUES(?,?)',[$cid,$name]);audit($cid,$actor,'department.created',['name'=>$name]);db()->commit();}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function brand_palette(string $value):string{
    if(!in_array($value,['blue','teal','navy','plum'],true))throw new DomainException('Paleta no válida.');
    return $value;
}
function brand_get(int $cid):array{
    return query('SELECT display_name,initials,palette FROM company_brand WHERE company_id=?',[$cid])->fetch()?:['display_name'=>'FP360 Control Laboral','initials'=>'FP','palette'=>'blue'];
}
function brand_save(int $cid,int $actor,array $data):void{
    staff_admin($cid,$actor);$name=checked_text($data['display_name']??'',100);$initials=mb_strtoupper(checked_text($data['initials']??'',4));
    if(!preg_match('/^[\p{L}\p{N}]{1,4}$/uD',$initials))throw new DomainException('Distintivo de 1 a 4 letras o números.');
    $palette=brand_palette((string)($data['palette']??''));
    db()->beginTransaction();
    try{query('INSERT INTO company_brand(company_id,display_name,initials,palette) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE display_name=VALUES(display_name),initials=VALUES(initials),palette=VALUES(palette)',[$cid,$name,$initials,$palette]);audit($cid,$actor,'brand.updated',['palette'=>$palette]);db()->commit();}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
