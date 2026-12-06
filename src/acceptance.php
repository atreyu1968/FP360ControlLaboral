<?php
declare(strict_types=1);
function acceptance_statement():string{return 'He leído el documento identificado en esta pantalla y manifiesto expresamente mi conformidad con su contenido. Comprendo que esta aceptación se registra separadamente del acuse de recibo.';}
function portal_accept(int $cid,int $uid,int $id,string $password):void{
    $m=portal_member($cid,$uid);if($m['role']!=='employee')throw new DomainException('Solo el destinatario puede aceptar.');
    $d=portal_document($cid,$uid,$id);
    if($d['category']!=='contract'||!$d['acceptance_requested'])throw new DomainException('Este documento no admite aceptación.');
    $u=query('SELECT email,password_hash FROM users WHERE id=? AND active=1',[$uid])->fetch();
    if(!$u||strlen($password)>72||!throttle_login($u['email'])||!password_verify($password,$u['password_hash']))throw new DomainException('No se pudo confirmar su identidad.');
    $path=portal_path($d['storage_key']);
    if(!is_file($path)||!hash_equals($d['sha256'],(string)hash_file('sha256',$path)))throw new DomainException('Documento no disponible o alterado.');
    db()->beginTransaction();
    try{
        $n=query("INSERT IGNORE INTO document_acceptances(company_id,user_id,document_id,sha256,statement_version,statement_text) VALUES(?,?,?,?,'accept-v1',?)",[$cid,$uid,$id,$d['sha256'],acceptance_statement()])->rowCount();
        if($n)audit($cid,$uid,'document.accepted',['id'=>$id,'sha256'=>$d['sha256'],'statement_version'=>'accept-v1']);
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
