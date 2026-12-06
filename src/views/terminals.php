<?php
$terminals=query('SELECT id,name,qr_required FROM workplaces WHERE company_id=? ORDER BY name',[$tenant['id']])->fetchAll();
$configured=true;try{terminal_secret();terminal_origin();}catch(DomainException $e){$configured=false;}
?>
<section class="panel" id="terminales"><h2>Terminales de fichaje</h2><p>QR temporales por centro de trabajo. El QR no sustituye la identificación del empleado ni acredita por sí solo su ubicación física.</p>
<?php if(!$configured):?><p class="error">Configura FP360_TERMINAL_SECRET y FP360_PUBLIC_ORIGIN para activar los terminales.</p><?php endif;?>
<div class="terminal-list"><?php foreach($terminals as $w):?><div class="terminal-item"><strong><?=h($w['name'])?></strong><?php if($configured):?><a href="/terminal.php?workplace=<?=h($w['id'])?>">Abrir terminal</a><?php endif;?><?php if($role==='company_admin'):?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="terminal_policy"><input type="hidden" name="workplace" value="<?=h($w['id'])?>"><label><input type="checkbox" name="required" value="1" <?=$w['qr_required']?'checked':''?> <?=$configured||$w['qr_required']?'':'disabled'?>>Exigir QR</label><button <?=$configured||$w['qr_required']?'':'disabled'?>>Guardar</button></form><?php endif;?></div><?php endforeach;?></div></section>
