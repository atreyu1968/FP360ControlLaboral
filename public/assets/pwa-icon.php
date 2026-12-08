<?php
declare(strict_types=1);
// Public icons: only two known apps and three bounded sizes.
$app=$_GET['app']??'';$size=(int)($_GET['size']??0);
if(!in_array($app,['worker','tablet'],true)||!in_array($size,[180,192,512],true)){http_response_code(404);exit;}
if(!extension_loaded('gd')){http_response_code(503);exit;}
$im=imagecreatetruecolor($size,$size);$bg=$app==='worker'?imagecolorallocate($im,23,110,104):imagecolorallocate($im,18,43,67);$white=imagecolorallocate($im,255,255,255);
imagefill($im,0,0,$bg);$q=fn(float $x):int=>(int)round($x*$size/512);imagesetthickness($im,max(2,$q(22)));
if($app==='worker'){
    imageellipse($im,$q(256),$q(256),$q(302),$q(302),$white);
    imageline($im,$q(256),$q(155),$q(256),$q(256),$white);imageline($im,$q(256),$q(256),$q(326),$q(300),$white);
    imagefilledellipse($im,$q(256),$q(256),$q(26),$q(26),$white);
}else{
    foreach([[92,92,180,92],[92,92,92,180],[420,92,332,92],[420,92,420,180],[92,420,180,420],[92,420,92,332],[420,420,332,420],[420,420,420,332]] as [$x,$y,$a,$b])imageline($im,$q($x),$q($y),$q($a),$q($b),$white);
    foreach([[151,151],[293,151],[151,293],[293,293]] as [$x,$y])imagerectangle($im,$q($x),$q($y),$q($x+68),$q($y+68),$white);
}
header('Content-Type: image/png');header('Cache-Control: public, max-age=86400');header('X-Content-Type-Options: nosniff');imagepng($im);imagedestroy($im);
