<?php
$scanOrigin='';try{$scanOrigin=terminal_origin();}catch(DomainException $e){}
?>
<?php if($scanOrigin):?>
<div class="qr-actions"><button type="button" class="qr-open" id="qr-open"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9V3h6m6 0h6v6m0 6v6h-6m-6 0H3v-6M8 8h3v3H8zm5 5h3v3h-3z"/></svg>Escanear QR con cámara</button></div>
<dialog class="qr-dialog" id="qr-dialog" data-origin="<?=h($scanOrigin)?>" aria-labelledby="qr-title"><div class="qr-dialog-heading"><h2 id="qr-title">Escanear QR de fichaje</h2><button type="button" data-close-qr aria-label="Cerrar lector">×</button></div><div class="qr-viewport"><video id="qr-video" autoplay muted playsinline hidden></video><span class="qr-frame" aria-hidden="true"></span></div><p id="qr-status" role="status" aria-live="polite">Enfoque el código temporal de su centro.</p><button type="button" id="qr-start">Abrir cámara</button><label class="qr-file-label">Usar fotografía del QR<input type="file" id="qr-file" accept="image/*" capture="environment"></label><p class="qr-privacy">La imagen se procesa en el dispositivo. No se envía al servidor. Solo se valida el código firmado.</p><form method="post" id="qr-capture-form"><?=csrf_field()?><input type="hidden" name="action" value="terminal_scan"><input type="hidden" name="terminal"></form></dialog>
<script src="/assets/vendor/jsQR.js" defer></script><script src="/assets/qr-camera.js" defer></script>
<?php endif;?>
