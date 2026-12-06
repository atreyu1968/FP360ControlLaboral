<?php
declare(strict_types=1);
// Only normalized JPEG thumbnails are stored. No biometric processing.
function photo_normalize(string $raw):string{
    if(!extension_loaded('gd'))throw new DomainException('El servidor necesita la extensión PHP GD para procesar fotografías.');
    if(strlen($raw)<8||strlen($raw)>5*1024*1024)throw new DomainException('Seleccione una imagen de hasta 5 MB.');
    $info=@getimagesizefromstring($raw);
    if(!$info||!in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true))throw new DomainException('Solo se admiten imágenes JPEG, PNG y WebP.');
    [$w,$h]=$info;
    if($w<1||$h<1||$w>6000||$h>6000||$w*$h>12000000)throw new DomainException('Imagen demasiado grande (máximo 12 megapíxeles).');
    $src=@imagecreatefromstring($raw);if(!$src)throw new DomainException('No se pudo leer la imagen.');
    $scale=min(1,512/max($w,$h));$nw=max(1,(int)round($w*$scale));$nh=max(1,(int)round($h*$scale));
    $dst=imagecreatetruecolor($nw,$nh);
    if(!$dst)throw new RuntimeException('No se pudo preparar la fotografía.');
    try{
        imagefill($dst,0,0,imagecolorallocate($dst,255,255,255));
        if(!imagecopyresampled($dst,$src,0,0,0,0,$nw,$nh,$w,$h))throw new DomainException('No se pudo reducir la imagen.');
        ob_start();try{$ok=imagejpeg($dst,null,86);$jpeg=ob_get_contents();}finally{ob_end_clean();}
        if(!$ok||!is_string($jpeg)||strlen($jpeg)>524288)throw new DomainException('No se pudo generar la fotografía.');
        return $jpeg;
    }finally{imagedestroy($src);imagedestroy($dst);}
}
function photo_access(int $cid,int $actor,int $target):array{
    return profile_load($cid,$actor,$target);
}
function photo_save(int $cid,int $actor,int $target,string $raw):void{
    shift_manager($cid,$actor);photo_access($cid,$actor,$target);
    $jpeg=photo_normalize($raw);
    db()->beginTransaction();
    try{
        if(!query('SELECT user_id FROM employees WHERE company_id=? AND user_id=? FOR UPDATE',[$cid,$target])->fetch())throw new DomainException('Empleado no autorizado.');
        query('INSERT INTO employee_photos(company_id,user_id,jpeg,updated_by) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE jpeg=VALUES(jpeg),updated_by=VALUES(updated_by),updated_at=UTC_TIMESTAMP(6)',[$cid,$target,$jpeg,$actor]);
        audit($cid,$actor,'employee.photo_updated',['employee'=>$target]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function photo_upload(int $cid,int $actor,int $target,array $file):void{
    $tmp=$file['tmp_name']??'';
    if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_string($tmp)||!is_uploaded_file($tmp)||filesize($tmp)>5*1024*1024)throw new DomainException('Seleccione una fotografía de hasta 5 MB.');
    $raw=file_get_contents($tmp);
    if($raw===false)throw new DomainException('No se pudo leer la fotografía.');
    photo_save($cid,$actor,$target,$raw);
}
function photo_remove(int $cid,int $actor,int $target):void{
    shift_manager($cid,$actor);photo_access($cid,$actor,$target);
    db()->beginTransaction();
    try{
        query('SELECT user_id FROM employees WHERE company_id=? AND user_id=? FOR UPDATE',[$cid,$target]);
        if(query('DELETE FROM employee_photos WHERE company_id=? AND user_id=?',[$cid,$target])->rowCount())audit($cid,$actor,'employee.photo_removed',['employee'=>$target]);
        db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function photo_read(int $cid,int $actor,int $target):?string{
    photo_access($cid,$actor,$target);
    $r=query('SELECT jpeg FROM employee_photos WHERE company_id=? AND user_id=?',[$cid,$target])->fetch();
    return $r?$r['jpeg']:null;
}
function photo_avatar(int $cid,int $uid,string $name,bool $hasPhoto,string $size='small'):string{
    $class=$size==='large'?'employee-avatar large':'employee-avatar';
    $initials=h(profile_initials($name));
    $img=$hasPhoto?'<img src="/photo.php?company='.$cid.'&amp;id='.$uid.'" alt="" loading="'.($size==='large'?'eager':'lazy').'" decoding="async">':'';
    return '<span class="'.$class.'" aria-hidden="true"><span>'.$initials.'</span>'.$img.'</span>';
}
