<?php
declare(strict_types=1);
// Queue generic notifications only. No documents, payroll data, subject of circular or credentials leave the portal.
function notification_enqueue(int $cid,string $kind,int $id,?int $recipient):void{
    if(!in_array($kind,['document','message'],true)||$id<1)throw new DomainException('Aviso no válido.');
    $sql="INSERT IGNORE INTO notification_mail(company_id,user_id,kind,item_id) SELECT e.company_id,e.user_id,?,? FROM employees e JOIN memberships m ON m.company_id=e.company_id AND m.user_id=e.user_id JOIN users u ON u.id=e.user_id WHERE e.company_id=? AND m.active=1 AND m.role='employee' AND u.active=1";
    $params=[$kind,$id,$cid];if($recipient!==null){$sql.=' AND e.user_id=?';$params[]=$recipient;}
    query($sql,$params);
}
function notification_content(string $origin):array{
    if(!preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]{1,5})?$~D',$origin))throw new DomainException('Configure el origen HTTPS.');
    return ['Nuevo aviso en su portal laboral',"Tiene una nueva comunicacion disponible en su portal laboral.\nAcceda con su cuenta habitual: ".$origin."/\n\nNo responda a este correo. No incluye documentos ni credenciales."];
}
function notification_claim():?array{
    db()->beginTransaction();
    try{
        $r=query("SELECT id,company_id,user_id,created_at FROM notification_mail WHERE state='pending' ORDER BY id LIMIT 1 FOR UPDATE")->fetch();
        if(!$r){db()->commit();return null;}
        query("UPDATE notification_mail SET state='sending',attempted_at=UTC_TIMESTAMP(6) WHERE id=?",[$r['id']]);db()->commit();return $r;
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function notification_destination(array $r):?string{
    $u=query("SELECT u.email FROM users u JOIN memberships m ON m.user_id=u.id JOIN companies c ON c.id=m.company_id WHERE u.id=? AND c.id=? AND m.role='employee' AND m.active=1 AND u.active=1 AND c.active=1",[$r['user_id'],$r['company_id']])->fetch();
    return $u&&current_membership((int)$r['user_id'],(int)$r['company_id'])?checked_email($u['email']):null;
}
function notification_finish(int $id,string $state):void{
    if(!in_array($state,['accepted','failed','cancelled'],true))throw new DomainException('Estado no válido.');
    query("UPDATE notification_mail SET state=? WHERE id=? AND state='sending'",[$state,$id]);
}
