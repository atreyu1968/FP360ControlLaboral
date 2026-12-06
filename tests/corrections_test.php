<?php
declare(strict_types=1);
require __DIR__.'/../src/clock.php';
require __DIR__.'/../src/corrections.php';
function check(bool $ok):void{if(!$ok)throw new RuntimeException('Assertion failed');}
function rejected(callable $fn):void{try{$fn();}catch(DomainException $e){return;}throw new RuntimeException('Expected rejection');}
$original=[['id'=>1,'kind'=>'entry','recorded_at'=>'2026-01-05 08:00:00.000000'],['id'=>2,'kind'=>'exit','recorded_at'=>'2026-01-05 15:00:00.000000']];
$replace=['id'=>1,'operation'=>'replace','target_id'=>2,'proposed_kind'=>'exit','proposed_at'=>'2026-01-05 14:30:00.000000'];
$effective=correction_apply($original,[$replace]);
check(count($effective)===2);
check($effective[1]['source']==='correction');
check($original[1]['recorded_at']==='2026-01-05 15:00:00.000000');
check(clock_summary($effective,strtotime('2026-01-05 16:00 UTC'))['work']===23400);
rejected(fn()=>correction_apply($original,[$replace,$replace]));
rejected(fn()=>correction_apply($original,[['id'=>2,'operation'=>'insert','target_id'=>null,'proposed_kind'=>'entry','proposed_at'=>'2026-01-05 09:00:00.000000']]));
check(correction_timestamp('2026-01-05T08:00','Atlantic/Canary')==='2026-01-05 08:00:00.000000');
rejected(fn()=>correction_timestamp('2026-03-29T01:30','Atlantic/Canary'));
rejected(fn()=>correction_timestamp('2026-10-25T01:30','Atlantic/Canary'));
echo "9 checks passed\n";
