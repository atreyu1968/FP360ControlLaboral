<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
require __DIR__.'/../src/portal.php';
function check(bool $ok):void{if(!$ok)throw new RuntimeException('Assertion failed');}
check(portal_allowed('company_admin',1,2));
check(portal_allowed('hr',1,2));
check(portal_allowed('employee',2,2));
check(!portal_allowed('employee',1,2));
check(!portal_allowed('auditor',2,2));
check(!portal_allowed('unknown',2,2));
$tmp=tempnam(sys_get_temp_dir(),'fp360-test');
try{
 file_put_contents($tmp,"%PDF-1.4\n%%EOF\n");check(portal_pdf_valid($tmp));
 file_put_contents($tmp,"not a pdf document");check(!portal_pdf_valid($tmp));
 file_put_contents($tmp,"%PDF");check(!portal_pdf_valid($tmp));
}finally{unlink($tmp);}
try{portal_path('../private');throw new RuntimeException('Expected rejection');}catch(DomainException $e){}
echo "10 portal checks passed\n";
