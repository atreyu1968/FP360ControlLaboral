<?php
declare(strict_types=1);
foreach(['clock','schedules','time_bank','reports','report_xlsx'] as $module)require __DIR__.'/../src/'.$module.'.php';
function eq($a,$b):void{if($a!==$b)throw new RuntimeException(var_export([$a,$b],true));}
$events=[['kind'=>'entry','recorded_at'=>'2026-01-05 22:00:00'],['kind'=>'pause','recorded_at'=>'2026-01-06 01:00:00'],['kind'=>'resume','recorded_at'=>'2026-01-06 01:30:00'],['kind'=>'exit','recorded_at'=>'2026-01-06 06:00:00']];
$days=report_daily($events,'2026-01-05','2026-01-06','Atlantic/Canary',strtotime('2026-01-07 UTC'));
eq($days[0]['work'],7200);eq($days[1]['work'],19800);eq($days[1]['pause'],1800);
eq(report_seconds(90061),'25:01:01');
eq(report_csv_cell('=SUM(A1:A2)'),"'=SUM(A1:A2)");
eq(report_csv_cell('Nombre'),'Nombre');
eq(xlsx_col(26),'AA');eq(xlsx_escape('A & B'),'A &amp; B');
$csv=report_csv([['A','B'],['=1','x;y']]);eq(str_starts_with($csv,"\xEF\xBB\xBF"),true);
if(class_exists('ZipArchive')){
    $bytes=report_xlsx(['Jornadas'=>[['Nombre'],['=1']]]);
    eq(substr($bytes,0,2),'PK');
    $tmp=tempnam(sys_get_temp_dir(),'test-xlsx');file_put_contents($tmp,$bytes);$zip=new ZipArchive();if($zip->open($tmp)!==true)throw new RuntimeException('Invalid zip');
    $sheet=$zip->getFromName('xl/worksheets/sheet1.xml');eq(str_contains($sheet,'t="inlineStr"'),true);eq(str_contains($sheet,'<f>'),false);$zip->close();unlink($tmp);
}else throw new RuntimeException('PHP zip required for export tests');
echo "Report checks passed\n";
