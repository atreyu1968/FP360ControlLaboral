<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
require __DIR__.'/../src/clock.php';
require __DIR__.'/../src/corrections.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
begin_session();
try {
    $user=current_user();
    $tenant=$user ? current_membership((int)$user['id'],(int)($_SESSION['company']??0)) : null;
    $role=$tenant['role']??null;
    $error='';
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        csrf_check();
        $action=$_POST['action']??'';
        try {
            if ($action==='login' && !$user) {
                $email=checked_email($_POST['email']??'');
                $password=$_POST['password']??'';
                if (!is_string($password) || strlen($password)>72 || !throttle_login($email)) throw new DomainException('No se pudo iniciar sesión. Inténtelo más tarde.');
                $account=query('SELECT * FROM users WHERE email=? AND active=1',[$email])->fetch();
                $valid=password_verify($password,$account['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
                if (!$account || !$valid) throw new DomainException('Credenciales no válidas.');
                session_regenerate_id(true);
                $_SESSION=['uid'=>(int)$account['id'],'csrf'=>bin2hex(random_bytes(32)),'last_seen'=>time()];
                redirect_home();
            }
            if (!$user) throw new DomainException('Inicie sesión.');
            $uid=(int)$user['id'];
            if ($action==='logout') {
                $_SESSION=[];
                session_regenerate_id(true);
                redirect_home();
            }
            if ($action==='select_company') {
                $selected=current_membership($uid,(int)($_POST['company']??0));
                if (!$selected) throw new DomainException('Empresa no autorizada.');
                $_SESSION['company']=(int)$selected['id'];
                redirect_home();
            }
            if ($action==='clock' && $tenant && $role==='employee') {
                clock_record((int)$tenant['id'],$uid,(string)($_POST['kind']??''),(string)($_POST['request_id']??''));
                redirect_home();
            }
            if ($action==='correction_request' && $tenant && $role==='employee') {
                correction_request((int)$tenant['id'],$uid,$tenant['timezone'],$_POST);
                redirect_home();
            }
            if ($action==='correction_decide' && $tenant && can_manage_people($role)) {
                correction_decide((int)$tenant['id'],$uid,(int)($_POST['id']??0),(string)($_POST['decision']??''),(string)($_POST['reason']??''));
                redirect_home();
            }
            if ($action==='create_company' && $user['platform_admin']) {
                $name=checked_text($_POST['name']??'',180);
                $tz=checked_text($_POST['timezone']??'',64);
                if (!in_array($tz,DateTimeZone::listIdentifiers(),true)) throw new DomainException('Zona horaria no válida.');
                db()->beginTransaction();
                query('INSERT INTO companies(name,timezone) VALUES(?,?)',[$name,$tz]);
                $cid=(int)db()->lastInsertId();
                query("INSERT INTO memberships(company_id,user_id,role) VALUES(?,?,'company_admin')",[$cid,$uid]);
                audit($cid,$uid,'company.created',[]);
                db()->commit();
                $_SESSION['company']=$cid;
                redirect_home();
            }
            if ($action==='create_workplace' && $tenant && $role==='company_admin') {
                $cid=(int)$tenant['id'];
                db()->beginTransaction();
                query('INSERT INTO workplaces(company_id,name,timezone) VALUES(?,?,?)',[$cid,checked_text($_POST['name']??'',180),$tenant['timezone']]);
                audit($cid,$uid,'workplace.created',['id'=>(int)db()->lastInsertId()]);
                db()->commit();
                redirect_home();
            }
            if ($action==='create_employee' && $tenant && can_manage_people($role)) {
                $cid=(int)$tenant['id'];
                $name=checked_text($_POST['name']??'',180);
                $email=checked_email($_POST['email']??'');
                $code=checked_text($_POST['code']??'',40);
                $department=trim((string)($_POST['department']??''));
                if (mb_strlen($department)>120) throw new DomainException('Departamento demasiado largo.');
                $password=checked_password($_POST['password']??'');
                $workplace=(int)($_POST['workplace']??0);
                if ($workplace && !query('SELECT id FROM workplaces WHERE company_id=? AND id=?',[$cid,$workplace])->fetch()) throw new DomainException('Centro no autorizado.');
                db()->beginTransaction();
                query('INSERT INTO users(email,name,password_hash) VALUES(?,?,?)',[$email,$name,hash_password($password)]);
                $eid=(int)db()->lastInsertId();
                query("INSERT INTO memberships(company_id,user_id,role) VALUES(?,?,'employee')",[$cid,$eid]);
                query('INSERT INTO employees(company_id,user_id,workplace_id,employee_code,department) VALUES(?,?,?,?,?)',[$cid,$eid,$workplace?:null,$code,$department]);
                audit($cid,$uid,'employee.created',['id'=>$eid]);
                db()->commit();
                redirect_home();
            }
            throw new DomainException('Operación no autorizada.');
        } catch (DomainException $e) {
            if (db()->inTransaction()) db()->rollBack();
            $error=$e->getMessage();
        } catch (PDOException $e) {
            if (db()->inTransaction()) db()->rollBack();
            error_log('FP360 database operation failed: '.$e->getCode());
            $error='No se pudo guardar la operación. Compruebe que el correo o código no esté duplicado.';
        }
    }
    $companies=$user?query('SELECT c.id,c.name,m.role FROM memberships m JOIN companies c ON c.id=m.company_id WHERE m.user_id=? AND m.active=1 AND c.active=1 ORDER BY c.name',[$user['id']])->fetchAll():[];
    $people=$tenant && (can_manage_people($role)||$role==='auditor')?query('SELECT u.name,u.email,e.employee_code,e.department,w.name AS workplace FROM employees e JOIN users u ON u.id=e.user_id LEFT JOIN workplaces w ON w.company_id=e.company_id AND w.id=e.workplace_id WHERE e.company_id=? ORDER BY u.name',[$tenant['id']])->fetchAll():[];
    $workplaces=$tenant && can_manage_people($role)?query('SELECT id,name FROM workplaces WHERE company_id=? ORDER BY name',[$tenant['id']])->fetchAll():[];
} catch (Throwable $e) {
    error_log('FP360 request failure: '.get_class($e));
    http_response_code(500);
    exit('Servicio no disponible. Contacte con administración.');
}
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>FP360 Control Laboral</title><link rel="stylesheet" href="/assets/style.css"><link rel="stylesheet" href="/assets/clock.css"><link rel="stylesheet" href="/assets/corrections.css"></head>
<body><header><div class="brand"><span class="logo">FP</span><div><strong>FP360 Control Laboral</strong><small>Registro horario y gestión laboral</small></div></div>
<?php if($user): ?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="logout"><button class="secondary">Cerrar sesión</button></form><?php endif; ?></header>
<main>
<?php if($error): ?><p role="alert" class="error"><?=h($error)?></p><?php endif; ?>
<?php if(!$user): ?>
<section class="panel login"><h1>Acceso a la plataforma</h1><p>Introduzca sus credenciales corporativas.</p><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="login"><label>Correo electrónico<input type="email" name="email" required autocomplete="username"></label><label>Contraseña<input type="password" name="password" required autocomplete="current-password"></label><button>Iniciar sesión</button></form></section>
<?php else: ?>
<div class="intro"><h1>Bienvenido, <?=h($user['name'])?></h1><p>Versión 0.2.1-dev · Entorno de desarrollo</p></div>
<section class="panel"><h2>Empresa activa</h2><form method="post" class="inline"><?=csrf_field()?><input type="hidden" name="action" value="select_company"><label>Empresa<select name="company" required><option value="">Seleccionar</option><?php foreach($companies as $c): ?><option value="<?=h($c['id'])?>" <?=($tenant && (int)$tenant['id']===(int)$c['id'])?'selected':''?>><?=h($c['name'])?></option><?php endforeach;?></select></label><button>Acceder</button></form><?php if($tenant): ?><p>Rol: <?=h($role)?> · Zona: <?=h($tenant['timezone'])?></p><?php endif;?></section>
<?php if($user['platform_admin']): ?>
<section class="panel"><h2>Nueva empresa</h2><form method="post" class="inline"><?=csrf_field()?><input type="hidden" name="action" value="create_company"><label>Denominación<input name="name" required maxlength="180"></label><label>Zona horaria<select name="timezone"><option>Atlantic/Canary</option><option>Europe/Madrid</option><option>UTC</option></select></label><button>Crear empresa</button></form></section>
<?php endif; ?>
<?php if($tenant && $role==='company_admin'): ?>
<section class="panel"><h2>Centros de trabajo</h2><form method="post" class="inline"><?=csrf_field()?><input type="hidden" name="action" value="create_workplace"><label>Nombre del centro<input name="name" required maxlength="180"></label><button>Crear centro</button></form><ul><?php foreach($workplaces as $w): ?><li><?=h($w['name'])?></li><?php endforeach;?></ul></section>
<?php endif; ?>
<?php if($tenant && can_manage_people($role)): ?>
<section class="panel"><h2>Alta de empleado</h2><form method="post" class="formgrid"><?=csrf_field()?><input type="hidden" name="action" value="create_employee"><label>Nombre completo<input name="name" required maxlength="180"></label><label>Correo<input type="email" name="email" required></label><label>Código interno<input name="code" required maxlength="40"></label><label>Departamento<input name="department" maxlength="120"></label><label>Centro de trabajo<select name="workplace"><option value="0">Sin asignar</option><?php foreach($workplaces as $w): ?><option value="<?=h($w['id'])?>"><?=h($w['name'])?></option><?php endforeach;?></select></label><label>Contraseña inicial<input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"></label><button>Crear empleado</button></form></section>
<?php endif; ?>
<?php if($tenant && (can_manage_people($role)||$role==='auditor')): ?>
<section class="panel"><h2>Plantilla · <?=count($people)?> empleados</h2><div class="scroll"><table><thead><tr><th>Código</th><th>Nombre</th><th>Correo</th><th>Departamento</th><th>Centro</th></tr></thead><tbody><?php foreach($people as $p): ?><tr><td><?=h($p['employee_code'])?></td><td><?=h($p['name'])?></td><td><?=h($p['email'])?></td><td><?=h($p['department'])?></td><td><?=h($p['workplace'])?></td></tr><?php endforeach;?></tbody></table></div></section>
<?php endif; ?>
<?php if($tenant && can_manage_people($role)) require __DIR__.'/../src/views/attendance.php'; ?>
<?php if($tenant && $role==='employee') require __DIR__.'/../src/views/employee-clock.php'; ?>
<?php if($tenant && ($role==='employee'||can_manage_people($role))) require __DIR__.'/../src/views/corrections.php'; ?>
<?php endif; ?>
</main><footer>FP360 Control Laboral · Prototipo de desarrollo. No utilizar datos reales.</footer></body></html>
