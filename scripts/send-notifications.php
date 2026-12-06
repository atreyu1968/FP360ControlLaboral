<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
foreach(['bootstrap','notification_mail','resend'] as $m)require __DIR__.'/../src/'.$m.'.php';
try{
    $cfg=resend_config();if(!$cfg||!$cfg['enabled'])exit(0);
    resend_unseal($cfg['encrypted_key']);
    if(!extension_loaded('curl'))throw new DomainException('Falta PHP cURL.');
    [$subject,$body]=notification_content((string)getenv('FP360_PUBLIC_ORIGIN'));
    for($i=0;$i<20;$i++){
        $cfg=resend_config();if(!$cfg||!$cfg['enabled'])break;
        $r=notification_claim();if(!$r)break;
        $id=(int)$r['id'];
        try{
            $to=notification_destination($r);
            if(!$to){notification_finish($id,'cancelled');continue;}
            $idem='fp360-notice-'.hash_hmac('sha256',$r['company_id'].':'.$r['user_id'].':'.$id.':'.$r['created_at'],resend_crypto_key());
            $result=resend_send($cfg,$to,$subject,$body,$idem);resend_queue_result($id,$result);
            if($result['state']!=='accepted')break;
            usleep(650000);
        }catch(Throwable $e){error_log('FP360 notification uncertain: '.get_class($e));break;}
    }
    echo "Cola revisada. Aceptado por Resend no implica entrega confirmada.\n";
}catch(Throwable $e){fwrite(STDERR,"No se pudo procesar la cola Resend. Revise configuración.\n");exit(1);}
