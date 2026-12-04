<?php
session_start(); require_once __DIR__.'/config/db.php'; require_once __DIR__.'/includes/security.php';
if(empty($_SESSION['uid'])){header('Location: sistema.php');exit;}
$db=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function fmtDur($seg){$seg=max(0,(int)$seg);$h=floor($seg/3600);$m=floor(($seg%3600)/60);$s=$seg%60;return $h>0?$h.' h '.$m.' min':($m>0?$m.' min '.$s.' s':$s.' s');}
touch_session($db); require_module($db,'flujos');
$rows=$db->query("SELECT a.id_ajuste,a.numero_ajuste,a.fecha_ajuste,a.fecha_aprobacion,a.observaciones,a.cantidad_enviada,
  s.nombre sede,p.codigo_interno,p.categoria,p.nombre_comercial insumo,d.cantidad_sistema,d.cantidad_fisica,
  CONCAT(ur.nombre,' ',ur.apellido) solicitante,CONCAT(ua.nombre,' ',ua.apellido) aprobador
  FROM ajustes_inventario a
  JOIN ajustes_inventario_detalle d USING(id_ajuste)
  JOIN sucursales s ON s.id_sucursal=a.id_sucursal
  JOIN insumos p ON p.id_producto=d.id_producto
  JOIN usuarios ur ON ur.id_usuario=a.id_usuario_responsable
  LEFT JOIN usuarios ua ON ua.id_usuario=a.id_usuario_aprueba
  WHERE a.estado='Confirmado' AND a.id_sucursal IN (".(implode(',',array_map('intval',allowed_sites($db)))?:'0').")
  ORDER BY a.fecha_aprobacion DESC")->fetchAll();
require_once __DIR__.'/includes/ui.php';
ui_header($db,'Requerimientos aprobados','Ajustes / Requerimientos aprobados','flujos');
?>
<div class="page-head"><div><h1>Requerimientos aprobados</h1>
<p>Detalle de las aprobaciones de ajustes solicitados por el personal.</p></div>
<div class="page-actions"><?php if(is_operador($db)):?><a class="btn" href="sistema.php?m=reportes">Reportes</a><?php endif?><a class="btn" href="flujos_avanzados.php">Volver a ajustes</a></div></div>
<div class="cards">
<section class="card"><h2>Aprobaciones aprobadas</h2>
<p>Cada aprobación se puede previsualizar e imprimir como comprobante.</p>
<div class="table-wrap"><table><thead><tr>
<th>NÚMERO</th><th>FECHA</th><th>SUCURSAL DESTINO</th><th>INSUMO</th><th>CANTIDAD</th>
<th>SOLICITADO POR</th><th>APROBADO POR</th><th>DETALLE</th><th></th>
</tr></thead><tbody>
<?php if(!$rows):?><tr><td colspan="9" class="empty">Todavía no hay aprobaciones registradas.</td></tr><?php endif;?>
<?php foreach($rows as $r):?>
<tr>
 <td class="mono"><?=h($r['numero_ajuste'])?></td>
 <td><?=h(date('d/m/Y H:i',strtotime($r['fecha_aprobacion'])))?></td>
 <td><?=h($r['sede'])?></td>
 <td><?=h($r['codigo_interno'].' — '.$r['insumo'])?></td>
 <td class="num"><?=(int)$r['cantidad_enviada']?></td>
 <td><?=h($r['solicitante'])?></td>
 <td><?=h($r['aprobador']?:'—')?></td>
 <td><?=h($r['observaciones']?:'—')?></td>
 <td><button type="button" class="btn" onclick="imprimirAprobacion(this)"
  data-num="<?=h($r['numero_ajuste'])?>" data-fecha="<?=h(date('d/m/Y H:i',strtotime($r['fecha_aprobacion'])))?>"
  data-solicitud="<?=h(date('d/m/Y H:i',strtotime($r['fecha_ajuste'])))?>"
  data-sucursal="<?=h($r['sede'])?>" data-insumo="<?=h($r['codigo_interno'].' — '.$r['insumo'])?>"
  data-categoria="<?=h($r['categoria'])?>" data-cantidad="<?=(int)$r['cantidad_enviada']?>"
  data-solicitante="<?=h($r['solicitante'])?>" data-aprobador="<?=h($r['aprobador']?:'—')?>"
  data-sistema="<?=(int)$r['cantidad_sistema']?>" data-fisico="<?=(int)$r['cantidad_fisica']?>"
  data-detalle="<?=h($r['observaciones']?:'—')?>">Imprimir</button></td>
</tr>
<?php endforeach;?>
</tbody></table></div>
</section>
</div>
<script src="assets/js/recibo.js"></script>
<script>
function imprimirAprobacion(el){
  var d=el.dataset;
  var w=window.open('','_blank','width=760,height=640');
  if(!w){alert('Permita ventanas emergentes para imprimir el comprobante.');return;}
  w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Aprobación '+d.num+'</title></head><body>'
   +reciboCabecera('Comprobante de aprobación de ajuste',<?=json_encode((string)($_SESSION['nombre']??''),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>,<?=json_encode((string)($_SESSION['area']??''),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>,new URL('assets/img/logo-home.png',location.href).href)
   +'<table><tr><th>Número</th><td>'+d.num+'</td></tr><tr><th>Fecha de aprobación</th><td>'+d.fecha+'</td></tr>'
   +'<tr><th>Fecha de solicitud</th><td>'+d.solicitud+'</td></tr><tr><th>Sucursal destino</th><td>'+d.sucursal+'</td></tr>'
   +'<tr><th>Insumo</th><td>'+d.insumo+' ('+d.categoria+')</td></tr><tr><th>Existencia en sistema</th><td>'+d.sistema+'</td></tr>'
   +'<tr><th>Conteo físico</th><td>'+d.fisico+'</td></tr><tr><th>Cantidad enviada</th><td>'+d.cantidad+'</td></tr>'
   +'<tr><th>Solicitado por</th><td>'+d.solicitante+'</td></tr><tr><th>Aprobado por</th><td>'+d.aprobador+'</td></tr>'
   +'<tr><th>Detalle</th><td>'+d.detalle+'</td></tr></table></body></html>');
  w.document.close();w.focus();setTimeout(function(){w.print();},300);
}
</script>
<?php ui_footer();
