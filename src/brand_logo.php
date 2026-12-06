<?php
declare(strict_types=1);
function brand_logo_exists(int $cid):bool{return (bool)query('SELECT 1 FROM company_logos WHERE company_id=?',[$cid])->fetchColumn();}
function brand_logo_read(int $cid,int $actor):?string{
    if(!current_membership($actor,$cid))throw new DomainException('Acceso restringido.');
    $r=query('SELECT jpeg FROM company_logos WHERE company_id=?',[$cid])->fetch();
    return $r?$r['jpeg']:null;
}
function brand_logo_save(int $cid,int $actor,string $raw):void{
    staff_admin($cid,$actor);$jpeg=photo_normalize($raw);
    db()->beginTransaction();
    try{
        query('INSERT INTO company_logos(company_id,jpeg,updated_by) VALUES(?,?,?) ON DUPLICATE KEY UPDATE jpeg=VALUES(jpeg),updated_by=VALUES(updated_by),updated_at=UTC_TIMESTAMP(6)',[$cid,$jpeg,$actor]);
        audit($cid,$actor,'brand.logo_updated',[]);db()->commit();
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function brand_logo_upload(int $cid,int $actor,array $file):void{
    $tmp=$file['tmp_name']??'';
    if(($file['error']??1)!==UPLOAD_ERR_OK||!is_string($tmp)||!is_uploaded_file($tmp)||filesize($tmp)>5242880)throw new DomainException('Seleccione una imagen de hasta 5 MB.');
    $raw=file_get_contents($tmp);if($raw===false)throw new DomainException('No se pudo leer el logotipo.');
    brand_logo_save($cid,$actor,$raw);
}
function brand_logo_remove(int $cid,int $actor):void{
    staff_admin($cid,$actor);db()->beginTransaction();
    try{if(query('DELETE FROM company_logos WHERE company_id=?',[$cid])->rowCount())audit($cid,$actor,'brand.logo_removed',[]);db()->commit();}
    catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function brand_mark(int $cid,array $brand):string{
    if(brand_logo_exists($cid))return '<img class="company-logo" src="/brand-logo.php?company='.$cid.'" alt="">';
    return '<span class="company-mark">'.h($brand['initials']).'</span>';
}
