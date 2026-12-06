<?php
declare(strict_types=1);
// Only against a disposable, empty database explicitly named fp360_ci.
foreach(['bootstrap','clock','corrections','terminal','schedules','leave','time_bank','reports','portal','projects','integration','employee_profile','analytics','planning'] as $m)require __DIR__.'/../src/'.$m.'.php';
if(getenv('FP360_CI')!=='1'||db()->query('SELECT DATABASE()')->fetchColumn()!=='fp360_ci')throw new RuntimeException('Disposable CI database required');
function check(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
function reject(callable $fn,string $label):void{try{$fn();}catch(DomainException $e){echo "OK: $label\n";return;}throw new RuntimeException($label);}
function newuser(string $email):int{query('INSERT INTO users(email,name,password_hash) VALUES(?,?,?)',[$email,$email,hash_password('Fictitious-CI-only-123!')]);return (int)db()->lastInsertId();}
function newcompany(string $name):int{query('INSERT INTO companies(name) VALUES(?)',[$name]);return (int)db()->lastInsertId();}
function employee(int $cid,int $uid):void{query("INSERT INTO memberships(company_id,user_id,role) VALUES(?,?,'employee')",[$cid,$uid]);query('INSERT INTO employees(company_id,user_id,employee_code) VALUES(?,?,?)',[$cid,$uid,'E'.$uid]);}
$c1=newcompany('Demo A');$c2=newcompany('Demo B');$admin=newuser('manager@example.invalid');$u1=newuser('one@example.invalid');$u2=newuser('two@example.invalid');
query("INSERT INTO memberships(company_id,user_id,role) VALUES(?,?,'company_admin')",[$c1,$admin]);employee($c1,$u1);employee($c2,$u2);
check(current_membership($u1,$c2)===null,'tenant isolation');
$r=bin2hex(random_bytes(16));clock_record($c1,$u1,'entry',$r);clock_record($c1,$u1,'entry',$r);
check((int)query('SELECT COUNT(*) FROM clock_events WHERE company_id=?',[$c1])->fetchColumn()===1,'idempotent clock');
reject(fn()=>clock_record($c1,$u1,'entry',bin2hex(random_bytes(16))),'invalid sequence');
reject(fn()=>clock_record($c1,$u2,'entry',bin2hex(random_bytes(16))),'foreign employee denied');
clock_record($c1,$u1,'exit',bin2hex(random_bytes(16)));
check(count(effective_history($c1,$u1))===2,'effective history');
$year=(int)date('Y')+1;$date=$year.'-02-01';$end=$year.'-02-03';
leave_allowance($c1,$admin,['employee'=>$u1,'year'=>(string)$year,'days'=>'10']);
leave_request($c1,$u1,['kind'=>'vacation','start'=>$date,'end'=>$end]);
$id=(int)query('SELECT id FROM leave_requests WHERE company_id=?',[$c1])->fetchColumn();
reject(fn()=>leave_request($c1,$u1,['kind'=>'vacation','start'=>$date,'end'=>$end]),'overlap rejected');
leave_decide($c1,$admin,$id,'approved','Fictitious test');
check(leave_balance($c1,$u1,$year)['remaining']===7,'vacation balance');
project_create($c1,$admin,['name'=>'Demo project','code'=>'P1','budget'=>'100']);
$p=(int)query('SELECT id FROM work_projects WHERE company_id=?',[$c1])->fetchColumn();
project_assign($c1,$admin,['employee'=>$u1,'project'=>$p,'rate'=>'18,50']);
reject(fn()=>project_assign($c1,$admin,['employee'=>$u2,'project'=>$p,'rate'=>'18,50']),'foreign project assignment denied');
$key=integration_issue($c1,$admin,['name'=>'CI','days'=>'1']);
check((int)integration_auth('Bearer '.$key)['company_id']===$c1,'API tenant binding');
$keyid=(int)query('SELECT id FROM integration_keys WHERE company_id=?',[$c1])->fetchColumn();
integration_revoke($c1,$admin,$keyid);check(integration_auth('Bearer '.$key)===null,'API revocation');
portal_message($c1,$admin,['recipient'=>$u1,'subject'=>'Demo','body'=>'Fictitious']);
$mid=(int)query('SELECT id FROM portal_messages WHERE company_id=?',[$c1])->fetchColumn();
portal_read($c1,$u1,$mid);portal_read($c1,$u1,$mid);
check((int)query('SELECT COUNT(*) FROM portal_message_reads')->fetchColumn()===1,'idempotent message read');
$today=(new DateTimeImmutable('today',new DateTimeZone('Atlantic/Canary')))->format('Y-m-d');
$report=report_build($c1,$u1,$today,$today);check(count($report['people'])===1,'employee report');
reject(fn()=>report_build($c1,$u1,$today,$today,$u2),'foreign report denied');
check(profile_load($c1,$admin,$u1)['employee_code']==='E'.$u1,'manager profile access');
check((int)profile_load($c1,$u1,$u1)['user_id']===$u1,'own profile access');
reject(fn()=>profile_load($c1,$admin,$u2),'foreign tenant profile denied');
reject(fn()=>profile_load($c1,$u1,$u2),'other employee profile denied');
check(count(profile_notifications($c1,$admin,'company_admin'))===4,'manager notification groups');
check(count(profile_notifications($c1,$u1,'employee'))===4,'employee notification groups');
check(profile_initials('Ángela Pérez')==='ÁP','Unicode initials');
check(profile_tab('invalid')==='general','invalid tab fallback');
$statMonth=(new DateTimeImmutable('now',new DateTimeZone('Atlantic/Canary')))->format('Y-m');
$stats=analytics_build($c1,$admin,$statMonth);
check($stats['staff']===1,'analytics active company');
check(array_sum($stats['presence'])===1,'analytics presence partition');
check(analytics_build($c1,$admin,$statMonth,0,'Not assigned')['staff']===0,'analytics department filter');
reject(fn()=>analytics_build($c1,$u1,$statMonth),'employee analytics denied');
reject(fn()=>analytics_build($c2,$admin,$statMonth),'foreign analytics denied');
$future=shift_date($today)->modify('+7 days')->format('Y-m-d');$futureEnd=shift_date($future)->modify('+6 days')->format('Y-m-d');
shift_create($c1,$admin,['name'=>'CI Morning','mode'=>'fixed','start'=>'08:00','end'=>'15:00']);
shift_create($c1,$admin,['name'=>'CI Rest','mode'=>'off']);
$morning=(int)query("SELECT id FROM shift_templates WHERE company_id=? AND name='CI Morning'",[$c1])->fetchColumn();
$rest=(int)query("SELECT id FROM shift_templates WHERE company_id=? AND name='CI Rest'",[$c1])->fetchColumn();
$rot=['from'=>$future,'to'=>$futureEnd,'pattern'=>"$morning,$rest",'employees'=>[$u1]];
check(rotation_apply($c1,$admin,$rot,$today)===7,'rotation persisted');
check(rotation_apply($c1,$admin,$rot,$today)===0,'rotation replay no changes');
reject(fn()=>rotation_apply($c1,$admin,array_replace($rot,['pattern'=>(string)$rest]),$today),'rotation requires overwrite');
reject(fn()=>rotation_apply($c1,$admin,array_replace($rot,['employees'=>[$u2]]),$today),'foreign rotation denied');
$cal=annual_calendar($c1,$u1,$u1,(int)substr($future,0,4));check($cal['days'][$future]['shift']['name']==='CI Morning','annual calendar assigned shift');
reject(fn()=>annual_calendar($c1,$u1,$u2,(int)substr($future,0,4)),'foreign annual calendar denied');
profile_update_professional($c1,$admin,$u1,['code'=>'CI-EDIT','department'=>'Contabilidad','workplace'=>0]);
check(profile_load($c1,$admin,$u1)['employee_code']==='CI-EDIT','professional details saved');
reject(fn()=>profile_update_professional($c1,$u1,$u1,['code'=>'NO','department'=>'','workplace'=>0]),'employee edit denied');
reject(fn()=>profile_update_professional($c1,$admin,$u2,['code'=>'NO','department'=>'','workplace'=>0]),'foreign employee edit denied');
check(rotation_dates('2028-02-28','2028-03-01',[1,2])===['2028-02-28'=>1,'2028-02-29'=>2,'2028-03-01'=>1],'leap year rotation');
check(rotation_conflict(['mode'=>'fixed','end_min'=>1800],['mode'=>'fixed','start_min'=>300]),'night overlap detected');
check(!rotation_conflict(['mode'=>'fixed','end_min'=>1800],['mode'=>'fixed','start_min'=>480]),'night nonoverlap');
echo "MariaDB integration checks completed\n";
