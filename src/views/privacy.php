<?php
$notice=privacy_read((int)$tenant['id'],(int)$user['id']);
$isPrivacyAdmin=$role==='company_admin';
?>
<section class="panel" id="privacidad">
<div class="dash-welcome"><div><p class="eyebrow">CUMPLIMIENTO NORMATIVO</p><h2>Protección de datos</h2><p>Información sobre el tratamiento de datos personales en esta empresa.</p></div></div>
<?php if($notice):?><p><strong>Versión <?=h($notice['version'])?></strong> · Publicada <?=h($notice['published_at'])?> UTC</p>
<dl class="privacy-notice"><?php foreach(privacy_fields() as $key=>$label):if(trim((string)$notice[$key])==='')continue;?><dt><?=h($label)?></dt><dd><?=nl2br(h($notice[$key]))?></dd><?php endforeach;?></dl>
<?php if(!$isPrivacyAdmin):$seen=query('SELECT acknowledged_at FROM privacy_receipts WHERE company_id=? AND version=? AND user_id=?',[$tenant['id'],$notice['version'],$user['id']])->fetchColumn();?>
<?php if($seen):?><p class="staff-notice">Información recibida el <?=h($seen)?> UTC.</p><?php else:?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="privacy_ack"><input type="hidden" name="version" value="<?=h($notice['version'])?>"><button>Confirmar recepción de la información</button></form><?php endif;?>
<p>La confirmación acredita únicamente la recepción del aviso. No es un consentimiento ni condiciona el registro de jornada o el ejercicio de tus derechos.</p>
<?php endif;?>
<?php else:?><p class="error">La empresa todavía no ha publicado su información de privacidad. Solicítala al responsable de tu empresa. Puedes seguir registrando tu jornada.</p><?php endif;?>
<?php if($isPrivacyAdmin):?>
<h3>Publicar una nueva versión</h3><p>Completa todos los apartados de acuerdo con los tratamientos reales de tu empresa. No publiques datos de trabajadores en este aviso. Las versiones anteriores se conservan. La publicación no acredita por sí sola el cumplimiento del RGPD.</p>
<form method="post" class="formgrid"><?=csrf_field()?><input type="hidden" name="action" value="privacy_publish">
<?php foreach(privacy_fields() as $key=>$label):?><label class="wide"><?=h($label)?><?php if(in_array($key,['controller','contact'],true)):?><input name="<?=h($key)?>" required maxlength="<?=$key==='controller'?180:254?>" value="<?=h($notice[$key]??'')?>"><?php else:?><textarea name="<?=h($key)?>" rows="4" maxlength="8000" <?=$key==='location_info'?'':'required'?>><?=h($notice[$key]??'')?></textarea><?php endif;?></label><?php endforeach;?>
<p class="wide">En el apartado de geolocalización, deja el campo vacío si no se utiliza. No habilites la recogida de ubicación sin haber informado previamente a trabajadores y representantes cuando proceda y evaluado la necesidad y proporcionalidad.</p>
<label class="wide check-inline"><input type="checkbox" name="confirm" value="1" required> Confirmo que el contenido ha sido revisado para los tratamientos de esta empresa.</label><button>Publicar nueva versión</button></form>
<?php $versions=query('SELECT version,published_at FROM privacy_notices WHERE company_id=? ORDER BY version DESC',[$tenant['id']])->fetchAll();if($versions):?>
<h3>Histórico de versiones</h3><div class="scroll"><table><thead><tr><th>Versión</th><th>Publicación UTC</th><th>Recepciones</th><th>Consulta</th></tr></thead><tbody><?php foreach($versions as $v):?><tr><td><?=h($v['version'])?></td><td><?=h($v['published_at'])?></td><td><?=h((int)query('SELECT COUNT(*) FROM privacy_receipts WHERE company_id=? AND version=?',[$tenant['id'],$v['version']])->fetchColumn())?></td><td><a href="/privacy-version.php?version=<?=h($v['version'])?>">Ver aviso</a></td></tr><?php endforeach;?></tbody></table></div><?php endif;?>
<?php endif;?>
</section>
