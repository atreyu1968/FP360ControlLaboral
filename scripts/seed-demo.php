<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
if(PHP_SAPI!=='cli'||getenv('FP360_DEMO')!=='1'){fwrite(STDERR,"Solo CLI con FP360_DEMO=1. Use una instalación de pruebas vacía.\n");exit(1);}
try{
    $admin=checked_email($argv[1]??'');
    db()->beginTransaction();
    $actor=query('SELECT id FROM users WHERE email=? AND active=1 AND platform_admin=1 FOR UPDATE',[$admin])->fetch();
    if(!$actor||(int)query('SELECT COUNT(*) FROM companies')->fetchColumn()!==0)throw new DomainException('Se requiere un administrador existente y ninguna empresa.');
    $aid=(int)$actor['id'];
    query("INSERT INTO companies(name,timezone) VALUES('DEMOSTRACIÓN FP360, S. L.','Atlantic/Canary')");
    $cid=(int)db()->lastInsertId();
    query("INSERT INTO memberships(company_id,user_id,role) VALUES(?,?,'company_admin')",[$cid,$aid]);
    query("INSERT INTO workplaces(company_id,name,timezone) VALUES(?,'Oficina de demostración','Atlantic/Canary')",[$cid]);$wid=(int)db()->lastInsertId();
    query("INSERT INTO shift_templates(company_id,name,mode,start_min,end_min,target_min) VALUES(?,'Mañana','fixed',480,900,420)",[$cid]);$sid=(int)db()->lastInsertId();
    $tz=new DateTimeZone('Atlantic/Canary');$today=new DateTimeImmutable('today',$tz);$year=(int)$today->format('Y');$creds=[];
    foreach([['ana.demo@example.invalid','Ana Demo','D001'],['luis.demo@example.invalid','Luis Demo','D002']] as [$email,$name,$code]){
        $pass=bin2hex(random_bytes(16));
        query('INSERT INTO users(email,name,password_hash,company_scope_id) VALUES(?,?,?,?)',[$email,$name,hash_password($pass),$cid]);$uid=(int)db()->lastInsertId();
        query("INSERT INTO memberships(company_id,user_id,role) VALUES(?,?,'employee')",[$cid,$uid]);
        query("INSERT INTO employees(company_id,user_id,workplace_id,employee_code,department) VALUES(?,?,?,?,'Administración')",[$cid,$uid,$wid,$code]);
        query('INSERT INTO leave_allowances(company_id,user_id,leave_year,days_allowed) VALUES(?,?,?,30)',[$cid,$uid,$year]);
        for($i=7;$i>=1;$i--){
            $d=$today->modify("-$i days");if((int)$d->format('N')>5)continue;
            query('INSERT INTO shift_assignments(company_id,user_id,work_date,shift_id,assigned_by) VALUES(?,?,?,?,?)',[$cid,$uid,$d->format('Y-m-d'),$sid,$aid]);
            foreach([['entry',8],['exit',15]] as [$kind,$hour]){
                $at=$d->setTime($hour,0)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                query('INSERT INTO clock_events(company_id,user_id,kind,recorded_at,request_id) VALUES(?,?,?,?,?)',[$cid,$uid,$kind,$at,bin2hex(random_bytes(16))]);
            }
        }
        $creds[]=[$email,$pass];
    }
    query("INSERT INTO portal_messages(company_id,author_id,subject,body) VALUES(?,?,'Bienvenida','Empresa ficticia para pruebas. No utilizar datos reales.')",[$cid,$aid]);
    audit($cid,$aid,'demo.seeded',[]);db()->commit();
    echo "Empresa ficticia creada. Credenciales iniciales (guarde de forma privada):\n";foreach($creds as [$e,$p])echo "$e : $p\n";
}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();fwrite(STDERR,"No se pudo crear la empresa de demostración.\n");exit(1);}
