<?php
declare(strict_types=1);
function terminal_secret(): string {
    $secret=getenv('FP360_TERMINAL_SECRET');
    if(!is_string($secret)||strlen($secret)<32)throw new DomainException('Terminal no configurado.');
    return $secret;
}
function terminal_origin(): string {
    $origin=rtrim((string)getenv('FP360_PUBLIC_ORIGIN'),'/');
    if(!preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]{1,5})?$~D',$origin))throw new DomainException('Configure el origen HTTPS del servicio.');
    return $origin;
}
function terminal_sign(int $cid,int $wid,int $expires,string $secret): string {
    $payload=$cid.'.'.$wid.'.'.$expires;
    return $payload.'.'.hash_hmac('sha256',$payload,$secret);
}
function terminal_verify(string $token,string $secret,int $now): array {
    if(!preg_match('/^([1-9][0-9]{0,17})\.([1-9][0-9]{0,17})\.([0-9]{10})\.([a-f0-9]{64})$/D',$token,$m))throw new DomainException('Código de terminal no válido.');
    $expires=(int)$m[3];
    if($expires<=$now||$expires>$now+120||!hash_equals(terminal_sign((int)$m[1],(int)$m[2],$expires,$secret),$token))throw new DomainException('Código caducado o no válido. Escanee de nuevo.');
    return ['company'=>(int)$m[1],'workplace'=>(int)$m[2],'expires'=>$expires];
}
function terminal_capture(string $token): void {
    $claims=terminal_verify($token,terminal_secret(),time());
    $_SESSION['terminal_token']=$token;
    $_SESSION['terminal_company']=$claims['company'];
}
function terminal_url(int $cid,int $wid): string {
    return terminal_origin().'/?terminal='.rawurlencode(terminal_sign($cid,$wid,time()+90,terminal_secret()));
}
function terminal_png(string $url): string {
    $command=['/usr/bin/qrencode','-t','PNG','-o','-','-s','6','-m','4','--',$url];
    $p=proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);
    if(!is_resource($p))throw new RuntimeException('Generador QR no disponible.');
    fclose($pipes[0]);$png=stream_get_contents($pipes[1]);fclose($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[2]);
    if(proc_close($p)!==0||!str_starts_with($png,"\x89PNG\r\n\x1a\n"))throw new RuntimeException('No se pudo generar el QR.');
    return $png;
}
