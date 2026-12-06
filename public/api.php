<?php
declare(strict_types=1);
foreach(['bootstrap','projects','integration'] as $module)require __DIR__.'/../src/'.$module.'.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');
function respond(int $status,array $body):never{http_response_code($status);echo json_encode($body,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);exit;}
try{
    if($_SERVER['REQUEST_METHOD']!=='GET'){header('Allow: GET');respond(405,['error'=>'method_not_allowed']);}
    $key=integration_auth((string)($_SERVER['HTTP_AUTHORIZATION']??''));
    if(!$key){header('WWW-Authenticate: Bearer');respond(401,['error'=>'unauthorized']);}
    if(($_GET['resource']??'')!=='projects')respond(404,['error'=>'not_found']);
    $cid=(int)$key['company_id'];
    $rows=project_summary($cid);
    audit($cid,(int)$key['created_by'],'integration.read',['key_id'=>(int)$key['id'],'resource'=>'projects']);
    respond(200,['version'=>'1','projects'=>array_map(fn($p)=>['id'=>(int)$p['id'],'code'=>$p['code'],'name'=>$p['name'],'client'=>$p['client'],'budget_cents'=>(int)$p['budget_cents'],'approved_minutes'=>(int)$p['approved_minutes'],'cost_cents'=>(int)$p['cost_cents']],$rows)]);
}catch(Throwable $e){error_log('FP360 API error: '.get_class($e));respond(500,['error'=>'server_error']);}
