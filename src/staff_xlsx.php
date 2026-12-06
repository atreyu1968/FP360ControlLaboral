<?php
declare(strict_types=1);
// Restricted XLSX reader: no formulas, external references, macros or extraction to disk.
function staff_xml(ZipArchive $zip,string $path):DOMXPath{
    $stat=$zip->statName($path);
    if(!$stat||$stat['size']>2097152)throw new DomainException('Hoja Excel ausente o demasiado grande.');
    $raw=$zip->getFromName($path,2097152);
    if(!is_string($raw)||stripos($raw,'<!DOCTYPE')!==false||stripos($raw,'<!ENTITY')!==false)throw new DomainException('XML no admitido.');
    $doc=new DOMDocument();
    if(!@$doc->loadXML($raw,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)||$doc->doctype)throw new DomainException('XML Excel no válido.');
    $xp=new DOMXPath($doc);$xp->registerNamespace('s','http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $xp->registerNamespace('r','http://schemas.openxmlformats.org/package/2006/relationships');return $xp;
}
function staff_xlsx_csv(string $path):string{
    if(!class_exists('ZipArchive')||!class_exists('DOMDocument'))throw new DomainException('Se requieren extensiones ZIP y XML.');
    if(filesize($path)>2097152)throw new DomainException('Excel de hasta 2 MB.');
    $zip=new ZipArchive();if($zip->open($path,ZipArchive::RDONLY)!==true)throw new DomainException('Archivo XLSX no válido.');
    try{
        if($zip->numFiles>200)throw new DomainException('Demasiados elementos en el archivo.');
        $size=0;
        for($i=0;$i<$zip->numFiles;$i++){
            $st=$zip->statIndex($i);$size+=$st['size'];
            if($size>10485760||preg_match('~(?:vbaProject|externalLinks|embeddings|activeX|macrosheets)~i',$st['name']))throw new DomainException('Excel con contenido no permitido.');
        }
        $book=staff_xml($zip,'xl/workbook.xml');$sheets=$book->query('/s:workbook/s:sheets/s:sheet');
        if($sheets->length!==1)throw new DomainException('El archivo debe tener una única hoja.');
        $rid=$sheets->item(0)->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships','id');
        $rels=staff_xml($zip,'xl/_rels/workbook.xml.rels');$sheetPath=null;
        foreach($rels->query('/r:Relationships/r:Relationship') as $rel){
            if($rel->getAttribute('Id')!==$rid)continue;
            $target=$rel->getAttribute('Target');
            if($rel->getAttribute('TargetMode')==='External'||!preg_match('~^(?:/xl/|)worksheets/sheet[0-9]+[.]xml$~D',$target))throw new DomainException('Ruta de hoja no admitida.');
            $sheetPath=str_starts_with($target,'/')?substr($target,1):'xl/'.$target;
        }
        if(!$sheetPath)throw new DomainException('Hoja no encontrada.');
        $strings=[];
        if($zip->locateName('xl/sharedStrings.xml')!==false){
            $xp=staff_xml($zip,'xl/sharedStrings.xml');
            foreach($xp->query('/s:sst/s:si') as $si){
                if(count($strings)>=5000)throw new DomainException('Demasiados textos.');
                $v='';foreach($xp->query('.//s:t[not(ancestor::s:rPh)]',$si) as $t)$v.=$t->textContent;$strings[]=$v;
            }
        }
        $xp=staff_xml($zip,$sheetPath);
        if($xp->query('//s:f')->length||$xp->query('//s:mergeCell')->length)throw new DomainException('No se admiten fórmulas ni celdas combinadas.');
        $f=fopen('php://temp','w+');$n=0;
        try{
            foreach($xp->query('/s:worksheet/s:sheetData/s:row') as $row){
                $cells=array_fill(0,5,'');$seen=[];
                foreach($xp->query('s:c',$row) as $c){
                    $type=$c->getAttribute('t');$v=$xp->query('s:v',$c)->item(0)?->textContent??'';
                    if($type==='inlineStr'){$v='';foreach($xp->query('s:is//s:t[not(ancestor::s:rPh)]',$c) as $t)$v.=$t->textContent;}
                    elseif($type==='s'){if(!ctype_digit($v)||!isset($strings[(int)$v]))throw new DomainException('Texto compartido no válido.');$v=$strings[(int)$v];}
                    elseif(!in_array($type,['','n','str'],true))throw new DomainException('Tipo de celda no admitido.');
                    if($v==='')continue;
                    if(!preg_match('/^([A-E])[1-9][0-9]*$/D',$c->getAttribute('r'),$m))throw new DomainException('Solo cinco columnas A–E.');
                    $idx=ord($m[1])-65;if(isset($seen[$idx]))throw new DomainException('Celda repetida.');$seen[$idx]=true;
                    if(strlen($v)>1024)throw new DomainException('Celda demasiado larga.');$cells[$idx]=$v;
                }
                if(!$seen)continue;
                if(++$n>101)throw new DomainException('Máximo 100 empleados.');
                fputcsv($f,$cells,';','"','');
            }
            rewind($f);$csv=stream_get_contents($f);
            staff_csv($csv);return $csv;
        }finally{fclose($f);}
    }finally{$zip->close();}
}
