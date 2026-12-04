<?php
session_start(); require_once __DIR__.'/config/db.php'; require_once __DIR__.'/includes/security.php';
if(empty($_SESSION['uid'])){header('Location: sistema.php');exit;}
$db=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function fmtDur($seg){$seg=max(0,(int)$seg);$h=floor($seg/3600);$m=floor(($seg%3600)/60);$s=$seg%60;return $h>0?$h.' h '.$m.' min':($m>0?$m.' min '.$s.' s':$s.' s');}
if(empty($_SESSION['csrf_ops']))$_SESSION['csrf_ops']=bin2hex(random_bytes(32));
$uid=(int)$_SESSION['uid']; touch_session($db); require_module($db,'operaciones');
$msg='';$err='';$preview=null;
// Área registrada de cada tipo de personal a cargo (el nombre sale siempre de la base de datos).
$mapaArea=['Personal de Quirófano'=>'Personal de Quirófano','Personal de Enfermería'=>'Personal de Enfermería','Personal de Emergencia'=>'Personal de Emergencias'];
$suSalida=sucursal_del_usuario($db);
$yoLogin=login_usuario($db);
// La central es la primera sucursal activa: ahi esta el stock que se distribuye.
$qCentral=$db->query("SELECT id_sucursal,nombre FROM sucursales WHERE estado='Activa' ORDER BY id_sucursal LIMIT 1")->fetch();
$central=(int)($qCentral['id_sucursal']??0);
$centralNombre=(string)($qCentral['nombre']??'Sucursal principal');
if($central<1){http_response_code(500);die('No existe una sucursal activa configurada como origen de salidas.');}
// Administración y almacenero despachan desde la central; un usuario de sucursal SOLO mueve el stock de su propia sucursal.
$esOp=is_operador($db);
$siteStock=$esOp?$central:(int)($suSalida['id_sucursal']??0);
$siteStockNombre=$esOp?$centralNombre:(string)($suSalida['nombre']??'su sucursal');
if($siteStock<1){http_response_code(403);die('Su usuario no tiene una sucursal asignada. Contacte al administrador.');}

function ensureStock($db,$site,$product){
  $q=$db->prepare('INSERT IGNORE INTO inventario_sucursal(id_sucursal,id_producto,stock_actual,stock_minimo) VALUES(?,?,0,0)');
  $q->execute([$site,$product]);
}

// Autoreparación: columna para registrar a qué personal a cargo se envió la salida.
try{
  $tieneDest=(int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='salidas_inventario' AND COLUMN_NAME='destinatario'")->fetchColumn();
  if(!$tieneDest)$db->exec('ALTER TABLE salidas_inventario ADD COLUMN destinatario VARCHAR(160) NULL');
}catch(Throwable $e){http_response_code(500);die('No se pudo preparar la tabla de salidas: '.h($e->getMessage()));}

if($_SERVER['REQUEST_METHOD']==='POST' && !csrf_valid()){csrf_die();}
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    if(!hash_equals($_SESSION['csrf_ops'],$_POST['csrf']??''))throw new Exception('Sesión de formulario vencida. Recargue la página.');
    $action=$_POST['action']??'';
    if($action!=='salida'&&$action!=='transferencia')throw new Exception('Operación no reconocida.');
    if($action==='transferencia'){
      if(!is_operador($db))throw new Exception('Solo administración y almacenero pueden transferir insumos entre sucursales.');
      $origen=$central; // «Enviado por»: el stock sale de la central, no se elige en el formulario
      $destino=(int)($_POST['destino']??0);
      $prod=(int)($_POST['product']??0);$qty=(int)($_POST['qty']??0);
      $notaT=trim((string)($_POST['note']??''));
      if($origen<1||$destino<1||$origen===$destino||$prod<1||$qty<1)throw new Exception('Seleccione una sucursal de destino distinta a la central, un insumo y una cantidad válida.');
      foreach([$origen,$destino] as $sid){
        if(!site_allowed($db,$sid))throw new Exception('No tiene permiso sobre una de las sucursales.');
        $c=$db->prepare("SELECT COUNT(*) FROM sucursales WHERE id_sucursal=? AND estado='Activa'");$c->execute([$sid]);
        if(!$c->fetchColumn())throw new Exception('Una de las sucursales no está activa.');
      }
      $c=$db->prepare("SELECT COUNT(*) FROM insumos WHERE id_producto=? AND estado='Activo'");$c->execute([$prod]);
      if(!$c->fetchColumn())throw new Exception('El insumo no existe o está inactivo.');
      $db->beginTransaction();
      $q=$db->prepare('SELECT stock_actual FROM inventario_sucursal WHERE id_sucursal=? AND id_producto=? FOR UPDATE');
      $q->execute([$origen,$prod]);$stockO=(int)$q->fetchColumn();
      if($stockO<$qty)throw new Exception('Existencias insuficientes en la central. No se permiten valores negativos.');
      $db->prepare('UPDATE inventario_sucursal SET stock_actual=stock_actual-? WHERE id_sucursal=? AND id_producto=? AND stock_actual>=?')->execute([$qty,$origen,$prod,$qty]);
      ensureStock($db,$destino,$prod);
      $db->prepare('UPDATE inventario_sucursal SET stock_actual=stock_actual+? WHERE id_sucursal=? AND id_producto=?')->execute([$qty,$destino,$prod]);
      $q=$db->prepare('SELECT stock_actual FROM inventario_sucursal WHERE id_sucursal=? AND id_producto=?');$q->execute([$destino,$prod]);$stockD=(int)$q->fetchColumn();
      $numero='TRF-'.date('YmdHis').random_int(10,99);
      $mov=$db->prepare('INSERT INTO movimientos_inventario(tipo_movimiento,id_producto,id_sucursal,cantidad,stock_anterior,stock_posterior,id_usuario,fecha_movimiento,motivo,referencia,operacion) VALUES(?,?,?,?,?,?,?,NOW(),?,?,?)');
      $mov->execute(['Salida',$prod,$origen,$qty,$stockO,$stockO-$qty,$uid,$notaT,$numero,'Transferencia']);
      $mov->execute(['Entrada',$prod,$destino,$qty,$stockD-$qty,$stockD,$uid,$notaT,$numero,'Transferencia']);
      $db->commit();
      $msg='Transferencia '.$numero.' registrada: '.$qty.' unidades transferidas entre sucursales.';
      $preview=null;
    }else{
    // Administrador y almacenero pueden elegir el destino; los demás usuarios
    // siempre quedan vinculados a la sucursal obtenida de su sesión/base de datos.
    $destinatario=null;
    if(is_operador($db)){
      $tp=trim((string)($_POST['dest_tipo']??''));
      if($tp==='Sucursal')throw new Exception('Para enviar insumos a una sucursal use «Transferencia de insumos a Sucursales».');
      if(!in_array($tp,['Personal de Quirófano','Personal de Enfermería','Personal de Emergencia'],true))throw new Exception('Seleccione el personal a cargo que recibirá la salida.');
      // El nombre NO se toma del formulario: se obtiene del usuario registrado en esa área.
      $qa=$db->prepare("SELECT nombre,apellido FROM usuarios WHERE estado='Activo' AND area=? ORDER BY nombre");
      $qa->execute([$mapaArea[$tp]]);
      $nomsRec=[];foreach($qa->fetchAll() as $xr)$nomsRec[]=trim($xr['nombre'].' '.$xr['apellido']);
      if(!$nomsRec)throw new Exception('No hay personal registrado y activo en esa área.');
      $nomRec=mb_substr(implode(' / ',$nomsRec),0,100,'UTF-8');
      $destinatario=$tp.' — '.$nomRec;
      $site=$central; // el stock sale de la central; el destinatario queda registrado aparte
    }else{
      $site=(int)($suSalida['id_sucursal']??0);
      if($site<1)throw new Exception('Su usuario no tiene una sucursal asignada. Contacte al administrador.');
    }
    $prod=(int)($_POST['product']??0);$qty=(int)($_POST['qty']??0);
    $note=trim((string)($_POST['note']??''));
    if($prod<1||$qty<1)throw new Exception('Insumo y cantidad son obligatorios.');
    $c=$db->prepare("SELECT nombre FROM sucursales WHERE id_sucursal=? AND estado='Activa'");
    $c->execute([$site]);
    $destinoNombre=$c->fetchColumn();
    if(!$destinoNombre)throw new Exception('La sucursal destino no está activa.');
    $db->beginTransaction();
    $c=$db->prepare("SELECT COUNT(*) FROM insumos WHERE id_producto=? AND estado='Activo'");
    $c->execute([$prod]);
    if(!$c->fetchColumn())throw new Exception('El insumo seleccionado no existe o está inactivo.');
    // El stock se descuenta del sitio que despacha (central para almacén/administración; la propia sucursal para jefes).
    $q=$db->prepare('SELECT stock_actual FROM inventario_sucursal WHERE id_sucursal=? AND id_producto=? FOR UPDATE');
    $q->execute([$siteStock,$prod]);$stock=$q->fetchColumn();
    if($stock===false||(int)$stock<$qty)throw new Exception('Existencias insuficientes en '.($esOp?'la central':'su sucursal').' ('.$siteStockNombre.'). No se permiten existencias negativas.');
    ensureStock($db,$siteStock,$prod);
    $db->prepare('UPDATE inventario_sucursal SET stock_actual=stock_actual-? WHERE id_sucursal=? AND id_producto=? AND stock_actual>=?')->execute([$qty,$siteStock,$prod,$qty]);
    $numero='SAL-'.date('YmdHis').random_int(10,99);
    $catSalida=$db->query('SELECT categoria FROM insumos WHERE id_producto='.$prod)->fetchColumn();
    $devuelto=($catSalida==='Insumos Reutilizables')?((int)($_POST['devuelto']??0)):null;
    $db->prepare('INSERT INTO salidas_inventario(numero_salida,id_sucursal,id_producto,cantidad,id_usuario_envia,observaciones,devuelto,destinatario) VALUES(?,?,?,?,?,?,?,?)')
       ->execute([$numero,$site,$prod,$qty,$uid,$note!==''?$note:null,$devuelto,$destinatario]);
    $db->prepare('INSERT INTO movimientos_inventario(tipo_movimiento,id_producto,id_sucursal,cantidad,stock_anterior,stock_posterior,id_usuario,fecha_movimiento,motivo,referencia,operacion) VALUES(?,?,?,?,?,?,?,NOW(),?,?,?)')
       ->execute(['Salida',$prod,$siteStock,$qty,(int)$stock,(int)$stock-$qty,$uid,$note!==''?$note:'Salida de insumo',$numero,'Operaciones']);
    $id=(int)$db->lastInsertId();
    $db->commit();
    $p=$db->prepare('SELECT s.*,su.nombre sucursal,ce.nombre origen,i.categoria,i.codigo_interno,i.nombre_comercial,
        CONCAT(u.nombre," ",u.apellido) enviado_por,u.correo enviado_login
        FROM salidas_inventario s JOIN sucursales su ON su.id_sucursal=s.id_sucursal
        JOIN sucursales ce ON ce.id_sucursal='.$siteStock.'
        JOIN insumos i ON i.id_producto=s.id_producto
        JOIN usuarios u ON u.id_usuario=s.id_usuario_envia WHERE s.id_salida=?');
    $p->execute([$id]);$preview=$p->fetch();
    $msg='Salida registrada, descontada del stock y guardada para su vista previa.';
    }
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$err=$e->getMessage();}
}

$products=$db->query("SELECT id_producto,categoria,codigo_interno,nombre_comercial,descripcion_tecnica FROM insumos WHERE estado='Activo' ORDER BY categoria,codigo_interno")->fetchAll();
$stockCentral=[];
foreach($db->query('SELECT id_producto,stock_actual FROM inventario_sucursal WHERE id_sucursal='.$siteStock) as $x)$stockCentral[(int)$x['id_producto']]=(int)$x['stock_actual']; // stock del sitio que despacha
$desc=[];foreach($products as $p)$desc[(int)$p['id_producto']]=(string)($p['descripcion_tecnica']??'');
$stockAll=[];
foreach($db->query('SELECT id_sucursal,id_producto,stock_actual FROM inventario_sucursal'.($esOp?'':' WHERE id_sucursal='.$siteStock)) as $x)$stockAll[(int)$x['id_sucursal']][(int)$x['id_producto']]=(int)$x['stock_actual'];
$personalPor=['Personal de Quirófano'=>[],'Personal de Enfermería'=>[],'Personal de Emergencia'=>[]];
foreach($db->query("SELECT nombre,apellido,area FROM usuarios WHERE estado='Activo' AND area IS NOT NULL AND area<>'' ORDER BY nombre") as $x){foreach($mapaArea as $lbl=>$ar){if($x['area']===$ar)$personalPor[$lbl][]=trim($x['nombre'].' '.$x['apellido']);}}
function attrsSalida($s,$origen){
  $dest=trim((string)($s['destinatario']??''))!==''?$s['destinatario']:$s['sucursal'];
  $dev=$s['devuelto']===null?'No aplica':((int)$s['devuelto']?'Devuelto':'No devuelto');
  $pares=['id'=>(int)$s['id_salida'],'num'=>$s['numero_salida'],'fecha'=>date('d/m/Y H:i',strtotime($s['fecha_salida'])),'destino'=>$dest,'origen'=>$origen,'categoria'=>$s['categoria'],'codigo'=>$s['codigo_interno'],'insumo'=>$s['nombre_comercial'],'cantidad'=>(int)$s['cantidad'],'enviado'=>$s['enviado_por'].' — '.descripcion_sacado($s['enviado_login']),'devuelto'=>$dev,'obs'=>$s['observaciones']?:'—'];
  $o='';foreach($pares as $k=>$v)$o.=' data-'.$k.'="'.h($v).'"';return $o;
}
$filtroSalidas='';
if(!is_operador($db)){
  // El historial de un usuario de sucursal se limita a la sucursal de su sesión,
  // no al texto del login ni a una sucursal enviada desde el navegador.
  $filtroSalidas=' WHERE s.id_sucursal='.(int)($suSalida['id_sucursal']??0);
}
$salidas=$db->query("SELECT s.*,su.nombre sucursal,i.categoria,i.codigo_interno,i.nombre_comercial,
    CONCAT(u.nombre,' ',u.apellido) enviado_por,u.correo enviado_login
    FROM salidas_inventario s JOIN sucursales su ON su.id_sucursal=s.id_sucursal
    JOIN insumos i ON i.id_producto=s.id_producto
    JOIN usuarios u ON u.id_usuario=s.id_usuario_envia".$filtroSalidas."
    ORDER BY s.fecha_salida DESC LIMIT 200")->fetchAll();
function formStart($action){echo '<form method="post">'.csrf_field().'<input type="hidden" name="csrf" value="'.h($_SESSION['csrf_ops']).'"><input type="hidden" name="action" value="'.h($action).'">';}
require_once __DIR__.'/includes/ui.php';
ui_header($db,'Operaciones de inventario','Operaciones e inventario','operaciones');
?>
<style>
#vista-previa .detail-grid{display:block}
#vista-previa .detail-item{display:block;width:100%;margin-bottom:8px;padding:8px 10px;border-bottom:1px solid #e3eaee}
#vista-previa .detail-item span{display:inline-block;min-width:150px;color:#5b7080;font-size:12px}
@media print{
  .system-strip,.top,.clinical-bar,.sidebar,.page-actions,.no-print,.ops-cols,.ops-bajo{display:none!important}
  .layout{margin:0!important;padding:0!important}main{padding:0!important}
  #vista-previa{box-shadow:none;border:1px solid #333}
}
</style>
<style>
.visor{position:fixed;inset:0;z-index:9999;background:rgba(15,30,45,.65);display:flex;align-items:center;justify-content:center;padding:18px}
.visor[hidden]{display:none}
.visor-caja{background:#fff;border-radius:12px;width:min(920px,100%);height:min(92vh,900px);display:flex;flex-direction:column;overflow:hidden;box-shadow:0 12px 40px rgba(0,0,0,.35)}
.visor-barra{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 14px;border-bottom:1px solid #e3eaee;background:#f5f8fa}
.visor-caja iframe{flex:1;width:100%;border:0;background:#fff}
body.visor-abierto{overflow:hidden}
@media print{.visor{display:none!important}}
.ops-cols{display:grid;gap:18px;margin-bottom:18px}
.ops-cols.dos{grid-template-columns:repeat(2,minmax(0,1fr));align-items:start}
@media(max-width:900px){.ops-cols.dos{grid-template-columns:minmax(0,1fr)}}
.ops-campos{border:0;margin:0;padding:0;min-width:0}
.ops-campos:disabled{opacity:.5}
.ops-fila{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
@media(max-width:520px){.ops-fila{grid-template-columns:minmax(0,1fr)}}
.ops-botones{display:flex;gap:10px;flex-wrap:wrap;margin-top:6px}
.ops-botones button:disabled{opacity:.45;cursor:not-allowed}
.aviso-sucursal{margin:-4px 0 12px;padding:9px 12px;border-radius:8px;background:#eaf4fb;color:#17507a;font-size:13px;font-weight:600}
.aviso-sucursal[hidden]{display:none}
.resalta{box-shadow:0 0 0 3px rgba(42,134,214,.5);transition:box-shadow .3s}
.ops-bajo .card{margin-bottom:18px}
.ops-bajo .table-wrap{overflow-x:auto}
.ops-bajo table{width:100%}
.ops-bajo .filter-bar{margin-bottom:12px}
.ops-bajo .filtro-acciones{display:flex;gap:8px;align-items:flex-end}
.ops-cuenta{font-size:12px;color:#5b7080;margin:0 0 8px}
</style>
<?php if($msg):?><p class="ok"><?=h($msg)?></p><?php endif; if($err):?><p class="bad"><?=h($err)?></p><?php endif;?>

<?php if($preview):?>
<section class="card" id="vista-previa"><h2>Vista previa de la salida registrada</h2>
<p class="muted">Compruebe que los datos sean correctos antes de imprimir.</p>
<div class="detail-grid">
 <div class="detail-item"><span>Número</span><b><?=h($preview['numero_salida'])?></b></div>
 <div class="detail-item"><span>Fecha</span><b><?=h(date('d/m/Y H:i',strtotime($preview['fecha_salida'])))?></b></div>
 <div class="detail-item"><span>Sucursal de origen</span><b><?=h($preview['origen'])?></b></div>
 <div class="detail-item"><span>Destino</span><b><?=h(trim((string)($preview['destinatario']??''))!==''?$preview['destinatario']:$preview['sucursal'])?></b></div>
 <div class="detail-item"><span>Categoría</span><b><?=h($preview['categoria'])?></b></div>
 <div class="detail-item"><span>Código interno</span><b><?=h($preview['codigo_interno'])?></b></div>
 <div class="detail-item"><span>Insumo</span><b><?=h($preview['nombre_comercial'])?></b></div>
 <div class="detail-item"><span>Cantidad</span><b><?=(int)$preview['cantidad']?></b></div>
 <div class="detail-item"><span>Sacado por</span><b><?=h($preview['enviado_por'].' — '.descripcion_sacado($preview['enviado_login']))?></b></div>
 <div class="detail-item"><span>Estado del insumo</span><b><?=$preview['devuelto']===null?'No aplica':((int)$preview['devuelto']?'Devuelto':'No devuelto')?></b></div>
 <div class="detail-item"><span>Observaciones</span><b><?=h($preview['observaciones']?:'—')?></b></div>
</div>
<p><button type="button" class="btn btn-primary" onclick="imprimirSalida(this)"<?=attrsSalida($preview,$preview['origen'])?>>Ver recibo e imprimir para firmar</button></p>
</section>
<?php endif;?>

<div class="page-head"><div><h1>Operaciones de inventario</h1><p>Despacho de insumos desde la central al personal a cargo y transferencias a sucursales, con vista previa imprimible.</p></div>
<div class="page-actions"><?php if(is_operador($db)):?><a class="btn" href="devoluciones.php"> Devoluciones</a><?php endif?><?php if(puede_reportes($db)):?><a class="btn" href="sistema.php?m=reportes"> Reportes</a><?php endif?><a class="btn" href="sistema.php?m=inventario"> Existencias</a><a class="btn" href="sistema.php?m=alertas"> Alertas de stock</a><?php if(is_operador($db)):?><a class="btn" href="exportar.php?tipo=existencias"> Descargar PDF</a><?php endif?></div></div>

<?php $sucT=$esOp?$db->query("SELECT id_sucursal,nombre FROM sucursales WHERE estado='Activa' ORDER BY nombre")->fetchAll():[];?>
<div class="ops-cols<?=$esOp?' dos':''?>">

<section class="card" id="card-salida"><h2>Salida de insumos</h2>
<p>Registre el despacho desde <?=h($siteStockNombre)?><?=$esOp?'':' (solo con el stock de su sucursal)'?>. El usuario responsable se conserva automáticamente según su inicio de sesión.</p>
<?php formStart('salida');?>
<?php if($esOp):?>
<label>Al personal a cargo de...<select name="dest_tipo" id="dest-tipo"><option value="">Seleccione</option><option value="Sucursal">Sucursal</option><option value="Personal de Quirófano">Personal de Quirófano</option><option value="Personal de Enfermería">Personal de Enfermería</option><option value="Personal de Emergencia">Personal de Emergencia</option></select></label>
<p class="aviso-sucursal" id="aviso-sucursal" hidden>Para enviar insumos a una sucursal use «Transferencia de insumos a Sucursales».</p>
<?php else:?>
<label>Sucursal asignada según su inicio de sesión<input type="text" value="<?=h($suSalida['nombre']??'Sucursal no asignada')?>" readonly></label>
<?php endif?>
<fieldset class="ops-campos" id="salida-campos">
<label>Categoría<select name="categoria" id="categoria" required><option value="">Seleccione</option><option value="Insumos Descartables">Insumos Descartables</option><option value="Insumos Reutilizables">Insumos Reutilizables</option></select></label>
<label>Insumo<select name="product" id="producto" required disabled><option value="">Primero elija una categoría</option><?php foreach($products as $p): if(($stockCentral[(int)$p['id_producto']]??0)<1)continue;?><option value="<?=(int)$p['id_producto']?>" data-categoria="<?=h($p['categoria'])?>" data-codigo="<?=h($p['codigo_interno'])?>" data-nombre="<?=h($p['nombre_comercial'])?>"><?=h($p['codigo_interno'].' — '.$p['nombre_comercial'].($p['descripcion_tecnica']?' · '.$p['descripcion_tecnica']:''))?></option><?php endforeach?></select></label>
<div class="ops-fila">
 <label>Cantidad existente<input type="text" id="existente" readonly placeholder="Seleccione el insumo" tabindex="-1"></label>
 <label>Cantidad a enviar<input type="number" min="1" name="qty" id="qty" required disabled placeholder="¿Cuántas unidades?"></label>
</div>
<p class="muted" id="descripcion-insumo">Descripción: —</p>
<label id="devuelto-row" style="display:none">Estado del insumo<select name="devuelto" id="devuelto"><option value="0">No devuelto</option><option value="1">Devuelto</option></select></label>
<?php if($esOp):?>
<label>Nombre del personal que recibe<input type="text" id="dest-nombre" value="" readonly tabindex="-1" placeholder="Se muestra al elegir el personal a cargo"></label>
<?php endif?>
<label>Sacado por<input type="text" id="sacado-por" value="<?=h($_SESSION['nombre'].' — '.descripcion_sacado($yoLogin))?>" readonly></label>
<label>Observaciones<textarea name="note" id="obs-salida" placeholder="Motivo o referencia (opcional)"></textarea></label>
</fieldset>
<div class="ops-botones">
<?php if($esOp):?>
 <button type="submit" id="btn-registrar" disabled>Registrar salida</button>
 <button type="button" class="btn" id="btn-vista" onclick="vistaPreviaSalida()" disabled>Ver vista previa</button>
<?php else:?>
 <button type="submit" id="btn-registrar">Registrar salida</button>
 <button type="button" class="btn" id="btn-vista" onclick="vistaPreviaSalida()">Ver vista previa</button>
<?php endif?>
</div>
</form>
</section>

<?php if($esOp):?>
<section class="card" id="card-transf"><h2>Transferencia de insumos a Sucursales</h2>
<p>Descuenta de <?=h($centralNombre)?> e incrementa la sucursal de destino en una sola transacción.</p>
<?php formStart('transferencia');?>
<div class="ops-fila">
 <label>Enviado por<input type="text" id="t-enviado" value="<?=h(($_SESSION['nombre']??'').' — '.descripcion_sacado($yoLogin))?>" readonly></label>
 <label>Sucursal destino<select name="destino" id="t-destino" required><option value="">Seleccione</option><?php foreach($sucT as $s): if((int)$s['id_sucursal']===$central)continue;?><option value="<?=(int)$s['id_sucursal']?>"><?=h($s['nombre'])?></option><?php endforeach?></select></label>
</div>
<label>Categoría<select name="categoria_t" id="t-categoria" required><option value="">Seleccione</option><option value="Insumos Descartables">Insumos Descartables</option><option value="Insumos Reutilizables">Insumos Reutilizables</option></select></label>
<label>Insumo<select name="product" id="t-producto" required disabled><option value="">Primero elija una categoría</option><?php foreach($products as $p): if(($stockCentral[(int)$p['id_producto']]??0)<1)continue;?><option value="<?=(int)$p['id_producto']?>" data-categoria="<?=h($p['categoria'])?>"><?=h($p['codigo_interno'].' — '.$p['nombre_comercial'])?></option><?php endforeach?></select></label>
<div class="ops-fila">
 <label>Cantidad existente<input type="text" id="t-existente" readonly placeholder="Seleccione el insumo" tabindex="-1"></label>
 <label>Cantidad a enviar<input type="number" min="1" name="qty" id="t-qty" required disabled placeholder="¿Cuántas unidades?"></label>
</div>
<label>Motivo / referencia<textarea name="note"></textarea></label>
<div class="ops-botones"><button type="submit">Registrar transferencia</button></div></form>
</section>
<?php endif;?>
</div>

<div class="ops-bajo">
<?php
$destinos=[];$cats=[];
foreach($salidas as $s){$dd=trim((string)($s['destinatario']??''))!==''?$s['destinatario']:$s['sucursal'];$destinos[explode(' — ',$dd)[0]]=1;$cats[$s['categoria']]=1;}
ksort($destinos);
?>
<section class="card" id="card-salidas"><h2>Salidas registradas</h2>
<p><?php if($esOp):?>Todas las salidas registradas; el usuario responsable se conserva según la sesión iniciada.<?php elseif(strpos($yoLogin,'jefe_')===0):?>Solo las salidas de <?=h($suSalida['nombre']??' su sucursal')?>.<?php else:?>Solo las salidas registradas por usted.<?php endif?> Cada salida se puede previsualizar e imprimir como comprobante con firmas.</p>
<div class="filter-bar" id="filtros-salidas">
 <div class="f"><label for="fs-dest">Destino</label><select id="fs-dest"><option value="">Todos</option><?php foreach(array_keys($destinos) as $dn):?><option value="<?=h($dn)?>"><?=h($dn)?></option><?php endforeach?></select></div>
 <div class="f"><label for="fs-cat">Categoría</label><select id="fs-cat"><option value="">Todas</option><option value="Insumos Descartables">Insumos Descartables</option><option value="Insumos Reutilizables">Insumos Reutilizables</option></select></div>
 <div class="f"><label for="fs-txt">Insumo / número / responsable</label><input type="search" id="fs-txt" placeholder="Buscar…" autocomplete="off"></div>
 <div class="f"><label for="fs-fecha">Fecha</label><span class="date-row"><input type="date" id="fs-fecha"><label class="check-inline"><input type="checkbox" onchange="cambiarFecha(this,'fs-fecha')"> Mes</label></span></div>
 <div class="f filtro-acciones"><button type="button" class="btn btn-primary" onclick="filtrarSalidas()">Filtrar</button><button type="button" class="btn" onclick="limpiarFiltros('filtros-salidas',filtrarSalidas)">Limpiar</button></div>
</div>
<p class="ops-cuenta">Coincidencias: <b id="cuenta-salidas"><?=count($salidas)?></b></p>
<div class="table-wrap"><table id="tabla-salidas"><thead><tr><th>Número</th><th>Fecha</th><th>Destino</th><th>Insumo</th><th>Cantidad</th><th>Sacado por</th><th></th></tr></thead><tbody>
<?php if(!$salidas):?><tr><td colspan="7" class="empty">Todavía no hay salidas registradas.</td></tr><?php endif;?>
<?php foreach($salidas as $s): $dd=trim((string)($s['destinatario']??''))!==''?$s['destinatario']:$s['sucursal'];?>
<tr data-dest="<?=h(explode(' — ',$dd)[0])?>" data-cat="<?=h($s['categoria'])?>" data-fecha="<?=h(date('Y-m-d',strtotime($s['fecha_salida'])))?>" data-txt="<?=h(mb_strtolower($s['codigo_interno'].' '.$s['nombre_comercial'].' '.$s['numero_salida'].' '.$s['enviado_por'].' '.$dd,'UTF-8'))?>">
 <td class="mono"><?=h($s['numero_salida'])?></td>
 <td><?=h(date('d/m/Y H:i',strtotime($s['fecha_salida'])))?></td>
 <td><?=h($dd)?></td>
 <td><?=h($s['codigo_interno'].' — '.$s['nombre_comercial'])?></td>
 <td class="num"><?=(int)$s['cantidad']?></td>
 <td><?=h($s['enviado_por'].' — '.descripcion_sacado($s['enviado_login']))?></td>
 <td><button type="button" class="btn" onclick="imprimirSalida(this)"<?=attrsSalida($s,$centralNombre)?>>Ver / Imprimir</button></td>
</tr>
<?php endforeach;?>
</tbody></table></div>
</section>

<?php $movimientos=$db->query("SELECT s.nombre sucursal,p.categoria,p.codigo_interno codigo,p.nombre_comercial insumo,
  (SELECT COALESCE(SUM(g.cantidad),0) FROM ingresos_insumos g WHERE g.id_sucursal=i.id_sucursal AND g.id_producto=i.id_producto) ingresado,
  (SELECT COALESCE(SUM(sa.cantidad),0) FROM salidas_inventario sa WHERE sa.id_sucursal=i.id_sucursal AND sa.id_producto=i.id_producto) salido,
  i.stock_actual
  FROM inventario_sucursal i JOIN sucursales s ON s.id_sucursal=i.id_sucursal
  JOIN insumos p ON p.id_producto=i.id_producto".($esOp?'':' WHERE i.id_sucursal='.(int)$siteStock)." ORDER BY s.nombre,p.nombre_comercial")->fetchAll();
$sedesMov=[];foreach($movimientos as $mv)$sedesMov[$mv['sucursal']]=1;?>
<section class="card" id="card-movimientos"><h2>Movimientos de insumos</h2>
<p>Insumos que ingresaron, que se utilizaron/salieron y el stock actual <?=$esOp?'en cada sucursal':'de '.h($siteStockNombre)?>.</p>
<div class="filter-bar" id="filtros-mov">
 <div class="f"><label for="fm-suc">Sucursal</label><select id="fm-suc"><option value="">Todas</option><?php foreach(array_keys($sedesMov) as $sn):?><option value="<?=h($sn)?>"><?=h($sn)?></option><?php endforeach?></select></div>
 <div class="f"><label for="fm-cat">Categoría</label><select id="fm-cat"><option value="">Todas</option><option value="Insumos Descartables">Insumos Descartables</option><option value="Insumos Reutilizables">Insumos Reutilizables</option></select></div>
 <div class="f"><label for="fm-txt">Insumo / código</label><input type="search" id="fm-txt" placeholder="Buscar…" autocomplete="off"></div>
 <div class="f filtro-acciones"><button type="button" class="btn btn-primary" onclick="filtrarMov()">Filtrar</button><button type="button" class="btn" onclick="limpiarFiltros('filtros-mov',filtrarMov)">Limpiar</button></div>
</div>
<p class="ops-cuenta">Coincidencias: <b id="cuenta-mov"><?=count($movimientos)?></b></p>
<div class="table-wrap"><table id="tabla-mov"><thead><tr><th>SUCURSAL</th><th>INSUMO</th><th class="num">INGRESADO</th><th class="num">UTILIZADO / SALIDO</th><th class="num">STOCK ACTUAL</th></tr></thead><tbody>
<?php if(!$movimientos):?><tr><td colspan="5" class="empty">No hay movimientos registrados.</td></tr><?php endif;?>
<?php foreach($movimientos as $mv):?>
<tr data-suc="<?=h($mv['sucursal'])?>" data-cat="<?=h($mv['categoria'])?>" data-txt="<?=h(mb_strtolower($mv['codigo'].' '.$mv['insumo'],'UTF-8'))?>"><td><?=h($mv['sucursal'])?></td><td><?=h($mv['codigo'].' — '.$mv['insumo'])?></td>
 <td class="num"><?=(int)$mv['ingresado']?></td><td class="num"><?=(int)$mv['salido']?></td><td class="num"><b><?=(int)$mv['stock_actual']?></b></td></tr>
<?php endforeach;?>
</tbody></table></div>
</section>
</div>

<div id="visor-recibo" class="visor no-print" hidden role="dialog" aria-modal="true" aria-labelledby="visor-titulo">
 <div class="visor-caja">
  <div class="visor-barra"><b id="visor-titulo">Vista previa del recibo</b>
   <span><button type="button" class="btn btn-primary" id="visor-imprimir" onclick="imprimirVisor()">Imprimir para firmar</button> <a class="btn" id="visor-pdf" href="#" download>Descargar PDF</a> <a class="btn" id="visor-nueva" href="#" target="_blank" rel="noopener">Abrir en pestaña</a> <button type="button" class="btn" onclick="cerrarVisor()">Cerrar</button></span></div>
  <iframe id="visor-frame" title="Vista previa del recibo"></iframe>
 </div>
</div>
<script src="assets/js/recibo.js"></script>
<script>
var STOCK_ALL=<?=json_encode($stockAll,JSON_FORCE_OBJECT)?>,DESCS=<?=json_encode($desc)?>,CENTRAL=<?=(int)$central?>,SITIO_SALIDA=<?=(int)$siteStock?>;
var CENTRAL_NOMBRE=<?=json_encode($centralNombre,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
var ENVIA=<?=json_encode((string)($_SESSION['nombre']??'').' — '.descripcion_sacado($yoLogin),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
var SES_NOMBRE=<?=json_encode((string)($_SESSION['nombre']??''),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>,SES_AREA=<?=json_encode((string)($_SESSION['area']??''),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
var PERSONAL=<?=json_encode($personalPor,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;

function cambiarFecha(chk,id){var el=document.getElementById(id);if(!el)return;el.type=chk.checked?'month':'date';if(chk.checked&&el.value.length===10)el.value=el.value.slice(0,7);else if(!chk.checked&&el.value.length===7)el.value=el.value+'-01';}

/* Categoría -> habilita y filtra el insumo */
function filtrarInsumos(cat,prod){
  var c=cat.value;prod.disabled=!c;
  prod.options[0].textContent=c?'Seleccione el insumo':'Primero elija una categoría';
  Array.prototype.forEach.call(prod.options,function(o){if(!o.value)return;var ok=o.getAttribute('data-categoria')===c;o.hidden=!ok;o.disabled=!ok;});
  if(!c||(prod.selectedOptions[0]&&prod.selectedOptions[0].disabled))prod.value='';
}
/* Insumo -> muestra la cantidad existente y habilita la cantidad a enviar */
function mostrarExistente(prod,exist,qty,sedeId){
  exist.style.color='';
  if(!prod.value){exist.value='';qty.value='';qty.disabled=true;qty.removeAttribute('max');return;}
  if(!sedeId){exist.value='';exist.placeholder='Elija primero la sucursal de origen';qty.value='';qty.disabled=true;return;}
  var n=(STOCK_ALL[sedeId]&&STOCK_ALL[sedeId][prod.value])||0;
  exist.value=n+(n?'':' (sin existencias)');
  exist.style.color=n?'':'#c0392b';
  qty.disabled=false;
  if(n>0)qty.max=n;else qty.removeAttribute('max');
}
(function(){
  /* ---- Salida de insumos ---- */
  var cat=document.getElementById('categoria'),prod=document.getElementById('producto'),ex=document.getElementById('existente'),qty=document.getElementById('qty');
  var de=document.getElementById('descripcion-insumo');
  function refrescarSalida(){
    mostrarExistente(prod,ex,qty,SITIO_SALIDA);
    if(de)de.textContent='Descripción: '+(prod.value?(DESCS[prod.value]||'—'):'—');
    var dr=document.getElementById('devuelto-row');if(dr)dr.style.display=(cat.value==='Insumos Reutilizables')?'':'none';
  }
  if(cat&&prod){
    cat.addEventListener('change',function(){filtrarInsumos(cat,prod);refrescarSalida();});
    prod.addEventListener('change',refrescarSalida);
    refrescarSalida();
  }
  var tipo=document.getElementById('dest-tipo');
  if(tipo){
    tipo.addEventListener('change',function(){
      var t=tipo.value,f=document.getElementById('salida-campos'),av=document.getElementById('aviso-sucursal');
      var suc=(t==='Sucursal'),pers=(t!==''&&!suc);
      if(suc){
        cat.value='';filtrarInsumos(cat,prod);refrescarSalida();
        document.getElementById('dest-nombre').value='';document.getElementById('obs-salida').value='';
        f.disabled=true;av.hidden=false;
        var card=document.getElementById('card-transf');
        if(card){card.scrollIntoView({behavior:'smooth',block:'start'});card.classList.add('resalta');setTimeout(function(){card.classList.remove('resalta');},2200);setTimeout(function(){var o=document.getElementById('t-destino');if(o)o.focus({preventScroll:true});},500);}
      }else{f.disabled=false;av.hidden=true;}
      var nombres=pers?(PERSONAL[t]||[]):[],dn=document.getElementById('dest-nombre');
      dn.value=nombres.join(' / ');
      dn.placeholder=pers?'No hay personal registrado en esta área':'Se muestra al elegir el personal a cargo';
      var okPers=pers&&nombres.length>0;
      document.getElementById('btn-registrar').disabled=!okPers;
      document.getElementById('btn-vista').disabled=!okPers;
    });
  }
  /* ---- Transferencia de insumos a Sucursales ---- */
  var tc=document.getElementById('t-categoria'),tp=document.getElementById('t-producto'),te=document.getElementById('t-existente'),tq=document.getElementById('t-qty');
  if(tc&&tp){
    function refrescarT(){mostrarExistente(tp,te,tq,CENTRAL);}
    tc.addEventListener('change',function(){filtrarInsumos(tc,tp);refrescarT();});
    tp.addEventListener('change',refrescarT);
  }
})();

/* ---- Comprobante con firmas ---- */
function cerrarVisor(){
  var v=document.getElementById('visor-recibo');if(!v)return;
  v.hidden=true;document.body.classList.remove('visor-abierto');
  document.getElementById('visor-frame').removeAttribute('src');
}
function imprimirVisor(){
  var f=document.getElementById('visor-frame');
  if(!f||!f.contentWindow)return;
  f.contentWindow.focus();f.contentWindow.print();
}
/* El recibo (HTML para la vista previa y PDF para descargar) lo genera recibo_salida.php en el servidor. */
function abrirVisor(qs,titulo){
  var v=document.getElementById('visor-recibo'),fr=document.getElementById('visor-frame');
  if(!v||!fr)return;
  document.getElementById('visor-titulo').textContent=titulo;
  document.getElementById('visor-pdf').href='recibo_salida.php?'+qs+'&fmt=pdf&dl=1';
  document.getElementById('visor-nueva').href='recibo_salida.php?'+qs;
  fr.src='recibo_salida.php?'+qs;
  v.hidden=false;document.body.classList.add('visor-abierto');
  document.getElementById('visor-imprimir').focus();
}
function abrirReciboSalida(d){abrirVisor('id='+encodeURIComponent(d.id),'Recibo de salida · '+(d.num||''));}
document.addEventListener('keydown',function(e){if(e.key==='Escape')cerrarVisor();});
function imprimirSalida(el){abrirReciboSalida(el.dataset,false);}
function vistaPreviaSalida(){
  var tEl=document.getElementById('dest-tipo'),tipo=tEl?tEl.value:'',nom=tEl?document.getElementById('dest-nombre').value.trim():'';
  var cat=document.getElementById('categoria'),prod=document.getElementById('producto'),qty=document.getElementById('qty');
  if(tEl&&(!tipo||tipo==='Sucursal')){alert('Seleccione el personal a cargo que recibirá la salida.');return;}
  if(tEl&&!nom){alert('No hay personal registrado en esta área.');return;}
  if(!cat.value||!prod.value){alert('Seleccione la categoría y el insumo.');return;}
  var n=parseInt(qty.value,10)||0,max=(STOCK_ALL[SITIO_SALIDA]&&STOCK_ALL[SITIO_SALIDA][prod.value])||0;
  if(n<1){alert('Indique la cantidad a enviar.');qty.focus();return;}
  if(n>max){alert('La cantidad a enviar ('+n+') supera la cantidad existente ('+max+').');qty.focus();return;}
  var qs='borrador=1'+(tEl?'&tipo='+encodeURIComponent(tipo):'')+'&product='+encodeURIComponent(prod.value)+'&qty='+n
   +'&devuelto='+(cat.value==='Insumos Reutilizables'?encodeURIComponent(document.getElementById('devuelto').value):'0')
   +'&note='+encodeURIComponent(document.getElementById('obs-salida').value.trim());
  abrirVisor(qs,'Vista previa del recibo');
}

/* ---- Filtros de las tablas ---- */
function filtrarFilas(idTabla,idCuenta,reglas){
  var n=0;
  document.querySelectorAll('#'+idTabla+' tbody tr[data-txt]').forEach(function(tr){
    var ok=true;
    reglas.forEach(function(r){
      var el=document.getElementById(r[0]);if(!el||!el.value)return;
      var v=el.value,d=tr.getAttribute('data-'+r[1])||'';
      if(r[2]==='eq'&&d!==v)ok=false;
      if(r[2]==='has'&&d.indexOf(v.toLowerCase().trim())===-1)ok=false;
      if(r[2]==='pref'&&d.indexOf(v)!==0)ok=false;
    });
    tr.style.display=ok?'':'none';if(ok)n++;
  });
  document.getElementById(idCuenta).textContent=n;
}
function filtrarSalidas(){filtrarFilas('tabla-salidas','cuenta-salidas',[['fs-dest','dest','eq'],['fs-cat','cat','eq'],['fs-txt','txt','has'],['fs-fecha','fecha','pref']]);}
function filtrarMov(){filtrarFilas('tabla-mov','cuenta-mov',[['fm-suc','suc','eq'],['fm-cat','cat','eq'],['fm-txt','txt','has']]);}
function limpiarFiltros(idBarra,fn){
  document.querySelectorAll('#'+idBarra+' select,#'+idBarra+' input').forEach(function(el){
    if(el.type==='checkbox'){el.checked=false;}else{if(el.type==='month')el.type='date';el.value='';}
  });
  fn();
}
(function(){var b=document.querySelector('#vista-previa button[data-num]');if(b)abrirReciboSalida(b.dataset,false);})();
['fs-txt','fm-txt'].forEach(function(id){var el=document.getElementById(id);if(el)el.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();(id==='fs-txt'?filtrarSalidas:filtrarMov)();}});});
</script>
<?php ui_footer();
