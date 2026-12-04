<?php
session_start(); require_once __DIR__.'/config/db.php'; require_once __DIR__.'/includes/security.php';
if(empty($_SESSION['uid'])){header('Location: sistema.php');exit;}
$db=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function fmtDur($seg){$seg=max(0,(int)$seg);$h=floor($seg/3600);$m=floor(($seg%3600)/60);$s=$seg%60;return $h>0?$h.' h '.$m.' min':($m>0?$m.' min '.$s.' s':$s.' s');}
$uid=(int)$_SESSION['uid'];
// Admin y almacenero APRUEBAN; los demas usuarios SON quienes piden el ajuste.
$puedeAprobar=is_operador($db);
$puedePedir=!$puedeAprobar;
// La central es la primera sucursal activa: de ahi salen los insumos aprobados.
$central=(int)$db->query("SELECT id_sucursal FROM sucursales WHERE estado='Activa' ORDER BY id_sucursal LIMIT 1")->fetchColumn();
$centralNombre='Central';
if(empty($_SESSION['csrf_adv']))$_SESSION['csrf_adv']=bin2hex(random_bytes(32));
touch_session($db); require_module($db,'flujos'); $ok='';$err='';

function ensureStock($db,$site,$product){
  $q=$db->prepare('INSERT IGNORE INTO inventario_sucursal(id_sucursal,id_producto,stock_actual,stock_minimo) VALUES(?,?,0,0)');
  $q->execute([$site,$product]);
}
function lockStock($db,$site,$prod){
  $q=$db->prepare('INSERT IGNORE INTO inventario_sucursal(id_sucursal,id_producto,stock_actual,stock_minimo) VALUES(?,?,0,0)');
  $q->execute([$site,$prod]);
  $q=$db->prepare('SELECT stock_actual FROM inventario_sucursal WHERE id_sucursal=? AND id_producto=? FOR UPDATE');
  $q->execute([$site,$prod]);
  $v=$q->fetchColumn();
  if($v===false)throw new Exception('No existe inventario para esa sucursal y producto.');
  return (int)$v;
}

if($_SERVER['REQUEST_METHOD']==='POST' && !csrf_valid()){csrf_die();}
if($_SERVER['REQUEST_METHOD']==='POST')try{
  if(!hash_equals($_SESSION['csrf_adv'],$_POST['csrf']??''))throw new Exception('Token de seguridad inválido.');
  $a=$_POST['action']??'';$db->beginTransaction();
  if(isset($_POST['site']) && !site_allowed($db,(int)$_POST['site']))throw new Exception('No tiene permiso para operar en esa sucursal.');

  if($a==='ajuste_crear'){
    if($puedeAprobar)throw new Exception('Administración y almacenero solo aprueban: no pueden solicitar ajustes.');
    $site=(int)$_POST['site'];$prod=(int)$_POST['product'];$phy=(int)$_POST['physical'];
    if($phy<0)throw new Exception('El conteo físico no puede ser negativo.');
    $sys=lockStock($db,$site,$prod);
    $n='AJU-'.date('YmdHis').random_int(10,99);
    $db->prepare("INSERT INTO ajustes_inventario(numero_ajuste,id_sucursal,id_usuario_responsable,motivo,estado,observaciones) VALUES(?,?,?,'Conteo_Fisico','Pendiente_Aprobacion',?)")->execute([$n,$site,$uid,trim($_POST['note']??'')]);
    $id=(int)$db->lastInsertId();
    $db->prepare('INSERT INTO ajustes_inventario_detalle(id_ajuste,id_producto,cantidad_sistema,cantidad_fisica,motivo_detalle) VALUES(?,?,?,?,?)')->execute([$id,$prod,$sys,$phy,trim($_POST['note']??'')]);
    $ok='Ajuste pendiente; no cambia stock hasta aprobación.';

  }elseif($a==='ajuste_aprobar'){
    $id=(int)$_POST['id'];
    $s=$db->prepare('SELECT a.*,d.id_producto,d.cantidad_sistema,d.cantidad_fisica FROM ajustes_inventario a JOIN ajustes_inventario_detalle d USING(id_ajuste) WHERE a.id_ajuste=? FOR UPDATE');
    $s->execute([$id]);$r=$s->fetch();
    if(!$r)throw new Exception('No existe ese ajuste. Recargue la página.');
    if($r['estado']==='Confirmado')throw new Exception('Este ajuste ya fue aprobado el '.date('d/m/Y H:i',strtotime($r['fecha_aprobacion'])).'. Recargue la página: solo puede aprobar los que siguen pendientes.');
    if($r['estado']!=='Pendiente_Aprobacion')throw new Exception('Requiere un ajuste pendiente de aprobación.');
    require_approval($db);
    $site=(int)$r['id_sucursal'];$prod=(int)$r['id_producto'];
    if(!site_allowed($db,$site))throw new Exception('No tiene permiso para aprobar ajustes de otra sucursal.');
    $dif=(int)$r['cantidad_fisica']-(int)$r['cantidad_sistema'];
    $nota=trim((string)($r['observaciones']??''));
    if($dif<0){
      // Conteo físico menor al sistema: se descuenta el exceso de la sucursal.
      $descontar=(int)$r['cantidad_sistema']-(int)$r['cantidad_fisica'];
      $q=$db->prepare('SELECT stock_actual FROM inventario_sucursal WHERE id_sucursal=? AND id_producto=? FOR UPDATE');
      $q->execute([$site,$prod]);$ss=$q->fetchColumn();
      if($ss===false||(int)$ss<$descontar)throw new Exception('No hay suficiente stock en la sucursal para descontar '.$descontar.' unidades.');
      $db->prepare('UPDATE inventario_sucursal SET stock_actual=stock_actual-? WHERE id_sucursal=? AND id_producto=? AND stock_actual>=?')->execute([$descontar,$site,$prod,$descontar]);
      $nota.=($nota?' | ':'').'Descontadas '.$descontar.' unidades por conteo físico (físico menor que sistema)';
      $db->prepare("UPDATE ajustes_inventario SET estado='Confirmado',id_usuario_aprueba=?,fecha_aprobacion=NOW(),cantidad_enviada=0,observaciones=? WHERE id_ajuste=? AND estado='Pendiente_Aprobacion'")->execute([$uid,$nota,$id]);
      $ok='Ajuste aprobado: '.$descontar.' unidades descontadas de la sucursal.';
    } else {
      $enviar=max(0,(int)($_POST['cantidad_enviar']??0));
      if($enviar<1)throw new Exception('Indique la cantidad de insumos a enviar desde la central.');
      // Los insumos salen del stock de la central y llegan a la sucursal solicitante.
      $q=$db->prepare('SELECT stock_actual FROM inventario_sucursal WHERE id_sucursal=? AND id_producto=? FOR UPDATE');
      $q->execute([$central,$prod]);$sc=$q->fetchColumn();
      if($sc===false||(int)$sc<$enviar)throw new Exception('Existencias insuficientes en la central ('.$centralNombre.').');
      $db->prepare('UPDATE inventario_sucursal SET stock_actual=stock_actual-? WHERE id_sucursal=? AND id_producto=? AND stock_actual>=?')->execute([$enviar,$central,$prod,$enviar]);
      $nota.=($nota?' | ':'').'Enviadas '.$enviar.' unidades desde '.$centralNombre;
      if((int)$site!==$central){
        ensureStock($db,$site,$prod);
        $db->prepare('UPDATE inventario_sucursal SET stock_actual=stock_actual+? WHERE id_sucursal=? AND id_producto=?')->execute([$enviar,$site,$prod]);
      } else {
        $nota.=' | Destino era la central: no se devolvió el stock';
      }
      $db->prepare("UPDATE ajustes_inventario SET estado='Confirmado',id_usuario_aprueba=?,fecha_aprobacion=NOW(),cantidad_enviada=?,observaciones=? WHERE id_ajuste=? AND estado='Pendiente_Aprobacion'")->execute([$uid,$enviar,$nota,$id]);
      $ok='Ajuste aprobado: '.$enviar.' unidades enviadas desde '.$centralNombre.'.';
    }

  }else throw new Exception('Acción desconocida.');
  $db->commit();
}catch(Throwable $x){if($db->inTransaction())$db->rollBack();$err=$x->getMessage();}

$sitiosPermitidos=allowed_sites($db);
$sites=$db->query("SELECT id_sucursal,nombre FROM sucursales WHERE estado='Activa' AND id_sucursal<>".$central." AND id_sucursal IN (".(implode(',',array_map('intval',$sitiosPermitidos))?:'0').") ORDER BY nombre")->fetchAll();
$products=$db->query("SELECT id_producto,nombre_comercial FROM insumos WHERE estado='Activo' ORDER BY nombre_comercial")->fetchAll();
function form($a){echo '<form method="post">'.csrf_field().'<input type="hidden" name="csrf" value="'.e($_SESSION['csrf_adv']).'"><input type="hidden" name="action" value="'.e($a).'">';}
function sel($name,$rows,$id,$label){echo '<select required name="'.e($name).'"><option value="">Seleccione</option>';foreach($rows as $r)echo '<option value="'.e($r[$id]).'">'.e($r[$label]).'</option>';echo '</select>';}
function inp($label,$name,$type='text'){echo '<label>'.e($label).'<input required name="'.e($name).'" type="'.e($type).'"></label>';}
require_once __DIR__.'/includes/ui.php';
ui_header($db,'Ajustes de inventario','Ajustes de inventario','flujos');
if($ok):?><p class="ok"><?=e($ok)?></p><?php endif; if($err):?><p class="err"><?=e($err)?></p><?php endif;?>
<div class="page-head"><div><h1>Ajustes de inventario</h1><p>Ajustes por conteo físico aprobados por administración o almacenero.</p></div>
<div class="page-actions"><?php if(is_operador($db)):?><a class="btn" href="sistema.php?m=reportes"> Reportes</a><?php endif?><a class="btn" href="operaciones.php"> Operaciones</a><a class="btn" href="sistema.php?m=inventario"> Existencias</a></div></div>
<div class="cards">
<section class="card"><h2><?=$puedeAprobar?'Aprobación de ajustes':'Insumos en espera'?></h2>
<?php if($puedeAprobar):?><p class="muted">Puede aprobar cualquier ajuste pendiente, sin importar quién lo solicitó.</p>
<?php else:?><p class="muted">Sus solicitudes pendientes. Para pedir un ajuste, pulse <b>Solicitar</b> en el catálogo de insumos.</p><?php endif?>
<?php $centralStock=[];foreach($db->query('SELECT id_producto,stock_actual FROM inventario_sucursal WHERE id_sucursal='.$central) as $cs)$centralStock[(int)$cs['id_producto']]=(int)$cs['stock_actual'];
$filtroPend=$puedeAprobar?'':' AND a.id_usuario_responsable='.(int)$uid;
$pendientes=$db->query("SELECT a.id_ajuste,a.numero_ajuste,a.fecha_ajuste,a.observaciones motivo,a.id_usuario_responsable,a.id_sucursal,s.nombre sede,p.id_producto,p.codigo_interno,p.categoria,p.nombre_comercial producto,d.cantidad_sistema,d.cantidad_fisica,(CAST(d.cantidad_fisica AS SIGNED)-CAST(d.cantidad_sistema AS SIGNED)) diferencia,CONCAT(u.nombre,' ',u.apellido) solicitante FROM ajustes_inventario a JOIN sucursales s USING(id_sucursal) JOIN ajustes_inventario_detalle d USING(id_ajuste) JOIN insumos p ON p.id_producto=d.id_producto JOIN usuarios u ON u.id_usuario=a.id_usuario_responsable WHERE a.estado='Pendiente_Aprobacion'".$filtroPend." ORDER BY a.id_ajuste DESC")->fetchAll();
if(!$pendientes):?><p class="empty">No hay solicitudes en espera.</p>
<?php elseif($puedeAprobar):?><div class="pending-list"><h3>Ajustes pendientes de aprobación</h3>
<?php foreach($pendientes as $r):?><div class="pending-item"><div><b><?=e($r['numero_ajuste'])?></b> · <?=e($r['sede'])?> · <?=e($r['producto'])?><br><small class="muted">Sistema: <?=(int)$r['cantidad_sistema']?> · Físico: <?=(int)$r['cantidad_fisica']?></small></div>
<button type="button" class="btn" onclick="verAjuste(this)"
 data-id="<?=(int)$r['id_ajuste']?>" data-numero="<?=e($r['numero_ajuste'])?>" data-fecha="<?=e(date('d/m/Y H:i',strtotime($r['fecha_ajuste'])))?>"
 data-sucursal="<?=e($r['sede'])?>" data-codigo="<?=e($r['codigo_interno'])?>" data-categoria="<?=e($r['categoria'])?>"
 data-producto="<?=e($r['producto'])?>" data-sistema="<?=(int)$r['cantidad_sistema']?>" data-fisico="<?=(int)$r['cantidad_fisica']?>"
 data-diferencia="<?=(int)$r['diferencia']?>" data-motivo="<?=e($r['motivo']?:'—')?>" data-solicitante="<?=e($r['solicitante'])?>"
 data-central="<?=(int)($centralStock[(int)$r['id_producto']]??0)?>" data-enviar="<?=max(0,(int)$r['diferencia'])?>">Ver solicitud</button></div>
<?php endforeach?></div>
<?php else:?><div class="table-wrap"><table><thead><tr><th>NÚMERO</th><th>FECHA</th><th>SUCURSAL</th><th>INSUMO</th><th class="num">SISTEMA</th><th class="num">FÍSICO</th><th>ESTADO</th></tr></thead><tbody>
<?php foreach($pendientes as $r):?><tr>
 <td class="mono"><?=e($r['numero_ajuste'])?></td><td><?=e(date('d/m/Y H:i',strtotime($r['fecha_ajuste'])))?></td>
 <td><?=e($r['sede'])?></td><td><?=e($r['codigo_interno'].' — '.$r['producto'])?></td>
 <td class="num"><?=(int)$r['cantidad_sistema']?></td><td class="num"><?=(int)$r['cantidad_fisica']?></td>
 <td><span class="chip warn">En espera</span></td></tr><?php endforeach?>
</tbody></table></div><?php endif?>
</section>
<?php $suAprob=sucursal_del_usuario($db);$filtroAprob=$puedeAprobar?'':' AND a.id_sucursal='.(int)($suAprob['id_sucursal']??0);
$aprobados=$db->query("SELECT a.id_ajuste,a.numero_ajuste,a.fecha_ajuste,a.fecha_aprobacion,a.observaciones,a.cantidad_enviada,
  s.nombre sede,p.codigo_interno,p.categoria,p.nombre_comercial insumo,d.cantidad_sistema,d.cantidad_fisica,
  CONCAT(ur.nombre,' ',ur.apellido) solicitante,CONCAT(ua.nombre,' ',ua.apellido) aprobador
  FROM ajustes_inventario a
  JOIN ajustes_inventario_detalle d USING(id_ajuste)
  JOIN sucursales s ON s.id_sucursal=a.id_sucursal
  JOIN insumos p ON p.id_producto=d.id_producto
  JOIN usuarios ur ON ur.id_usuario=a.id_usuario_responsable
  LEFT JOIN usuarios ua ON ua.id_usuario=a.id_usuario_aprueba
  WHERE a.estado='Confirmado'".$filtroAprob." ORDER BY a.fecha_aprobacion DESC")->fetchAll(); ?>
<section class="card"><h2>Insumos aprobados</h2>
<p><?=$puedeAprobar?'Todas las aprobaciones registradas.':'Solo los insumos aprobados de su sucursal ('.e($suAprob['nombre']??'').').'?></p>
<div class="table-wrap"><table><thead><tr>
<th>NÚMERO</th><th>FECHA</th><th>SUCURSAL DESTINO</th><th>INSUMO</th><th>CANTIDAD</th>
<th>SOLICITADO POR</th><th>APROBADO POR</th><th>DETALLE</th><th></th>
</tr></thead><tbody>
<?php if(!$aprobados):?><tr><td colspan="9" class="empty">Todavía no hay insumos aprobados.</td></tr><?php endif;?>
<?php foreach($aprobados as $ap):?>
<tr>
 <td class="mono"><?=e($ap['numero_ajuste'])?></td>
 <td><?=e(date('d/m/Y H:i',strtotime($ap['fecha_aprobacion'])))?></td>
 <td><?=e($ap['sede'])?></td>
 <td><?=e($ap['codigo_interno'].' — '.$ap['insumo'])?></td>
 <td class="num"><?=(int)$ap['cantidad_enviada']?></td>
 <td><?=e($ap['solicitante'])?></td>
 <td><?=e($ap['aprobador']?:'—')?></td>
 <td><?=e($ap['observaciones']?:'—')?></td>
 <td><button type="button" class="btn" onclick="imprimirAprobacion(this)"
  data-num="<?=e($ap['numero_ajuste'])?>" data-fecha="<?=e(date('d/m/Y H:i',strtotime($ap['fecha_aprobacion'])))?>"
  data-sucursal="<?=e($ap['sede'])?>" data-insumo="<?=e($ap['codigo_interno'].' — '.$ap['insumo'])?>"
  data-categoria="<?=e($ap['categoria'])?>" data-cantidad="<?=(int)$ap['cantidad_enviada']?>"
  data-solicitante="<?=e($ap['solicitante'])?>" data-aprobador="<?=e($ap['aprobador']?:'—')?>"
  data-sistema="<?=(int)$ap['cantidad_sistema']?>" data-fisico="<?=(int)$ap['cantidad_fisica']?>"
  data-detalle="<?=e($ap['observaciones']?:'—')?>">Imprimir</button></td>
</tr>
<?php endforeach;?>
</tbody></table></div>
</section>
</div>
<style>
.modal-ajuste{position:fixed;inset:0;background:rgba(15,30,40,.55);display:flex;align-items:center;justify-content:center;z-index:9999;padding:18px}
.modal-ajuste[hidden]{display:none}
.modal-ajuste-card{background:#fff;border-radius:12px;padding:24px;width:min(760px,94vw);max-height:88vh;overflow:auto;box-shadow:0 18px 50px rgba(0,0,0,.25)}
.modal-ajuste-card h1{font-size:20px;margin:0 0 4px}
.modal-ajuste-card .detail-grid > div{padding:8px 0;border-bottom:1px solid #e3eaee}
.modal-ajuste-card .detail-grid span{display:inline-block;min-width:180px;color:#5b7080;font-size:12px}
.modal-actions{display:flex;gap:10px;align-items:center;margin-top:18px;flex-wrap:wrap}
@media print{
 .system-strip,.top,.clinical-bar,.sidebar,.page-actions,.cards{display:none!important}
 .modal-ajuste{position:static;background:#fff;padding:0;display:block}
 .modal-ajuste .modal-actions{display:none!important}
 .modal-ajuste-card{box-shadow:none;width:100%;max-height:none;overflow:visible}
}
</style>
<div class="modal-ajuste" id="modalAjuste" hidden onclick="if(event.target===this)cerrarAjuste()">
   <div class="modal-ajuste-card">
   <h1>Solicitud de ajuste de inventario</h1>
   <p class="muted">Clínica SABIMEDIC JESUS · Revisión de administración/almacenero</p>
   <form method="post"><?php echo csrf_field(); ?><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf_adv'])?>"><input type="hidden" name="action" value="ajuste_aprobar"><input type="hidden" name="id" id="ma-id">
   <div class="detail-grid">
    <div><span>Número</span><b id="ma-numero"></b></div>
    <div><span>Fecha y hora de la solicitud</span><b id="ma-fecha"></b></div>
    <div><span>Solicitado por</span><b id="ma-solicitante"></b></div>
    <div><span>Sucursal destino</span><b id="ma-sucursal"></b></div>
    <div><span>Insumos solicitados</span><b id="ma-cantidad">1 insumo</b></div>
    <div><span>Categoría</span><b id="ma-categoria"></b></div>
    <div><span>Código interno</span><b id="ma-codigo"></b></div>
    <div><span>Insumo</span><b id="ma-producto"></b></div>
    <div><span>Existencia en sistema</span><b id="ma-sistema"></b></div>
    <div><span>Conteo físico solicitado</span><b id="ma-fisico"></b></div>
    <div><span>Diferencia</span><b id="ma-diferencia"></b></div>
    <div><span>Motivo y evidencia</span><b id="ma-motivo"></b></div>
    <div><span>Stock en la central</span><b id="ma-central"></b></div>
    <div><span id="ma-enviar-label">Cantidad a enviar desde la central</span><input type="number" min="1" name="cantidad_enviar" id="ma-enviar" required></div>
   </div>
   <div class="modal-actions">
    <button type="button" class="btn" onclick="imprimirAjuste()">Imprimir</button>
    <button type="submit">Aprobar y enviar</button>
    <button type="button" class="btn" onclick="cerrarAjuste()">Cancelar</button>
   </div>
   </form>
  </div><script src="assets/js/recibo.js"></script>
<script>
function verAjuste(btn){
  var d=btn.dataset;
  function set(id,txt){var el=document.getElementById(id);if(el)el.textContent=txt;}
  set('ma-numero',d.numero||'—');set('ma-fecha',d.fecha||'—');set('ma-solicitante',d.solicitante||'—');
  set('ma-sucursal',d.sucursal||'—');set('ma-categoria',d.categoria||'—');set('ma-codigo',d.codigo||'—');
  set('ma-producto',d.producto||'—');set('ma-sistema',d.sistema||'—');set('ma-fisico',d.fisico||'—');
  set('ma-diferencia',(d.diferencia>0?'+':'')+(d.diferencia||'0')+' unidades');set('ma-motivo',d.motivo||'—');
  set('ma-central',(d.central||'0')+' unidades');
  var dif=parseInt(d.diferencia,10)||0;
  var lbl=document.getElementById('ma-enviar-label');
  if(lbl)lbl.textContent=dif<0?'Cantidad a descontar de la sucursal':'Cantidad a enviar desde la central';
  document.getElementById('ma-enviar').value=dif<0?Math.abs(dif):(d.enviar||'');
  document.getElementById('ma-enviar').max=dif<0?(d.sistema||'0'):(d.central||'');
  document.getElementById('ma-id').value=d.id||'';
  document.getElementById('modalAjuste').removeAttribute('hidden');
}
function cerrarAjuste(){document.getElementById('modalAjuste').setAttribute('hidden','');}
function imprimirAjuste(){window.print();}
function imprimirAprobacion(el){
  var d=el.dataset;
  var w=window.open('','_blank','width=760,height=640');
  if(!w){alert('Permita ventanas emergentes para imprimir el comprobante.');return;}
  w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Aprobación '+d.num+'</title></head><body>'
   +reciboCabecera('Comprobante de insumos aprobados',<?=json_encode((string)($_SESSION['nombre']??''),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>,<?=json_encode((string)($_SESSION['area']??''),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>,new URL('assets/img/logo-home.png',location.href).href)
   +'<table><tr><th>Número</th><td>'+d.num+'</td></tr><tr><th>Fecha de aprobación</th><td>'+d.fecha+'</td></tr>'
   +'<tr><th>Sucursal destino</th><td>'+d.sucursal+'</td></tr><tr><th>Insumo</th><td>'+d.insumo+' ('+d.categoria+')</td></tr>'
   +'<tr><th>Existencia en sistema</th><td>'+d.sistema+'</td></tr><tr><th>Conteo físico</th><td>'+d.fisico+'</td></tr>'
   +'<tr><th>Cantidad enviada</th><td>'+d.cantidad+'</td></tr><tr><th>Solicitado por</th><td>'+d.solicitante+'</td></tr>'
   +'<tr><th>Aprobado por</th><td>'+d.aprobador+'</td></tr><tr><th>Detalle</th><td>'+d.detalle+'</td></tr></table></body></html>');
  w.document.close();w.focus();setTimeout(function(){w.print();},300);
}
</script>
<?php ui_footer();