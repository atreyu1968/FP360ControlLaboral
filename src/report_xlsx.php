<?php
declare(strict_types=1);
function xlsx_escape(mixed $v):string {
    $s=preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u','',(string)$v)??'';
    return htmlspecialchars($s,ENT_XML1|ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
}
function xlsx_col(int $n):string {
    $s='';do{$s=chr(65+$n%26).$s;$n=intdiv($n,26)-1;}while($n>=0);return $s;
}
function report_xlsx(array $sheets):string {
    if(!class_exists('ZipArchive'))throw new DomainException('La extensión PHP zip no está instalada.');
    $tmp=tempnam(sys_get_temp_dir(),'fp360-');
    if($tmp===false)throw new RuntimeException('No se pudo crear archivo temporal.');
    $zip=new ZipArchive();$opened=false;
    try{
        if($zip->open($tmp,ZipArchive::OVERWRITE)!==true)throw new RuntimeException('No se pudo abrir XLSX.');
        $opened=true;
        $ns='http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel='http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $pkg='http://schemas.openxmlformats.org/package/2006/relationships';
        $types='<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $workbook='<workbook xmlns="'.$ns.'" xmlns:r="'.$rel.'"><sheets>';
        $rels='<Relationships xmlns="'.$pkg.'">';$i=0;
        foreach($sheets as $name=>$rows){
            $i++;$types.='<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbook.='<sheet name="'.xlsx_escape($name).'" sheetId="'.$i.'" r:id="rId'.$i.'"/>';
            $rels.='<Relationship Id="rId'.$i.'" Type="'.$rel.'/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
            $xml='<worksheet xmlns="'.$ns.'"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><sheetData>';
            foreach($rows as $j=>$row){$n=$j+1;$xml.='<row r="'.$n.'">';foreach($row as $k=>$v)$xml.='<c r="'.xlsx_col($k).$n.'" t="inlineStr"><is><t xml:space="preserve">'.xlsx_escape($v).'</t></is></c>';$xml.='</row>';}
            $xml.='</sheetData></worksheet>';
            if(!$zip->addFromString('xl/worksheets/sheet'.$i.'.xml',$xml))throw new RuntimeException('Error XLSX.');
        }
        $zip->addFromString('[Content_Types].xml',$types.'</Types>');
        $zip->addFromString('_rels/.rels','<Relationships xmlns="'.$pkg.'"><Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml',$workbook.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels',$rels.'</Relationships>');
        if(!$zip->close())throw new RuntimeException('No se pudo finalizar XLSX.');
        $opened=false;$data=file_get_contents($tmp);
        if($data===false)throw new RuntimeException('Error leyendo XLSX.');
        return $data;
    }finally{if($opened)$zip->close();@unlink($tmp);}
}
