<?php
declare(strict_types=1);
require __DIR__.'/../src/clock.php';
function expect(mixed $actual,mixed $expected): void {
    if ($actual!==$expected) throw new RuntimeException(var_export([$actual,$expected],true));
}
expect(clock_next('out','entry'),'working');
expect(clock_next('working','pause'),'paused');
expect(clock_next('paused','resume'),'working');
expect(clock_next('paused','exit'),'out');
try { clock_next('out','exit'); throw new RuntimeException('Expected rejection'); } catch(DomainException $e) {}
$events=[['kind'=>'entry','recorded_at'=>'2026-12-06 08:00:00'],['kind'=>'pause','recorded_at'=>'2026-12-06 10:00:00'],['kind'=>'resume','recorded_at'=>'2026-12-06 10:15:00'],['kind'=>'exit','recorded_at'=>'2026-12-06 15:00:00']];
expect(clock_summary($events,strtotime('2026-12-06 16:00:00 UTC')),['state'=>'out','work'=>24300,'pause'=>900]);
expect(clock_summary($events,strtotime('2026-12-06 10:10:00 UTC')),['state'=>'paused','work'=>7200,'pause'=>600]);
expect(clock_summary([['kind'=>'entry','recorded_at'=>'2026-12-05 22:00:00']],strtotime('2026-12-06 02:00:00 UTC'),strtotime('2026-12-06 00:00:00 UTC')),['state'=>'working','work'=>7200,'pause'=>0]);
expect(clock_duration(24300),'06:45');
echo "8 checks passed\n";
