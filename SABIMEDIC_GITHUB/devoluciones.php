<?php
/** CU12 · Registrar devolución (HU23). Actor: almacenero / administrador. */
session_start(); require_once __DIR__.'/config/db.php'; require_once __DIR__.'/includes/security.php';
if(empty($_SESSION['uid'])){header('Location: sistema.php');exit;}
$db=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function fmtDur($seg){$seg=max(0,(int)$seg);$h=floor($seg/3600);$m=floor(($seg%3600)/60);$s=$seg%60;return $h>0?$h.' h '.$m.' min':($m>0?$m.' min '.$s.' s':$s.' s');}
touch_session($db);
// Autoreparación: crea las columnas de devolución (migración 020) si la base de datos aún no las tiene.
try{
  $colsSal=$db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='salidas_inventario'")->fetchAll(PDO::FETCH_COLUMN);
  $faltan=['devuelta'=>'TINYINT NOT NULL DEFAULT 0','cantidad_devuelta'=>'INT UNSIGNED NULL','fecha_devolucion'=>'DATETIME NULL','id_usuario_devuelve'=>'INT UNSIGNED NULL','observaciones_devolucion'=>'TEXT NULL'];
  foreach($faltan as $col=>$def){if(!in_array($col,$colsSal,true))$db->exec('ALTER TABLE salidas_inventario ADD COLUMN '.$col.' '.$def);}
  if(!in_array('id_usuario_devuelve',$colsSal,true)){try{$db->exec('ALTER TABLE salidas_inventario ADD CONSTRAINT fk_salida_devuelve FOREIGN KEY(id_usuario_devuelve) REFERENCES usuarios(id_usuario) ON DELETE SET NULL ON UPDATE CASCADE');}catch(Throwable $e){}}
}catch(Throwable $e){http_response_code(500);die('No se pudo preparar la tabla de devoluciones: '.h($e->getMessage()));}
if(!is_operador($db)){http_response_code(403);die('Solo administración y almacenero pueden registrar devoluciones.');}
if(empty($_SESSION['csrf_dev']))$_SESSION['csrf_dev']=bin2hex(random_bytes(32));
$msg='';$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_valid()){csrf_die();}
  if(!hash_equals($_SESSION['csrf_dev'],$_POST['csrf']??'')){$err='Sesión de formulario vencida.';}
  else{
    $id=(int)($_POST['id_salida']??0);
    $cant=(int)($_POST['cantidad_devuelta']??0);
    $nota=trim((string)($_POST['observaciones']??''));
    try{
      $db->beginTransaction();
      $q=$db->prepare('SELECT sa.*,i.stock_actual FROM salidas_inventario sa JOIN inventario_sucursal i ON i.id_sucursal=sa.id_sucursal AND i.id_producto=sa.id_producto WHERE sa.id_salida=? FOR UPDATE');
      $q->execute([$id]);$sal=$q->fetch();
      if(!$sal)throw new Exception('La salida no existe.');
      if((int)$sal['devuelta']===1)throw new Exception('Esta salida ya fue devuelta; no se puede devolver dos veces.');
      if($cant<1||$cant>(int)$sal['cantidad'])throw new Exception('La cantidad devuelta debe estar entre 1 y '.(int)$sal['cantidad'].'.');
      $db->prepare('UPDATE salidas_inventario SET devuelta=1,cantidad_devuelta=?,fecha_devolucion=NOW(),id_usuario_devuelve=?,observaciones_devolucion=? WHERE id_salida=? AND devuelta=0')
         ->execute([$cant,(int)$_SESSION['uid'],$nota!==''?$nota:null,$id]);
      $db->prepare('UPDATE inventario_sucursal SET stock_actual=stock_actual+? WHERE id_sucursal=? AND id_producto=?')->execute([$cant,$sal['id_sucursal'],$sal['id_producto']]);
      $db->commit();
      $msg='Devolución registrada: '.$cant.' unidades repuestas al stock de la sucursal.';
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$err=$e->getMessage();}
  }
}
$sucOpc=$db->query("SELECT id_sucursal,nombre FROM sucursales WHERE estado='Activa' ORDER BY nombre")->fetchAll();
$prodOpc=$db->query("SELECT id_producto,codigo_interno,nombre_comercial FROM insumos WHERE estado='Activo' ORDER BY nombre_comercial")->fetchAll();
$areaOpc=$db->query("SELECT DISTINCT area FROM usuarios WHERE area IS NOT NULL AND area<>'' ORDER BY area")->fetchAll(PDO::FETCH_COLUMN);
$fSuc=ctype_digit((string)($_GET['suc']??''))?(int)$_GET['suc']:0;
$fProd=ctype_digit((string)($_GET['prod']??''))?(int)$_GET['prod']:0;
$fa=$_GET['area']??'';$fArea=in_array($fa,$areaOpc,true)?$fa:'';
$fFecha=trim((string)($_GET['fecha']??''));
if(!preg_match('/^\d{4}-\d{2}(-\d{2})?$/',$fFecha))$fFecha='';
$fP='';$fD='';
if($fSuc){$fP.=' AND sa.id_sucursal='.$fSuc;$fD.=' AND sa.id_sucursal='.$fSuc;}
if($fProd){$fP.=' AND sa.id_producto='.$fProd;$fD.=' AND sa.id_producto='.$fProd;}
if($fArea!==''){$fP.=' AND u.area='.$db->quote($fArea);$fD.=' AND u.area='.$db->quote($fArea);}
if($fFecha!==''){
  if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fFecha))$fD.=' AND DATE(sa.fecha_devolucion)='.$db->quote($fFecha);
  else $fD.=' AND DATE_FORMAT(sa.fecha_devolucion,\'%Y-%m\')='.$db->quote($fFecha);
}
$pendientes=$db->query("SELECT sa.*,s.nombre sucursal,p.codigo_interno,p.nombre_comercial insumo,u.correo enviado_por
  FROM salidas_inventario sa JOIN sucursales s ON s.id_sucursal=sa.id_sucursal
  JOIN insumos p ON p.id_producto=sa.id_producto
  JOIN usuarios u ON u.id_usuario=sa.id_usuario_envia
  WHERE sa.devuelta=0".$fP." ORDER BY sa.fecha_salida DESC")->fetchAll();
$devueltas=$db->query("SELECT sa.*,s.nombre sede,s.nombre sucursal,p.codigo_interno,p.nombre_comercial insumo,u.correo devuelto_por,u.area area,u.correo correo_devuelve
  FROM salidas_inventario sa JOIN sucursales s ON s.id_sucursal=sa.id_sucursal
  JOIN insumos p ON p.id_producto=sa.id_producto
  LEFT JOIN usuarios u ON u.id_usuario=sa.id_usuario_devuelve
  WHERE sa.devuelta=1".$fD." ORDER BY sa.fecha_devolucion DESC LIMIT 200")->fetchAll();require_once __DIR__.'/includes/ui.php';
ui_header($db,'Devoluciones','Operaciones / Devoluciones','operaciones');
?>
<?php if($msg):?><p class="ok"><?=h($msg)?></p><?php endif; if($err):?><p class="bad"><?=h($err)?></p><?php endif;?>
<div class="page-head"><div><h1>Registrar devolución</h1>
<p>CU12 · Solo se devuelven salidas ya registradas y cada salida se devuelve una sola vez.</p></div>
<div class="page-actions"><a class="btn" href="operaciones.php">Operaciones</a><?php if(is_operador($db)):?><a class="btn" href="sistema.php?m=reportes">Reportes</a><?php endif?></div></div>
<section><form method="get" class="filter-bar">
 <div class="f"><label for="dsuc">Sucursal</label><select name="suc" id="dsuc"><option value="">Todas</option><?php foreach($sucOpc as $x):?><option value="<?=(int)$x['id_sucursal']?>"<?=$fSuc===(int)$x['id_sucursal']?' selected':''?>><?=h($x['nombre'])?></option><?php endforeach?></select></div>
 <div class="f"><label for="dprod">Insumo</label><select name="prod" id="dprod"><option value="">Todos</option><?php foreach($prodOpc as $x):?><option value="<?=(int)$x['id_producto']?>"<?=$fProd===(int)$x['id_producto']?' selected':''?>><?=h($x['codigo_interno'].' — '.$x['nombre_comercial'])?></option><?php endforeach?></select></div>
 <div class="f"><label for="darea">Área</label><select name="area" id="darea"><option value="">Todas</option><?php foreach($areaOpc as $a):?><option value="<?=h($a)?>"<?=$fArea===$a?' selected':''?>><?=h($a)?></option><?php endforeach?></select></div>
 <div class="f"><label for="dfecha">Fecha de devolución</label><span class="date-row"><input type="date" name="fecha" id="dfecha" value="<?=h(strlen($fFecha)===10?$fFecha:'')?>"><label class="check-inline"><input type="checkbox" onchange="cambiarFecha(this,'dfecha')"<?=strlen($fFecha)===7?' checked':''?>> Mes</label></span></div>
 <div class="f"><button class="btn btn-primary" type="submit">Filtrar</button></div>
 <div class="f"><button type="button" class="btn" onclick="descargarDevoluciones()">Descargar PDF</button></div>
</form></section>
<section class="card"><h2>Salidas pendientes de devolución</h2>
<div class="table-wrap"><table><thead><tr><th>N.°</th><th>FECHA</th><th>DESTINO</th><th>INSUMO</th><th class="num">CANTIDAD</th><th>ENVIADO POR</th><th>ACCIÓN</th></tr></thead><tbody>
<?php if(!$pendientes):?><tr><td colspan="7" class="empty">No hay salidas pendientes de devolución.</td></tr><?php endif;?>
<?php foreach($pendientes as $s):?>
<tr>
 <td class="mono"><?=h($s['numero_salida'])?></td>
 <td><?=h(date('d/m/Y H:i',strtotime($s['fecha_salida'])))?></td>
 <td><?=h(trim((string)($s['destinatario']??''))!==''?$s['destinatario']:$s['sucursal'])?></td>
 <td><?=h($s['codigo_interno'].' — '.$s['insumo'])?></td>
 <td class="num"><?=(int)$s['cantidad']?></td>
 <td><?=h($s['enviado_por'])?></td>
 <td><form method="post"><?php echo csrf_field(); ?><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_dev'])?>"><input type="hidden" name="id_salida" value="<?=(int)$s['id_salida']?>">
  <input type="number" min="1" max="<?=(int)$s['cantidad']?>" name="cantidad_devuelta" value="<?=(int)$s['cantidad']?>" required style="width:80px">
  <input type="text" name="observaciones" placeholder="Observaciones" style="width:160px">
  <button type="submit">Devolver</button></form></td>
</tr>
<?php endforeach;?>
</tbody></table></div></section>
<section class="card"><h2>Devoluciones registradas</h2>
<div class="table-wrap"><table><thead><tr><th>N.°</th><th>FECHA SALIDA</th><th>FECHA DEVOLUCIÓN</th><th>DESTINO</th><th>INSUMO</th><th class="num">DEVUELTO</th><th>REGISTRADO POR</th><th>OBSERVACIONES</th></tr></thead><tbody>
<?php if(!$devueltas):?><tr><td colspan="8" class="empty">Todavía no hay devoluciones registradas.</td></tr><?php endif;?>
<?php foreach($devueltas as $d):?>
<tr><td class="mono"><?=h($d['numero_salida'])?></td><td><?=h(date('d/m/Y H:i',strtotime($d['fecha_salida'])))?></td>
 <td><?=h(date('d/m/Y H:i',strtotime($d['fecha_devolucion'])))?></td><td><?=h(trim((string)($d['destinatario']??''))!==''?$d['destinatario']:$d['sucursal'])?></td>
 <td><?=h($d['codigo_interno'].' — '.$d['insumo'])?></td><td class="num"><?=(int)$d['cantidad_devuelta']?></td>
 <td><?=h($d['devuelto_por']?:'—')?></td><td><?=h($d['observaciones_devolucion']?:'—')?></td></tr>
<?php endforeach;?>
</tbody></table></div></section>
<script>
function descargarDevoluciones(){
 var u='exportar.php?tipo=devoluciones';
 [['dsuc','suc'],['dprod','prod'],['darea','area'],['dfecha','fecha']].forEach(function(p){var el=document.getElementById(p[0]);if(el&&el.value)u+='&'+p[1]+'='+encodeURIComponent(el.value);});
 window.location.href=u;
}
</script><?php ui_footer();
