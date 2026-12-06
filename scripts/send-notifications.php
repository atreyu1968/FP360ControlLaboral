<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../src/bootstrap.php';
require __DIR__.'/../src/notification_mail.php';
try{
    $from=checked_email(getenv('FP360_MAIL_FROM')?:'');
    [$subject,$body]=notification_content((string)getenv('FP360_PUBLIC_ORIGIN'));
    $headers=['From'=>$from,'Content-Type'=>'text/plain; charset=UTF-8','Auto-Submitted'=>'auto-generated'];
    // Run using flock in the documented maintenance command. Never automatically retry an ambiguous send.
    for($i=0;$i<50;$i++){
        $r=notification_claim();if(!$r)break;
        try{
            $to=notification_destination($r);
            if(!$to){notification_finish((int)$r['id'],'cancelled');continue;}
            $ok=mail($to,$subject,$body,$headers);
            notification_finish((int)$r['id'],$ok?'accepted':'failed');
        }catch(Throwable $e){notification_finish((int)$r['id'],'failed');error_log('FP360 notification error: '.get_class($e));}
    }
    echo "Cola procesada. Aceptado significa entregado al transporte local, no recepción confirmada.\n";
}catch(Throwable $e){fwrite(STDERR,"No se pudo procesar la cola. Compruebe configuracion del correo.\n");exit(1);}
