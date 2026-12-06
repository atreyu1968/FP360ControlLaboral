<?php
declare(strict_types=1);
require __DIR__.'/../src/clock.php';
require __DIR__.'/../src/schedules.php';
function eq($a,$b):void{if($a!==$b)throw new RuntimeException(var_export([$a,$b],true));}
function rejects(callable $fn):void{try{$fn();}catch(DomainException $e){return;}throw new RuntimeException('Expected rejection');}
eq(shift_spec(['mode'=>'fixed','start'=>'08:00','end'=>'15:00'])['target'],420);
eq(shift_spec(['mode'=>'fixed','start'=>'22:00','end'=>'06:00'])['end'],1800);
eq(shift_spec(['mode'=>'fixed','start'=>'22:00','end'=>'06:00'])['target'],480);
eq(shift_spec(['mode'=>'fixed','start'=>'08:00','end'=>'13:00','second_start'=>'15:00','second_end'=>'17:00'])['target'],420);
eq(shift_spec(['mode'=>'flexible','target'=>'360'])['target'],360);
eq(shift_spec(['mode'=>'off'])['target'],0);
rejects(fn()=>shift_spec(['mode'=>'fixed','start'=>'08:00','end'=>'08:00']));
rejects(fn()=>shift_spec(['mode'=>'fixed','start'=>'08:00','end'=>'13:00','second_start'=>'12:00','second_end'=>'16:00']));
rejects(fn()=>shift_spec(['mode'=>'fixed','start'=>'22:00','end'=>'06:00','second_start'=>'07:00','second_end'=>'08:00']));
rejects(fn()=>shift_spec(['mode'=>'flexible','target'=>'0']));
eq(shift_dates('2026-12-07','2026-12-13',[1,3,5]),['2026-12-07','2026-12-09','2026-12-11']);
eq(shift_week('2026-12-06'),['2026-11-30','2026-12-01','2026-12-02','2026-12-03','2026-12-04','2026-12-05','2026-12-06']);
rejects(fn()=>shift_date('2026-02-30'));
rejects(fn()=>shift_dates('2026-12-08','2026-12-07',[1]));
rejects(fn()=>shift_dates('2026-01-01','2026-12-31',[1]));
echo "15 schedule checks passed\n";
