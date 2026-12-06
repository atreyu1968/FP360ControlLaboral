<?php
$checks=[];
$checks[]=['PHP',PHP_VERSION,version_compare(PHP_VERSION,'8.3','>=')];
$checks[]=['Conexión MariaDB','Conectada',true];
$checks[]=['Extensión PDO MySQL',extension_loaded('pdo_mysql')?'Disponible':'No disponible',extension_loaded('pdo_mysql')];
$checks[]=['Exportación XLSX',class_exists('ZipArchive')?'Disponible':'No disponible',class_exists('ZipArchive')];
$checks[]=['Procesamiento de fotografías',extension_loaded('gd')?'Disponible':'No disponible',extension_loaded('gd')];
$checks[]=['Transporte Resend · cURL',extension_loaded('curl')?'Disponible':'No disponible',extension_loaded('curl')];
$checks[]=['Generación QR',is_executable('/usr/bin/qrencode')?'Disponible':'No disponible',is_executable('/usr/bin/qrencode')];
try{portal_storage();$checks[]=['Almacén documental','Configurado',true];}catch(Throwable $e){$checks[]=['Almacén documental','No configurado',false];}
try{terminal_origin();terminal_secret();$checks[]=['Configuración terminal HTTPS','Configurada',true];}catch(Throwable $e){$checks[]=['Configuración terminal HTTPS','No configurada',false];}
try{$count=(int)query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn();$checks[]=['Migraciones registradas',(string)$count,$count>=18];}catch(Throwable $e){$checks[]=['Migraciones registradas','Sin historial',false];}
?>
<section class="panel" id="sistema"><h2>Estado del sistema</h2><p>Comprobaciones básicas de configuración · versión 0.9.7.1-dev. No sustituyen la auditoría de seguridad.</p><div class="scroll"><table><thead><tr><th>Componente</th><th>Resultado</th><th>Estado</th></tr></thead><tbody><?php foreach($checks as [$label,$value,$ok]):?><tr><td><?=h($label)?></td><td><?=h($value)?></td><td><span class="clock-status <?=$ok?'working':'paused'?>"><?=$ok?'Disponible':'Revisar'?></span></td></tr><?php endforeach;?></tbody></table></div><p>Las copias de seguridad y actualizaciones se gestionan desde la consola del servidor. No se muestran credenciales ni rutas privadas.</p></section>
