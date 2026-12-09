<?php
require_once __DIR__.'/bootstrap.php';
begin_session();
$worker=current_user();
$workerCid=$worker&&!$worker['platform_admin']?account_company((int)$worker['id']):null;
$workerMembership=$workerCid?current_membership((int)$worker['id'],$workerCid):null;
if(!$workerMembership||$workerMembership['role']!=='employee'){http_response_code(403);exit('Acceso exclusivo del trabajador.');}
$_SESSION['company']=$workerCid;
