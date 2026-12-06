<?php
declare(strict_types=1);
function resend_admin(int $actor):array {
    $u=query('SELECT id,email FROM users WHERE id=? AND active=1 AND platform_admin=1',[$actor])->fetch();
    if(!$u)throw new DomainException('Solo el administrador de la plataforma puede configurar Resend.');
    return $u;
}
function resend_crypto_key():string {
    $secret=getenv('FP360_TERMINAL_SECRET');
    if(!is_string($secret)||strlen($secret)<32)throw new DomainException('Falta el secreto de cifrado del servidor.');
    return hash_hmac('sha256','fp360/resend/key/v1',$secret,true);
}
function resend_seal(string $key):string {
    if(!preg_match('/^re_[A-Za-z0-9_-]{8,250}$/D',$key))throw new DomainException('Clave API de Resend no válida.');
    $iv=random_bytes(12);$tag='';
    $cipher=openssl_encrypt($key,'aes-256-gcm',resend_crypto_key(),OPENSSL_RAW_DATA,$iv,$tag,'fp360-resend-v1',16);
    if($cipher===false)throw new RuntimeException('No se pudo cifrar la clave.');
    return base64_encode($iv.$tag.$cipher);
}
function resend_unseal(string $value):string {
    $bin=base64_decode($value,true);
    if($bin===false||strlen($bin)<29)throw new DomainException('Clave almacenada no válida.');
    $key=openssl_decrypt(substr($bin,28),'aes-256-gcm',resend_crypto_key(),OPENSSL_RAW_DATA,substr($bin,0,12),substr($bin,12,16),'fp360-resend-v1');
    if($key===false)throw new DomainException('No se pudo recuperar la clave. Vuelva a configurarla.');
    return $key;
}
function resend_sender(string $name,string $email):string {
    $name=checked_text($name,100);$email=checked_email($email);
    if(preg_match('/[\x00-\x1f\x7f<>]/u',$name))throw new DomainException('Nombre de remitente no válido.');
    return $name.' <'.$email.'>';
}
function resend_config():?array {
    return query('SELECT sender_email,sender_name,encrypted_key,enabled,last_test_at FROM resend_settings WHERE id=1')->fetch()?:null;
}
function resend_save(int $actor,array $data):void {
    resend_admin($actor);
    $name=checked_text($data['sender_name']??'',100);$email=checked_email($data['sender_email']??'');resend_sender($name,$email);
    $key=$data['api_key']??'';if(!is_string($key))throw new DomainException('Clave inválida.');
    $enabled=($data['enabled']??'')==='1';
    db()->beginTransaction();
    try{
        $old=query('SELECT encrypted_key FROM resend_settings WHERE id=1 FOR UPDATE')->fetch();
        $sealed=$key!==''?resend_seal(trim($key)):($old['encrypted_key']??'');
        if($sealed==='')throw new DomainException('Introduzca la clave API.');
        resend_unseal($sealed);
        query('INSERT INTO resend_settings(id,sender_email,sender_name,encrypted_key,enabled,updated_by) VALUES(1,?,?,?,?,?) ON DUPLICATE KEY UPDATE sender_email=VALUES(sender_email),sender_name=VALUES(sender_name),encrypted_key=VALUES(encrypted_key),enabled=VALUES(enabled),updated_by=VALUES(updated_by),updated_at=UTC_TIMESTAMP(6)',[$email,$name,$sealed,$enabled?1:0,$actor]);
        audit(null,$actor,'resend.configured',['enabled'=>$enabled]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function resend_disable(int $actor):void {
    resend_admin($actor);db()->beginTransaction();
    try{query('UPDATE resend_settings SET enabled=0 WHERE id=1');audit(null,$actor,'resend.disabled',[]);db()->commit();}
    catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function resend_result(int $status,string $body):array {
    $json=json_decode($body,true);
    $id=is_array($json)&&is_string($json['id']??null)&&preg_match('/^[a-zA-Z0-9_-]{1,100}$/D',$json['id'])?$json['id']:null;
    if($status>=200&&$status<300&&$id)return ['state'=>'accepted','status'=>$status,'id'=>$id];
    // An ambiguous outcome stays sending for manual investigation. No automatic replay.
    return ['state'=>$status>=400&&$status<500&&$status!==408&&$status!==409&&$status!==429?'failed':'sending','status'=>$status?:null,'id'=>null];
}
function resend_send(array $cfg,string $to,string $subject,string $body,string $idempotency):array {
    if(!extension_loaded('curl'))throw new DomainException('Falta PHP cURL.');
    $key=resend_unseal($cfg['encrypted_key']);
    $payload=json_encode(['from'=>resend_sender($cfg['sender_name'],$cfg['sender_email']),'to'=>[checked_email($to)],'subject'=>$subject,'text'=>$body],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    $ch=curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'Content-Type: application/json','Idempotency-Key: '.$idempotency],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
    try{$body=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);return resend_result($status,is_string($body)?$body:'');}
    finally{curl_close($ch);}
}
function resend_test(int $actor):array {
    $u=resend_admin($actor);
    db()->beginTransaction();
    try{
        $cfg=query('SELECT *,TIMESTAMPDIFF(SECOND,last_test_at,UTC_TIMESTAMP()) AS age FROM resend_settings WHERE id=1 FOR UPDATE')->fetch();
        if(!$cfg)throw new DomainException('Guarde primero la configuración.');
        if($cfg['age']!==null&&(int)$cfg['age']<60)throw new DomainException('Espere un minuto entre pruebas.');
        query('UPDATE resend_settings SET last_test_at=UTC_TIMESTAMP(6) WHERE id=1');db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
    $result=resend_send($cfg,$u['email'],'FP360 · Prueba de correo','Mensaje de prueba solicitado desde el panel de administración de FP360.','fp360-test-'.bin2hex(random_bytes(16)));
    audit(null,$actor,'resend.test',['state'=>$result['state'],'http'=>$result['status']]);return $result;
}
function resend_queue_result(int $id,array $result):void{
    if(!in_array($result['state'],['accepted','failed','sending'],true))throw new DomainException('Estado no válido.');
    query("UPDATE notification_mail SET state=?,provider_id=?,provider_status=? WHERE id=? AND state='sending'",[$result['state'],$result['id'],$result['status'],$id]);
}
