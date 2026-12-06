<?php
declare(strict_types=1);
require __DIR__.'/../src/schedules.php';
require __DIR__.'/../src/leave.php';
function eq($a,$b):void{if($a!==$b)throw new RuntimeException(var_export([$a,$b],true));}
function rejects(callable $fn):void{try{$fn();}catch(DomainException $e){return;}throw new RuntimeException('Expected rejection');}
eq(leave_days('2026-12-07','2026-12-07'),1);
eq(leave_days('2026-12-07','2026-12-13'),7);
eq(leave_days('2028-02-28','2028-03-01'),3);
eq(leave_days('2028-01-01','2028-12-31'),366);
rejects(fn()=>leave_days('2026-12-31','2027-01-01'));
rejects(fn()=>leave_days('2026-12-08','2026-12-07'));
rejects(fn()=>leave_days('2026-02-30','2026-03-01'));
rejects(fn()=>leave_dates('2026-01-01','2027-01-03'));
echo "8 leave checks passed\n";
