<?php
declare(strict_types=1);
require __DIR__.'/../src/terminal.php';
function verify(bool $ok):void{if(!$ok)throw new RuntimeException('Assertion failed');}
function invalid(callable $fn):void{try{$fn();}catch(DomainException $e){return;}throw new RuntimeException('Expected rejection');}
$secret=str_repeat('a',32);$now=1796572800;$token=terminal_sign(1,2,$now+90,$secret);
verify(terminal_verify($token,$secret,$now)===['company'=>1,'workplace'=>2,'expires'=>$now+90]);
invalid(fn()=>terminal_verify($token,$secret,$now+90));
invalid(fn()=>terminal_verify('3'.substr($token,1),$secret,$now));
invalid(fn()=>terminal_verify($token,str_repeat('b',32),$now));
invalid(fn()=>terminal_verify(terminal_sign(1,2,$now+121,$secret),$secret,$now));
invalid(fn()=>terminal_verify(str_replace('.','x',$token),$secret,$now));
echo "6 terminal checks passed\n";
