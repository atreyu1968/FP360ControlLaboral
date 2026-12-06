<?php
declare(strict_types=1);
require __DIR__.'/../src/clock.php';
require __DIR__.'/../src/schedules.php';
require __DIR__.'/../src/time_bank.php';
function eq($a,$b):void{if($a!==$b)throw new RuntimeException(var_export([$a,$b],true));}
$fixed=['mode'=>'fixed','start_min'=>480,'end_min'=>900,'second_start_min'=>null,'second_end_min'=>null,'target_min'=>420];
$night=['mode'=>'fixed','start_min'=>1320,'end_min'=>1800,'second_start_min'=>null,'second_end_min'=>null,'target_min'=>480];
$off=['mode'=>'off','target_min'=>0];
eq(bank_nominal($night,$off),120);
eq(bank_nominal($off,$night),360);
eq(bank_nominal($fixed,$night),780);
eq(bank_nominal(null,$night),null);
$history=[['kind'=>'entry','recorded_at'=>'2026-01-05 08:00:00'],['kind'=>'exit','recorded_at'=>'2026-01-05 16:00:00']];
$now=strtotime('2026-01-06 09:00 UTC');
eq(bank_day($history,'2026-01-05','Atlantic/Canary',$fixed,$off,false,$now)['delta'],60);
eq(bank_day($history,'2026-01-05','Atlantic/Canary',$fixed,$off,true,$now)['delta'],null);
eq(bank_day($history,'2026-01-05','Atlantic/Canary',$fixed,$off,false,$now,true)['delta'],null);
eq(bank_day($history,'2026-01-05','Atlantic/Canary',$fixed,null,false,$now)['delta'],null);
eq(bank_day([],'2026-03-29','Atlantic/Canary',$off,$off,false,strtotime('2026-03-30 UTC'))['delta'],null);
$rows=[['id'=>1,'kind'=>'credit','minutes'=>60,'work_date'=>'2026-01-05'],['id'=>2,'kind'=>'paid','minutes'=>15,'work_date'=>'2026-01-05'],['id'=>3,'kind'=>'compensation','minutes'=>20,'work_date'=>'2026-01-06'],['id'=>4,'kind'=>'reversal','minutes'=>15,'source_id'=>2,'effect'=>0,'work_date'=>'2026-01-06']];
eq(bank_totals($rows),['balance'=>40,'allocated'=>['2026-01-05'=>60]]);
eq(bank_signed(-75),'−01:15');
echo "11 time bank checks passed\n";
