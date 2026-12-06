<?php
declare(strict_types=1);
function portal_member(int $cid,int $uid):array {
    $m=current_membership($uid,$cid);
    if(!$m||!in_array($m['role'],['company_admin','hr','employee'],true))throw new DomainException('Acceso al portal no autorizado.');
    return $m;
}
function portal_allowed(string $role,int $actor,int $recipient):bool {
    return can_manage_people($role)||($role==='employee'&&$actor===$recipient);
}
function portal_storage():string {
    $root=getenv('FP360_DOCUMENT_ROOT');
    $dir=is_string($root)?realpath($root):false;
    $app=realpath(__DIR__.'/..');
    if(!$dir||!is_dir($dir)||!is_writable($dir)||!$app||$dir===$app||str_starts_with($dir,$app.DIRECTORY_SEPARATOR))
        throw new DomainException('Configure un directorio documental privado fuera del repositorio.');
    $public=realpath($_SERVER['DOCUMENT_ROOT']??__DIR__.'/../public');
    if($public&&($dir===$public||str_starts_with($dir,$public.DIRECTORY_SEPARATOR)))
        throw new DomainException('El almacén no puede estar bajo el directorio web.');
    return $dir;
}
function portal_path(string $key):string {
    if(!preg_match('/^[a-f0-9]{64}$/D',$key))throw new DomainException('Identificador no válido.');
    return portal_storage().DIRECTORY_SEPARATOR.$key.'.pdf';
}
function portal_pdf_valid(string $path):bool {
    if(!is_file($path)||filesize($path)<8||filesize($path)>10485760)return false;
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
    $f=fopen($path,'rb');if(!$f)return false;
    $head=fread($f,5);fclose($f);
    return $mime==='application/pdf'&&$head==='%PDF-';
}
function portal_employee(int $cid,int $uid):void {
    if(!query("SELECT e.user_id FROM employees e JOIN memberships m ON m.company_id=e.company_id AND m.user_id=e.user_id JOIN users u ON u.id=e.user_id WHERE e.company_id=? AND e.user_id=? AND m.active=1 AND m.role='employee' AND u.active=1",[$cid,$uid])->fetch())throw new DomainException('Destinatario no autorizado.');
}
function portal_upload(int $cid,int $actor,array $data,array $file):void {
    $m=portal_member($cid,$actor);if(!can_manage_people($m['role']))throw new DomainException('Sin permisos de entrega.');
    $uid=(int)($data['employee']??0);portal_employee($cid,$uid);
    $category=$data['category']??'';if(!in_array($category,['payroll','contract','certificate','other'],true))throw new DomainException('Categoría no válida.');
    $title=checked_text($data['title']??'',180);
    $acceptance=($data['acceptance']??'')==='1';if($acceptance&&$category!=='contract')throw new DomainException('La aceptación solo se solicita para contratos.');
    $tmp=$file['tmp_name']??'';
    if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_string($tmp)||!is_uploaded_file($tmp)||!portal_pdf_valid($tmp))throw new DomainException('Seleccione un PDF válido de hasta 10 MB.');
    $key=bin2hex(random_bytes(32));$path=portal_path($key);
    $hash=hash_file('sha256',$tmp);$size=filesize($tmp);
    if($hash===false||$size===false||!move_uploaded_file($tmp,$path))throw new RuntimeException('No se pudo almacenar el documento.');
    if(!chmod($path,0600)){@unlink($path);throw new RuntimeException('No se pudo proteger el documento.');}
    try{
        db()->beginTransaction();
        query('INSERT INTO employee_documents(company_id,user_id,category,title,storage_key,sha256,byte_size,receipt_required,uploaded_by,acceptance_requested) VALUES(?,?,?,?,?,?,?,?,?,?)',[$cid,$uid,$category,$title,$key,$hash,$size,isset($data['receipt'])?1:0,$actor,$acceptance?1:0]);
        $id=(int)db()->lastInsertId();
        audit($cid,$actor,'document.delivered',['id'=>$id,'recipient'=>$uid,'sha256'=>$hash]);
        if(($data['notify']??'')==='1')notification_enqueue($cid,'document',$id,$uid);
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();@unlink($path);throw $e;}
}
function portal_document(int $cid,int $actor,int $id):array {
    $m=portal_member($cid,$actor);
    $d=query('SELECT * FROM employee_documents WHERE company_id=? AND id=?',[$cid,$id])->fetch();
    if(!$d||!portal_allowed($m['role'],$actor,(int)$d['user_id']))throw new DomainException('Documento no disponible.');
    return $d;
}
function portal_receipt(int $cid,int $uid,int $id):void {
    $m=portal_member($cid,$uid);if($m['role']!=='employee')throw new DomainException('Solo el destinatario puede confirmar.');
    $d=portal_document($cid,$uid,$id);
    if(!$d['receipt_required'])throw new DomainException('Este documento no requiere acuse.');
    $path=portal_path($d['storage_key']);
    if(!is_file($path)||!hash_equals($d['sha256'],(string)hash_file('sha256',$path)))throw new DomainException('Documento no disponible o alterado.');
    db()->beginTransaction();
    try{
        $n=query("INSERT IGNORE INTO document_receipts(company_id,user_id,document_id,sha256,statement_version) VALUES(?,?,?,?,'receipt-v1')",[$cid,$uid,$id,$d['sha256']])->rowCount();
        if($n)audit($cid,$uid,'document.received',['id'=>$id,'sha256'=>$d['sha256']]);
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function portal_message(int $cid,int $actor,array $data):void {
    $m=portal_member($cid,$actor);if(!can_manage_people($m['role']))throw new DomainException('Sin permisos de publicación.');
    $recipient=(int)($data['recipient']??0);if($recipient)portal_employee($cid,$recipient);
    $subject=checked_text($data['subject']??'',150);$body=checked_text($data['body']??'',5000);
    db()->beginTransaction();
    try{
        query('INSERT INTO portal_messages(company_id,author_id,recipient_id,subject,body) VALUES(?,?,?,?,?)',[$cid,$actor,$recipient?:null,$subject,$body]);
        $id=(int)db()->lastInsertId();
        audit($cid,$actor,'message.published',['id'=>$id,'recipient'=>$recipient?:null]);
        if(($data['notify']??'')==='1')notification_enqueue($cid,'message',$id,$recipient?:null);
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function portal_read(int $cid,int $uid,int $id):void {
    $m=portal_member($cid,$uid);if($m['role']!=='employee')throw new DomainException('Sin permisos.');
    portal_employee($cid,$uid);
    if(!query('SELECT id FROM portal_messages WHERE company_id=? AND id=? AND (recipient_id IS NULL OR recipient_id=?)',[$cid,$id,$uid])->fetch())throw new DomainException('Mensaje no disponible.');
    db()->beginTransaction();
    try{
        $n=query('INSERT IGNORE INTO portal_message_reads(company_id,user_id,message_id) VALUES(?,?,?)',[$cid,$uid,$id])->rowCount();
        if($n)audit($cid,$uid,'message.read',['id'=>$id]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
