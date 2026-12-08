<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
require __DIR__.'/../src/clock.php';
require __DIR__.'/../src/corrections.php';
require __DIR__.'/../src/terminal.php';
require __DIR__.'/../src/schedules.php';
require __DIR__.'/../src/leave.php';
require __DIR__.'/../src/time_bank.php';
require __DIR__.'/../src/reports.php';
require __DIR__.'/../src/employee_profile.php';
require __DIR__.'/../src/portal.php';
require __DIR__.'/../src/acceptance.php';
require __DIR__.'/../src/notification_mail.php';
require __DIR__.'/../src/resend.php';
require __DIR__.'/../src/projects.php';
require __DIR__.'/../src/integration.php';
require __DIR__.'/../src/staff_admin.php';
require __DIR__.'/../src/photos.php';
require __DIR__.'/../src/location.php';
require __DIR__.'/../src/brand_logo.php';
require __DIR__.'/../src/advisor.php';
require __DIR__.'/../src/company_admin.php';
require __DIR__.'/../src/tablet.php';
require_once __DIR__.'/../src/privacy.php';
header('Cache-Control: no-store, private, max-age=0');
header('X-FP360-Version: 0.9.10-dev');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Permissions-Policy: camera=(self), microphone=()');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:; media-src 'self' blob:; style-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
begin_session();
try {
    if(isset($_GET['terminal']) && is_string($_GET['terminal'])){
        try{terminal_capture($_GET['terminal']);}catch(DomainException $e){unset($_SESSION['terminal_token'],$_SESSION['terminal_company']);$_SESSION['flash_error']=$e->getMessage();}
        redirect_home();
    }
    $user=current_user();
    if($user && !$user['platform_admin']){
        $ownCompany=account_company((int)$user['id']);
        if($ownCompany!==null)$_SESSION['company']=$ownCompany;else unset($_SESSION['company']);
        if(!empty($_SESSION['terminal_company']) && (int)$_SESSION['terminal_company']!==$ownCompany){
            unset($_SESSION['terminal_token'],$_SESSION['terminal_company']);
            $_SESSION['flash_error']='El QR no corresponde a tu empresa.';
        }
    }
    $tenant=$user ? current_membership((int)$user['id'],(int)($_SESSION['company']??0)) : null;
    $role=$tenant['role']??null;
    $workerApp=defined('FP360_WORKER_APP')&&FP360_WORKER_APP;
    if($workerApp&&$user&&($user['platform_admin']||$role!=='employee')){http_response_code(403);exit('Acceso exclusivo del trabajador. Cierre la sesión administrativa desde el portal de gestión.');}
    if(!$workerApp&&$role==='employee'&&$_SERVER['REQUEST_METHOD']==='GET'){header('Location: /worker/#fichaje',true,303);exit;}
    $error=(string)($_SESSION['flash_error']??'');unset($_SESSION['flash_error']);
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
                $own=null;$m=null;
                if(!$account['platform_admin']){
                    $own=account_company((int)$account['id']);
                    $m=$own!==null?current_membership((int)$account['id'],$own):null;
                    if(!$m)throw new DomainException('Tu cuenta no tiene una empresa activa asignada. Contacta con el administrador. No debes seleccionar ninguna empresa.');
                }
                if($workerApp&&($account['platform_admin']||($m['role']??null)!=='employee'))throw new DomainException('Acceso reservado a trabajadores.');
                session_regenerate_id(true);
                $terminalToken=$_SESSION['terminal_token']??null;$terminalCompany=$_SESSION['terminal_company']??null;
                $_SESSION=['uid'=>(int)$account['id'],'csrf'=>bin2hex(random_bytes(32)),'last_seen'=>time()];
                if($m)$_SESSION['company']=(int)$m['id'];
                if($terminalToken&&($m['role']??null)==='employee'&&(int)$terminalCompany===(int)$own){$_SESSION['terminal_token']=$terminalToken;$_SESSION['terminal_company']=$terminalCompany;}
                if(($m['role']??null)==='employee'){header('Location: /worker/#fichaje',true,303);exit;}
                redirect_home();
            }
            if (!$user) throw new DomainException('Inicie sesión.');
            $uid=(int)$user['id'];
            if ($action==='logout') {
                $_SESSION=[];
                session_regenerate_id(true);
                redirect_home();
            }
            if(in_array($action,['resend_save','resend_disable','resend_test'],true)){
                resend_admin($uid);
                if($action==='resend_save'){resend_save($uid,$_POST);$_SESSION['resend_notice']='Configuración guardada.';}
                elseif($action==='resend_disable'){resend_disable($uid);$_SESSION['resend_notice']='Envíos desactivados.';}
                else{$result=resend_test($uid);$_SESSION['resend_notice']=match($result['state']){'accepted'=>'Prueba aceptada por Resend. Revise su buzón.','failed'=>'Resend rechazó la prueba (HTTP '.($result['status']??'—').'). Revise clave y dominio.',default=>'Resultado incierto. Consulte el registro de Resend antes de repetir.'};}
                header('Location: '.workspace_url(). '#correo',true,303);exit;
            }
            if ($action==='select_company') {
                $selected=platform_enter_company($uid,(int)($_POST['company']??0));
                unset($_SESSION['terminal_token'],$_SESSION['terminal_company'],$_SESSION['new_api_key'],$_SESSION['staff_preview'],$_SESSION['tablet_pair_code']);
                $_SESSION['company']=(int)$selected['id'];
                $_SESSION['csrf']=bin2hex(random_bytes(32));
                redirect_home();
            }
            if($action==='exit_company'){
                platform_guard($uid);unset($_SESSION['company'],$_SESSION['terminal_token'],$_SESSION['terminal_company'],$_SESSION['new_api_key'],$_SESSION['staff_preview'],$_SESSION['tablet_pair_code']);$_SESSION['csrf']=bin2hex(random_bytes(32));header('Location: '.workspace_url(). '#empresa',true,303);exit;
            }
            if($action==='platform_add_admin'){
                platform_add_admin($uid,(int)($_POST['company']??0),$_POST);header('Location: '.workspace_url(). '#empresa',true,303);exit;
            }
            if($action==='platform_resolve_scope'){
                platform_resolve_scope($uid,(int)($_POST['target']??0),(int)($_POST['company']??0));header('Location: '.workspace_url(). '#empresa',true,303);exit;
            }
            if($action==='terminal_scan' && $tenant && $role==='employee'){
                $token=(string)($_POST['terminal']??'');
                unset($_SESSION['terminal_token'],$_SESSION['terminal_company']);
                $claims=terminal_verify($token,terminal_secret(),time());
                $assigned=(int)query('SELECT workplace_id FROM employees WHERE company_id=? AND user_id=?',[$tenant['id'],$uid])->fetchColumn();
                if($claims['company']!==(int)$tenant['id']||$claims['workplace']!==$assigned)throw new DomainException('El QR no corresponde a tu centro asignado.');
                terminal_capture($token);
                header('Location: '.workspace_url(). '#fichaje',true,303);exit;
            }
            if ($action==='clock' && $tenant && $role==='employee') {
                clock_record((int)$tenant['id'],$uid,(string)($_POST['kind']??''),(string)($_POST['request_id']??''),(string)($_SESSION['terminal_token']??''),$_POST);
                unset($_SESSION['terminal_token'],$_SESSION['terminal_company']);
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
            if($tenant&&$role==='company_admin'&&in_array($action,['tablet_issue','tablet_revoke'],true)){
                $cid=(int)$tenant['id'];
                if($action==='tablet_issue')$_SESSION['tablet_pair_code']=['company'=>$cid,'code'=>tablet_issue($cid,$uid,$_POST)];
                else tablet_revoke($cid,$uid,(int)($_POST['device']??0));
                header('Location: '.workspace_url(). '#terminales',true,303);exit;
            }
            if($tenant&&$role==='company_admin'&&$action==='privacy_publish'){
                privacy_publish((int)$tenant['id'],$uid,$_POST);header('Location: /#privacidad',true,303);exit;
            }
            if($tenant&&$role==='employee'&&$action==='privacy_ack'){
                privacy_ack((int)$tenant['id'],$uid,(int)($_POST['version']??0));header('Location: /worker/#privacidad',true,303);exit;
            }
            if ($action==='geo_policy' && $tenant && $role==='company_admin') {
                geo_policy((int)$tenant['id'],$uid,$_POST);header('Location: '.workspace_url(). '#terminales',true,303);exit;
            }
            if ($action==='terminal_policy' && $tenant && $role==='company_admin') {
                $cid=(int)$tenant['id'];$wid=(int)($_POST['workplace']??0);$required=isset($_POST['required'])?1:0;
                if($required){terminal_secret();terminal_origin();}
                db()->beginTransaction();
                if(!query('SELECT id FROM workplaces WHERE company_id=? AND id=? FOR UPDATE',[$cid,$wid])->fetch())throw new DomainException('Centro no autorizado.');
                query('UPDATE workplaces SET qr_required=? WHERE company_id=? AND id=?',[$required,$cid,$wid]);
                audit($cid,$uid,'terminal.policy',['workplace'=>$wid,'required'=>$required]);
                db()->commit();redirect_home();
            }
            if ($action==='shift_create' && $tenant && can_manage_people($role)) {
                shift_create((int)$tenant['id'],$uid,$_POST);
                header('Location: '.workspace_url(). '#horarios',true,303);exit;
            }
            if ($action==='shift_assign' && $tenant && can_manage_people($role)) {
                shift_assign((int)$tenant['id'],$uid,$_POST);
                header('Location: '.workspace_url(). '?week='.rawurlencode((string)$_POST['from']).'#cuadrante',true,303);exit;
            }
            if ($tenant && in_array($action,['leave_allowance','leave_request','leave_decide','holiday_create'],true)) {
                $cid=(int)$tenant['id'];
                if($action==='leave_allowance' && can_manage_people($role))leave_allowance($cid,$uid,$_POST);
                elseif($action==='leave_request' && $role==='employee')leave_request($cid,$uid,$_POST);
                elseif($action==='leave_decide' && (($role==='employee' && ($_POST['decision']??'')==='cancelled')||(can_manage_people($role)&&in_array($_POST['decision']??'',['approved','rejected'],true))))leave_decide($cid,$uid,(int)($_POST['id']??0),(string)$_POST['decision'],(string)($_POST['note']??''));
                elseif($action==='holiday_create' && can_manage_people($role))holiday_create($cid,$uid,$_POST);
                else throw new DomainException('Operación no autorizada.');
                header('Location: '.workspace_url(). '#'.match($action){'holiday_create'=>'festivos','leave_decide'=>'ausencias-solicitudes',default=>'vacaciones'},true,303);exit;
            }
            if ($action==='bank_add' && $tenant && can_manage_people($role)) {
                bank_add((int)$tenant['id'],$uid,$tenant['timezone'],$_POST);
                header('Location: '.workspace_url(). '?bank_employee='.(int)$_POST['employee'].'#bolsa',true,303);exit;
            }
            if ($tenant && $role==='company_admin' && in_array($action,['advisor_grant','advisor_revoke'],true)) {
                if($action==='advisor_grant' && ($_POST['confirm']??'')==='1')advisor_grant((int)$tenant['id'],$uid,$_POST);
                elseif($action==='advisor_revoke')advisor_revoke((int)$tenant['id'],$uid,(int)($_POST['target']??0));
                else throw new DomainException('Confirme la delegación.');
                header('Location: '.workspace_url(). '#asesoria',true,303);exit;
            }
            if ($tenant && $role==='company_admin' && in_array($action,['report_grant','report_revoke'],true)) {
                if($action==='report_grant')report_grant((int)$tenant['id'],$uid,$_POST);
                else report_revoke((int)$tenant['id'],$uid,(int)($_POST['target']??0));
                header('Location: '.workspace_url(). '#inspeccion',true,303);exit;
            }
            if ($tenant && in_array($action,['portal_upload','portal_receipt','portal_message','portal_read','portal_accept'],true)) {
                $cid=(int)$tenant['id'];
                if($action==='portal_upload' && can_manage_people($role))portal_upload($cid,$uid,$_POST,$_FILES['document']??[]);
                elseif($action==='portal_receipt' && $role==='employee' && ($_POST['confirm']??'')==='1')portal_receipt($cid,$uid,(int)($_POST['id']??0));
                elseif($action==='portal_accept' && $role==='employee' && ($_POST['confirm']??'')==='1')portal_accept($cid,$uid,(int)($_POST['id']??0),(string)($_POST['password']??''));
                elseif($action==='portal_message' && can_manage_people($role))portal_message($cid,$uid,$_POST);
                elseif($action==='portal_read' && $role==='employee')portal_read($cid,$uid,(int)($_POST['id']??0));
                else throw new DomainException('Operación no autorizada.');
                header('Location: '.workspace_url(). '#'.(in_array($action,['portal_upload','portal_receipt','portal_accept'],true)?'documentos':'comunicaciones'),true,303);exit;
            }
            if ($tenant && in_array($action,['project_client','project_create','project_assign','project_submit','project_decide','integration_issue','integration_revoke'],true)) {
                $cid=(int)$tenant['id'];
                if($action==='project_client' && can_manage_people($role))project_create_client($cid,$uid,$_POST);
                elseif($action==='project_create' && can_manage_people($role))project_create($cid,$uid,$_POST);
                elseif($action==='project_assign' && can_manage_people($role))project_assign($cid,$uid,$_POST);
                elseif($action==='project_submit' && $role==='employee')project_submit($cid,$uid,$tenant['timezone'],$_POST);
                elseif($action==='project_decide' && can_manage_people($role))project_decide($cid,$uid,$tenant['timezone'],(int)($_POST['id']??0),(string)($_POST['decision']??''),(string)($_POST['note']??''));
                elseif($action==='integration_issue' && $role==='company_admin')$_SESSION['new_api_key']=integration_issue($cid,$uid,$_POST);
                elseif($action==='integration_revoke' && $role==='company_admin')integration_revoke($cid,$uid,(int)($_POST['id']??0));
                else throw new DomainException('Operación no autorizada.');
                header('Location: '.workspace_url(). '#'.(str_starts_with($action,'integration_')?'integraciones':(in_array($action,['project_decide','project_submit'],true)?'imputaciones':'proyectos')),true,303);exit;
            }
            if ($action==='create_company') {
                platform_create_company($uid,$_POST);
                header('Location: '.workspace_url(). '#empresa',true,303);exit;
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
                query('INSERT INTO users(email,name,password_hash,company_scope_id) VALUES(?,?,?,?)',[$email,$name,hash_password($password),$cid]);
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
    $companies=$user&&$user['platform_admin']?platform_companies((int)$user['id']):[];
    $scopeConflicts=$user&&$user['platform_admin']?platform_scope_conflicts((int)$user['id']):[];
    $people=$tenant && (can_manage_people($role))?query('SELECT e.user_id,u.name,u.email,e.employee_code,e.department,w.name AS workplace,(ep.user_id IS NOT NULL) AS has_photo FROM employees e JOIN users u ON u.id=e.user_id LEFT JOIN workplaces w ON w.company_id=e.company_id AND w.id=e.workplace_id LEFT JOIN employee_photos ep ON ep.company_id=e.company_id AND ep.user_id=e.user_id WHERE e.company_id=? ORDER BY u.name',[$tenant['id']])->fetchAll():[];
    $workplaces=$tenant && can_manage_people($role)?query('SELECT id,name FROM workplaces WHERE company_id=? ORDER BY name',[$tenant['id']])->fetchAll():[];
    $brand=$tenant?brand_get((int)$tenant['id']):null;
    $notifications=$tenant?profile_notifications((int)$tenant['id'],(int)$user['id'],$role):[];
} catch (Throwable $e) {
    error_log('FP360 request failure: '.get_class($e));
    http_response_code(500);
    exit('Servicio no disponible. Contacte con administración.');
}
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><title><?=$workerApp?'FP360 Trabajador':'FP360 Control Laboral'?></title><link rel="stylesheet" href="/assets/style.css"><link rel="stylesheet" href="/assets/clock.css"><link rel="stylesheet" href="/assets/corrections.css"><link rel="stylesheet" href="/assets/shell.css"><link rel="stylesheet" href="/assets/schedules.css"><link rel="stylesheet" href="/assets/leave.css"><link rel="stylesheet" href="/assets/time-bank.css"><link rel="stylesheet" href="/assets/reports.css"><link rel="stylesheet" href="/assets/portal.css"><link rel="stylesheet" href="/assets/projects.css"><link rel="stylesheet" href="/assets/interface.css"><link rel="stylesheet" href="/assets/profile.css"><link rel="stylesheet" href="/assets/staff.css"><link rel="stylesheet" href="/assets/photos.css"><link rel="stylesheet" href="/assets/mobile.css"><link rel="stylesheet" href="/assets/install-apps.css"><?php if($workerApp):?><link rel="manifest" href="/worker/manifest.webmanifest"><?php endif;?><link rel="icon" href="<?=h($workerApp?'/assets/worker-icon.svg':'/assets/icon-192.svg')?>"><link rel="apple-touch-icon" href="<?=h($workerApp?'/assets/pwa-icon.php?app=worker&size=180':'/assets/icon-192.svg')?>"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="theme-color" content="#142b49"></head>
<body class="brand-<?=h($brand['palette']??'blue')?><?=$role==='employee'?' employee-app':''?><?=$workerApp?' worker-pwa':''?>"><header><?php if($user):?><button type="button" class="menu-toggle" id="toggle-nav" aria-label="Mostrar u ocultar menú" aria-controls="primary-nav" aria-expanded="true" hidden>☰</button><?php endif;?><div class="brand"><?php if($brand && ($brand['display_name']!=='FP360 Control Laboral'||brand_logo_exists((int)$tenant['id']))):?><?=brand_mark((int)$tenant['id'],$brand)?><?php else:?><img width="40" height="40" src="/assets/icon-192.svg" alt=""><?php endif;?><div><strong><?=h($brand['display_name']??'FP360 Control Laboral')?></strong><small>Registro horario y gestión laboral</small></div></div>
<?php if($user): ?><?php if($notifications):?><a class="header-notifications" href="#notificaciones" aria-label="Notificaciones">Avisos <span><?=h(array_sum(array_column($notifications,'count')))?></span></a><?php endif;?><span class="header-user"><?=h($user['name'])?></span><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="logout"><button class="secondary" aria-label="Cerrar sesión"><span class="logout-long">Cerrar sesión</span><span class="logout-short">Salir</span></button></form><?php endif; ?></header>
<div class="<?=$user?'shell-layout':'guest-layout'?><?=$role==='employee'?' employee-shell':''?>" data-global="<?=$user&&$user['platform_admin']&&!$tenant?'1':'0'?>"><nav class="shell-nav" id="primary-nav" aria-label="Navegación principal"><?php if($user):?><div class="nav-heading">Espacio de trabajo</div><a href="#inicio">⌂ &nbsp; Inicio</a><?php if($notifications):?><a href="#notificaciones">Notificaciones</a><?php endif;?><?php if($role==='employee'):?><a href="<?=h(workspace_url('/employee.php'))?>">Mi ficha</a><?php endif;?><?php if($role!=='employee'):?><details open><summary>Organización</summary><?php if($user['platform_admin']):?><a href="#empresa">Administración global · Empresas</a><a href="#nueva-empresa">Crear empresa</a><?php if($scopeConflicts):?><a href="#cuentas-pendientes">Cuentas pendientes de vincular</a><?php endif;?><a href="#sistema">Estado del sistema</a><a href="#correo">Correo · Resend</a><?php endif;?><?php if($user['platform_admin']||($tenant&&$role==='company_admin')):?><a href="#instalar-apps">Instalar aplicaciones</a><?php endif;?><?php if($tenant && $role==='company_admin'):?><a href="#centros">Centros de trabajo</a><a href="#privacidad">Protección de datos</a><?php endif;?><?php if($tenant && can_manage_people($role)):?><a href="#plantilla">Plantilla</a><a href="#alta-empleado">Alta de empleado</a><?php if($role==='company_admin'):?><a href="/staff.php">Administración de plantilla</a><a href="#asesoria">Delegaciones de asesoría</a><?php endif;?><?php endif;?></details><?php endif;?><?php if($tenant && can_manage_people($role)):?><details><summary>Registro horario</summary><a href="#presencia">Presencia</a><a href="/analytics.php">Estadísticas de dirección</a><a href="#terminales">Terminales QR</a><a href="#incidencias-list">Incidencias</a></details><details><summary>Planificación</summary><a href="#cuadrante">Cuadrante semanal</a><a href="<?=h(workspace_url('/planning.php'))?>">Calendario anual y rotaciones</a><a href="#horarios">Plantillas de horarios</a><a href="#asignaciones">Asignar turnos</a></details><details><summary>Vacaciones y permisos</summary><a href="#vacaciones">Saldos anuales</a><a href="#ausencias-calendario">Calendario</a><a href="#ausencias-solicitudes">Solicitudes</a><a href="#festivos">Festivos</a></details><details><summary>Bolsa de horas</summary><a href="#bolsa">Balance mensual</a><a href="#autorizar-horas">Autorizaciones</a><a href="#movimientos-bolsa">Movimientos</a></details><details><summary>Informes</summary><a href="#informes">Registro de jornada</a><?php if($role==='company_admin'):?><a href="#inspeccion">Acceso de inspección</a><?php endif;?></details><?php elseif($role==='employee'):?><details><summary>Mi jornada</summary><a href="#fichaje">Fichaje</a><a href="#incidencias">Incidencias</a><a href="#cuadrante">Mi horario</a><a href="<?=h(workspace_url('/planning.php'))?>">Mi calendario anual</a><a href="#bolsa">Mi bolsa de horas</a><a href="#informes">Mis informes</a><a href="#privacidad">Protección de datos</a></details><details><summary>Mis ausencias</summary><a href="#vacaciones">Vacaciones y permisos</a><a href="#ausencias-calendario">Calendario</a><a href="#ausencias-solicitudes">Solicitudes</a></details><?php elseif(in_array($role,['auditor','advisor'],true)):?><details><summary>Consulta autorizada</summary><a href="#informes">Registro de jornada</a></details><?php endif;?><?php if($tenant && ($role==='employee'||can_manage_people($role))):?><details><summary>Portal del empleado</summary><a href="#documentos">Documentos</a><a href="#comunicaciones">Comunicaciones</a></details><details><summary>Proyectos</summary><a href="#proyectos">Clientes y proyectos</a><a href="#imputaciones">Imputaciones de horas</a><?php if($role==='company_admin'):?><a href="#integraciones">Integraciones API</a><?php endif;?></details><?php endif;?><?php endif;?><button type="button" id="install-app" hidden>Instalar aplicación</button></nav><?php if($user):?><button type="button" class="mobile-backdrop" aria-label="Cerrar menú" tabindex="-1"></button><?php endif;?><main>
<?php if($error): ?><p role="alert" class="error"><?=h($error)?></p><?php endif; ?>
<?php if(!$user): ?>
<section class="panel login"><?php if($workerApp):?><img class="worker-login-icon" src="/assets/worker-icon.svg" width="72" height="72" alt=""><?php endif;?><h1><?=$workerApp?'FP360 Trabajador':'Acceso a la plataforma'?></h1><p><?=$workerApp?'Accede a tu jornada y documentación.':'Introduzca sus credenciales corporativas.'?></p><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="login"><label>Correo electrónico<input type="email" name="email" required autocomplete="username"></label><label>Contraseña<input type="password" name="password" required autocomplete="current-password"></label><button>Iniciar sesión</button></form><?php if($workerApp):?><p><a href="/worker/install.php">Instalar aplicación en el móvil</a></p><button id="install-worker" type="button" data-install hidden>Instalar aplicación</button><p class="hint">Versión 0.9.10-dev · Acceso directo a tu empresa</p><?php else:?><p><a href="/worker/install.php">Aplicación del trabajador</a></p><?php endif;?></section>
<?php else: ?>
<div class="intro"><h1>Bienvenido, <?=h($user['name'])?></h1><p>Versión 0.9.10-dev · Entorno de desarrollo</p></div>
<?php require __DIR__.'/../src/views/dashboard.php'; ?>
<?php if($user['platform_admin']||($tenant&&$role==='company_admin')) { require __DIR__.'/../src/views/install-apps.php'; } ?>
<?php if($notifications) require __DIR__.'/../src/views/notifications.php'; ?>
<?php if($tenant&&in_array($role,['company_admin','employee'],true)) require __DIR__.'/../src/views/privacy.php'; ?>
<?php if($user['platform_admin']) require __DIR__.'/../src/views/platform-companies.php'; ?>
<?php if($tenant && $role==='company_admin'): ?>
<section class="panel" id="centros"><h2>Centros de trabajo</h2><form method="post" class="inline"><?=csrf_field()?><input type="hidden" name="action" value="create_workplace"><label>Nombre del centro<input name="name" required maxlength="180"></label><button>Crear centro</button></form><ul><?php foreach($workplaces as $w): ?><li><?=h($w['name'])?></li><?php endforeach;?></ul></section>
<?php endif; ?>
<?php if($tenant && can_manage_people($role)): ?>
<section class="panel" id="alta-empleado"><h2>Alta de empleado</h2><form method="post" class="formgrid"><?=csrf_field()?><input type="hidden" name="action" value="create_employee"><label>Nombre completo<input name="name" required maxlength="180"></label><label>Correo<input type="email" name="email" required></label><label>Código interno<input name="code" required maxlength="40"></label><label>Departamento<input name="department" maxlength="120"></label><label>Centro de trabajo<select name="workplace"><option value="0">Sin asignar</option><?php foreach($workplaces as $w): ?><option value="<?=h($w['id'])?>"><?=h($w['name'])?></option><?php endforeach;?></select></label><label>Contraseña inicial<input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"></label><button>Crear empleado</button></form></section>
<?php endif; ?>
<?php if($tenant && (can_manage_people($role))): ?>
<section class="panel" id="plantilla"><h2>Plantilla · <?=count($people)?> empleados</h2><div class="scroll"><table><thead><tr><th>Código</th><th>Nombre</th><th>Correo</th><th>Departamento</th><th>Centro</th><th>Ficha</th></tr></thead><tbody><?php foreach($people as $p): ?><tr><td><?=h($p['employee_code'])?></td><td><div class="employee-cell"><?=photo_avatar((int)$tenant['id'],(int)$p['user_id'],$p['name'],(bool)$p['has_photo'])?><span><?=h($p['name'])?></span></div></td><td><?=h($p['email'])?></td><td><?=h($p['department'])?></td><td><?=h($p['workplace'])?></td><td><a class="profile-link" href="<?=h(workspace_url('/employee.php'))?>?id=<?=h($p['user_id'])?>">Abrir ficha →</a></td></tr><?php endforeach;?></tbody></table></div></section>
<?php endif; ?>
<?php if($tenant && can_manage_people($role)) { require __DIR__.'/../src/views/attendance.php'; require __DIR__.'/../src/views/terminals.php'; } ?>
<?php if($tenant && $role==='employee') require __DIR__.'/../src/views/employee-clock.php'; ?>
<?php if($tenant && ($role==='employee'||can_manage_people($role))) { require __DIR__.'/../src/views/schedules.php'; require __DIR__.'/../src/views/corrections.php'; require __DIR__.'/../src/views/leave.php'; require __DIR__.'/../src/views/time_bank.php'; } ?>
<?php if($tenant && in_array($role,['company_admin','hr','employee','auditor','advisor'],true)) require __DIR__.'/../src/views/reports.php'; ?>
<?php if($tenant && ($role==='employee'||can_manage_people($role))) require __DIR__.'/../src/views/portal.php'; ?>
<?php if($tenant && ($role==='employee'||can_manage_people($role))) require __DIR__.'/../src/views/projects.php'; ?>
<?php if($tenant && $role==='company_admin') require __DIR__.'/../src/views/advisors.php'; ?>
<?php if($user['platform_admin']) { require __DIR__.'/../src/views/system-status.php'; require __DIR__.'/../src/views/resend.php'; } ?>
<?php endif; ?>
</main><?php if($role==='employee'):?><nav class="mobile-nav" aria-label="Accesos rápidos móviles"><a href="#fichaje"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Fichar</a><a href="#cuadrante"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m5 4h3m-3 3h3"/></svg>Horario</a><a href="#vacaciones"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h16M6 17l3-9h6l3 9M9 8l3-5 3 5M9 12h6"/></svg>Ausencias</a><a href="#documentos"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h9l5 5v13H5zM14 3v6h5M8 13h8m-8 4h8"/></svg>Documentos</a><button type="button" id="mobile-more" aria-label="Más opciones" aria-controls="primary-nav" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></svg>Más</button></nav><?php endif;?></div><footer>FP360 Control Laboral · Prototipo de desarrollo. No utilizar datos reales.</footer><script src="/assets/pwa.js" defer></script><script src="/assets/schedules.js" defer></script><script src="/assets/interface.js" defer></script><script src="/assets/install-apps.js" defer></script></body></html>
