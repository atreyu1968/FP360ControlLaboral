<?php $installOrigin=null;try{$installOrigin=terminal_origin();}catch(DomainException $e){} ?>
<section class="panel" id="instalar-apps">
<div class="dash-welcome"><div><p class="eyebrow">DISTRIBUCIÓN DE APLICACIONES</p><h2>Instalar aplicaciones</h2><p>Escanea el QR con la cámara del dispositivo que quieras instalar. No necesitas Google Play ni App Store.</p></div></div>
<?php if(!$installOrigin||!is_executable('/usr/bin/qrencode')):?><p class="error">Configura el origen HTTPS (FP360_PUBLIC_ORIGIN) y el generador qrencode en el servidor.</p><?php else:?>
<div class="install-app-grid">
<?php foreach([['worker','FP360 Trabajador','Teléfono móvil','/worker/install.php','worker-icon.svg','Fichajes, horarios, ausencias y documentos personales.','Escanea el QR, instala la aplicación e inicia sesión con tu cuenta de trabajador.'],['tablet','FP360 Terminal QR','Tableta del centro','/tablet/','tablet-icon.svg','Pantalla de recepción con QR de fichaje renovable.','Escanea el QR, instala la aplicación y vincula la tableta con el código de activación del centro.']] as [$app,$title,$device,$path,$icon,$desc,$steps]):?>
<article class="install-app-card">
<div class="install-app-heading"><img src="/assets/<?=h($icon)?>" width="48" height="48" alt=""><div><span class="eyebrow"><?=h($device)?></span><h3><?=h($title)?></h3></div></div>
<p><?=h($desc)?></p>
<div class="install-qr"><img src="/install-qr.php?app=<?=h($app)?>" width="220" height="220" alt="QR para instalar <?=h($title)?>" loading="lazy"></div>
<p class="install-steps"><?=h($steps)?></p>
<label class="install-url-label">Enlace de instalación<input readonly value="<?=h($installOrigin.$path)?>" aria-label="Enlace de <?=h($title)?>"></label>
<div class="install-app-actions"><a class="ui-outline" href="<?=h($path)?>" target="_blank" rel="noopener">Abrir aplicación</a><button type="button" class="install-copy" data-url="<?=h($installOrigin.$path)?>">Copiar enlace</button><a class="ui-outline" href="/install-qr.php?app=<?=h($app)?>&amp;download=1" download>Descargar QR</a></div>
<p class="install-copy-status" role="status" aria-live="polite"></p>
<?php if($app==='tablet'&&$tenant&&$role==='company_admin'):?><a href="#terminales">Vincular tabletas por centro →</a><?php endif;?>
</article><?php endforeach;?>
</div>
<p class="install-note"><strong>Importante:</strong> estos QR son enlaces permanentes de instalación, no códigos de fichaje ni credenciales de activación. La tableta debe vincularse posteriormente a su centro. No contienen datos personales.</p>
<div class="install-help-grid"><div><h3>Android</h3><p>Abre el enlace en Chrome y selecciona Instalar aplicación o Añadir a pantalla de inicio.</p></div><div><h3>iPhone / iPad</h3><p>Abre el enlace en Safari, pulsa Compartir y selecciona Añadir a pantalla de inicio.</p></div></div>
<?php endif;?>
</section>
