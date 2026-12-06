<?php
declare(strict_types=1);
require __DIR__.'/../src/projects.php';
require __DIR__.'/../src/integration.php';
function eq($a,$b):void{if($a!==$b)throw new RuntimeException(var_export([$a,$b],true));}
function rejects(callable $fn):void{try{$fn();}catch(DomainException $e){return;}throw new RuntimeException('Expected rejection');}
eq(project_money('18,50'),1850);
eq(project_money('18.5'),1850);
eq(project_money('0'),0);
rejects(fn()=>project_money('-1'));
rejects(fn()=>project_money('1.234'));
eq(project_cost(90,1850),2775);
eq(project_cost(1,100),2);
project_validate_allocation(420,240,180);
rejects(fn()=>project_validate_allocation(420,240,181));
rejects(fn()=>project_validate_allocation(420,0,0));
$token='fp360_'.str_repeat('a',64);
eq(integration_token('Bearer '.$token),$token);
eq(integration_token('Bearer '.$token.'x'),null);
eq(integration_token($token),null);
echo "13 project and API checks passed\n";
