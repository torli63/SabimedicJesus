<?php
/** Vista previa imprimible de los reportes (mismos datos que el PDF). */
session_start(); require_once __DIR__.'/config/db.php'; require_once __DIR__.'/includes/security.php';
if(empty($_SESSION['uid'])){header('Location: sistema.php');exit;}
$db=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
require_reportes($db);
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$tipos=['existencias'=>['Existencias por sucursal','inventario'],'alertas'=>['Alertas de stock','alertas'],
  'ingresos'=>['Reporte de ingresos','reportes'],'aprobados'=>['Insumos aprobados','reportes'],'salidas'=>['Salidas registradas','reportes'],'devoluciones'=>['Devoluciones registradas','reportes'],
  'sucursal'=>['Reporte de sucursal','reportes'],'areas'=>['Reportes por área','reportes'],
  'comparativa'=>['Comparación de existencias','reportes'],'movimientos'=>['Movimientos por sucursal','reportes']];
$tipo=$_GET['tipo']??'existencias';
if(!isset($tipos[$tipo])){http_response_code(400);die('Reporte no válido.');}
require_module($db,$tipos[$tipo][1]);
if($tipo==='comparativa'&&!is_operador($db)){http_response_code(403);die('La comparación entre sucursales es solo para administración y almacenero.');}
$admin=is_operador($db);$sitios=$admin?allowed_sites($db):[];
if(!$admin){$su=sucursal_del_usuario($db);$sitios=$su?[(int)$su['id_sucursal']]:[];}
$sede=(int)($_GET['sede']??0);
$areasLista=$db->query("SELECT DISTINCT area FROM usuarios WHERE area<>'' ORDER BY area")->fetchAll(PDO::FETCH_COLUMN);
$va=$_GET['area']??'';$areaF=in_array($va,$areasLista,true)?$va:'';
function filtroSede($admin,$sitios,$campo,$sede){
  if(!$admin){if(!$sitios)return ' AND 1=0';$f=' AND '.$campo.' IN ('.implode(',',$sitios).')';}else $f='';
  if($sede)$f.=' AND '.$campo.'='.(int)$sede;
  return $f;
}
$encabezados=[];$filas=[];
if($tipo==='comparativa'){
  $sucs=$db->query("SELECT id_sucursal,nombre FROM sucursales WHERE estado='Activa' ORDER BY nombre")->fetchAll();
  $encabezados=['Código','Insumo'];foreach($sucs as $sc)$encabezados[]=$sc['nombre'];$encabezados[]='Total';
  $sql='SELECT i.codigo_interno codigo,i.nombre_comercial insumo,iv.id_sucursal,SUM(iv.stock_actual) stock
        FROM inventario_sucursal iv JOIN insumos i ON i.id_producto=iv.id_producto
          JOIN sucursales s ON s.id_sucursal=iv.id_sucursal
        WHERE 1=1'.filtroSede($admin,$sitios,'iv.id_sucursal',$sede).'
        GROUP BY i.id_producto,iv.id_sucursal ORDER BY i.nombre_comercial';
  $mapa=[];foreach($db->query($sql) as $r){$k=$r['codigo'].'|'.$r['insumo'];$mapa[$k][(int)$r['id_sucursal']]=(int)$r['stock'];}
  foreach($mapa as $k=>$stocks){$partes=explode('|',$k,2);$fila=[$partes[0],$partes[1]];$total=0;foreach($sucs as $sc){$v=(int)($stocks[(int)$sc['id_sucursal']]??0);$fila[]=$v;$total+=$v;}$fila[]=$total;$filas[]=$fila;}
}elseif($tipo==='movimientos'){
  $filtros='';$suc=(int)($_GET['suc']??0);$usr=(int)($_GET['usr']??0);$fecha=trim((string)($_GET['fecha']??''));
  if($suc)$filtros.=' AND m.id_sucursal='.$suc;
  if($usr)$filtros.=' AND m.id_usuario='.$usr;
  if($areaF!=='')$filtros.=' AND u.area='.$db->quote($areaF);
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND DATE(m.fecha_movimiento)='.$db->quote($fecha);
    elseif(preg_match('/^\d{4}-\d{2}$/',$fecha))$filtros.=' AND DATE_FORMAT(m.fecha_movimiento,\'%Y-%m\')='.$db->quote($fecha);
  }
  $sql='SELECT m.fecha_movimiento,m.tipo_movimiento,s.nombre sede,u.area area,CONCAT(u.nombre," ",u.apellido) usuario,i.codigo_interno codigo,i.nombre_comercial insumo,m.cantidad,m.stock_anterior,m.stock_posterior,m.motivo
        FROM movimientos_inventario m JOIN sucursales s ON s.id_sucursal=m.id_sucursal
          JOIN insumos i ON i.id_producto=m.id_producto LEFT JOIN usuarios u ON u.id_usuario=m.id_usuario
        WHERE 1=1'.filtroSede($admin,$sitios,'m.id_sucursal',$sede).$filtros.' ORDER BY m.fecha_movimiento DESC';
  $encabezados=['Fecha y hora','Tipo','Sucursal','Área','Usuario','Código','Insumo','Cantidad','Stock anterior','Stock posterior','Motivo'];
  foreach($db->query($sql) as $r)
    $filas[]=[date('d/m/Y H:i',strtotime($r['fecha_movimiento'])),$r['tipo_movimiento'],$r['sede'],$r['area']?:'—',$r['usuario']?:'—',$r['codigo'],$r['insumo'],(int)$r['cantidad'],(int)$r['stock_anterior'],(int)$r['stock_posterior'],$r['motivo']?:'—'];
}elseif($tipo==='areas'){
  $filtros='';$fecha=trim((string)($_GET['fecha']??''));
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND DATE(g.fecha_ingreso)='.$db->quote($fecha);
    elseif(preg_match('/^\d{4}-\d{2}$/',$fecha))$filtros.=' AND DATE_FORMAT(g.fecha_ingreso,\'%Y-%m\')='.$db->quote($fecha);
  }
  if($areaF!=='')$filtros.=' AND u.area='.$db->quote($areaF);
  $sql='SELECT s.nombre sede,u.area area,COUNT(*) ingresos,SUM(g.cantidad) unidades FROM ingresos_insumos g JOIN sucursales s ON s.id_sucursal=g.id_sucursal JOIN usuarios u ON u.id_usuario=g.id_usuario_registra WHERE 1=1'.filtroSede($admin,$sitios,'g.id_sucursal',$sede).$filtros.' GROUP BY s.nombre,u.area ORDER BY s.nombre,u.area';
  $encabezados=['Sucursal','Área','Ingresos','Unidades'];
  foreach($db->query($sql) as $r)$filas[]=[$r['sede'],$r['area'],(int)$r['ingresos'],(int)$r['unidades']];
}elseif($tipo==='sucursal'){
  if($sede<=0){http_response_code(400);die('Seleccione una sucursal para generar el reporte.');}
  $q=$db->prepare('SELECT id_sucursal,nombre,direccion,telefono,estado,fecha_creacion FROM sucursales WHERE id_sucursal=? LIMIT 1');
  $q->execute([$sede]);$s=$q->fetch();
  if(!$s){http_response_code(404);die('La sucursal seleccionada no existe.');}
  if(!$admin && !in_array($sede,$sitios,true)){http_response_code(403);die('No tiene permiso para consultar esa sucursal.');}
  $encabezados=['ID de sucursal','Nombre','Dirección','Teléfono','Estado','Fecha de creación'];
  $filas[]=[(int)$s['id_sucursal'],$s['nombre'],$s['direccion']?:'—',$s['telefono']?:'—',$s['estado'],$s['fecha_creacion']?date('d/m/Y H:i',strtotime($s['fecha_creacion'])):'—'];
}elseif($tipo==='existencias'){
  $filtros='';$cat=preg_match('/^Insumos (Descartables|Reutilizables)$/',$_GET['cat']??'')?$_GET['cat']:'';
  $fecha=trim((string)($_GET['fecha']??''));$suc=(int)($_GET['suc']??0);$usr=(int)($_GET['usr']??0);$fechaSalida=trim((string)($_GET['fechasalida']??''));
  if($cat!=='')$filtros.=' AND p.categoria='.$db->quote($cat);
  if($suc)$filtros.=' AND i.id_sucursal='.$suc;
  if($usr)$filtros.=' AND EXISTS(SELECT 1 FROM ingresos_insumos gu WHERE gu.id_sucursal=i.id_sucursal AND gu.id_producto=i.id_producto AND gu.id_usuario_registra='.$usr.')';
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND EXISTS(SELECT 1 FROM ingresos_insumos g WHERE g.id_sucursal=i.id_sucursal AND g.id_producto=i.id_producto AND DATE(g.fecha_ingreso)='.$db->quote($fecha).')';
    elseif(preg_match('/^\d{4}-\d{2}$/',$fecha))$filtros.=' AND EXISTS(SELECT 1 FROM ingresos_insumos g WHERE g.id_sucursal=i.id_sucursal AND g.id_producto=i.id_producto AND DATE_FORMAT(g.fecha_ingreso,\'%Y-%m\')='.$db->quote($fecha).')';
  }
  if($fechaSalida!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fechaSalida))$filtros.=' AND EXISTS(SELECT 1 FROM salidas_inventario sa WHERE sa.id_sucursal=i.id_sucursal AND sa.id_producto=i.id_producto AND DATE(sa.fecha_salida)='.$db->quote($fechaSalida).')';
    elseif(preg_match('/^\d{4}-\d{2}$/',$fechaSalida))$filtros.=' AND EXISTS(SELECT 1 FROM salidas_inventario sa WHERE sa.id_sucursal=i.id_sucursal AND sa.id_producto=i.id_producto AND DATE_FORMAT(sa.fecha_salida,\'%Y-%m\')='.$db->quote($fechaSalida).')';
  }
  $sql='SELECT s.nombre sede,p.codigo_interno codigo,p.nombre_comercial producto,i.stock_actual,i.stock_minimo
        FROM inventario_sucursal i JOIN sucursales s ON s.id_sucursal=i.id_sucursal JOIN insumos p ON p.id_producto=i.id_producto WHERE 1=1'
       .filtroSede($admin,$sitios,'i.id_sucursal',$sede).$filtros.' ORDER BY s.nombre,p.nombre_comercial';
  $encabezados=['Sucursal','Código','Insumo','Existencia','Mínimo','Estado'];
  foreach($db->query($sql) as $r)$filas[]=[$r['sede'],$r['codigo'],$r['producto'],(int)$r['stock_actual'],(int)$r['stock_minimo'],
    (int)$r['stock_actual']===0?'Agotado':((int)$r['stock_actual']<=(int)$r['stock_minimo']?'Stock bajo':'Normal')];
}elseif($tipo==='alertas'){
  $filtros='';$cat=preg_match('/^Insumos (Descartables|Reutilizables)$/',$_GET['cat']??'')?$_GET['cat']:'';
  $suc=(int)($_GET['suc']??0);$usr=(int)($_GET['usr']??0);$venc=trim((string)($_GET['vencimiento']??''));
  if($cat!=='')$filtros.=' AND p.categoria='.$db->quote($cat);
  if($suc)$filtros.=' AND i.id_sucursal='.$suc;
  if($usr)$filtros.=' AND EXISTS(SELECT 1 FROM ingresos_insumos gu WHERE gu.id_sucursal=i.id_sucursal AND gu.id_producto=i.id_producto AND gu.id_usuario_registra='.$usr.')';
  if($venc!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$venc))$filtros.=' AND DATE(p.fecha_vencimiento)='.$db->quote($venc);
    elseif(preg_match('/^\d{4}-\d{2}$/',$venc))$filtros.=' AND DATE_FORMAT(p.fecha_vencimiento,\'%Y-%m\')='.$db->quote($venc);
  }
  $sql='SELECT s.nombre sede,p.codigo_interno codigo,p.nombre_comercial producto,i.stock_actual,i.stock_minimo,p.fecha_vencimiento FROM inventario_sucursal i JOIN sucursales s ON s.id_sucursal=i.id_sucursal JOIN insumos p ON p.id_producto=i.id_producto WHERE i.stock_actual<=i.stock_minimo'.filtroSede($admin,$sitios,'i.id_sucursal',$sede).$filtros.' ORDER BY i.stock_actual ASC,s.nombre';
  $encabezados=['Sucursal','Código','Insumo','Disponible','Mínimo','Nivel','Vencimiento'];
  foreach($db->query($sql) as $r)$filas[]=[$r['sede'],$r['codigo'],$r['producto'],(int)$r['stock_actual'],(int)$r['stock_minimo'],(int)$r['stock_actual']===0?'Crítico':'Bajo',$r['fecha_vencimiento']?date('d/m/Y',strtotime($r['fecha_vencimiento'])):'—'];
}elseif($tipo==='ingresos'){
  $filtros='';$cat=preg_match('/^Insumos (Descartables|Reutilizables)$/',$_GET['cat']??'')?$_GET['cat']:'';
  $suc=(int)($_GET['suc']??0);$usr=(int)($_GET['usr']??0);$fecha=trim((string)($_GET['fecha']??''));
  if($cat!=='')$filtros.=' AND p.categoria='.$db->quote($cat);
  if($suc)$filtros.=' AND g.id_sucursal='.$suc;
  if($usr)$filtros.=' AND g.id_usuario_registra='.$usr;
  if($areaF!=='')$filtros.=' AND u.area='.$db->quote($areaF);
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND DATE(g.fecha_ingreso)='.$db->quote($fecha);
    elseif(preg_match('/^\d{4}-\d{2}$/',$fecha))$filtros.=' AND DATE_FORMAT(g.fecha_ingreso,\'%Y-%m\')='.$db->quote($fecha);
  }
  $sql='SELECT g.fecha_ingreso,g.numero_ingreso,s.nombre sede,p.codigo_interno codigo,p.nombre_comercial insumo,g.cantidad,pr.nombre proveedor,g.fecha_vencimiento,CONCAT(u.nombre," ",u.apellido) registrador,u.area area FROM ingresos_insumos g JOIN sucursales s ON s.id_sucursal=g.id_sucursal JOIN insumos p ON p.id_producto=g.id_producto JOIN proveedores pr ON pr.id_proveedor=g.id_proveedor JOIN usuarios u ON u.id_usuario=g.id_usuario_registra WHERE 1=1'.filtroSede($admin,$sitios,'g.id_sucursal',$sede).$filtros.' ORDER BY g.fecha_ingreso DESC';
  $encabezados=['Fecha y hora','Número','Sucursal','Código','Insumo','Cantidad','Proveedor','Vencimiento','Registrado por','Área'];
  foreach($db->query($sql) as $r)$filas[]=[date('d/m/Y H:i',strtotime($r['fecha_ingreso'])),$r['numero_ingreso'],$r['sede'],$r['codigo'],$r['insumo'],(int)$r['cantidad'],$r['proveedor'],$r['fecha_vencimiento']?date('d/m/Y',strtotime($r['fecha_vencimiento'])):'—',$r['registrador']?:'—',$r['area']?:'—'];
}elseif($tipo==='salidas'){
  $filtros='';$cat=preg_match('/^Insumos (Descartables|Reutilizables)$/',$_GET['cat']??'')?$_GET['cat']:'';
  if($cat!=='')$filtros.=' AND p.categoria='.$db->quote($cat);
  $suc=(int)($_GET['suc']??0);$usr=(int)($_GET['usr']??0);$fecha=trim((string)($_GET['fecha']??''));
  if($suc)$filtros.=' AND sa.id_sucursal='.$suc;
  if($usr)$filtros.=' AND sa.id_usuario_envia='.$usr;
  if($areaF!=='')$filtros.=' AND u.area='.$db->quote($areaF);
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND DATE(sa.fecha_salida)='.$db->quote($fecha);
    elseif(preg_match('/^\d{4}-\d{2}$/',$fecha))$filtros.=' AND DATE_FORMAT(sa.fecha_salida,\'%Y-%m\')='.$db->quote($fecha);
  }
  $sql='SELECT sa.fecha_salida,sa.numero_salida,s.nombre sede,p.codigo_interno codigo,p.nombre_comercial insumo,sa.cantidad,CONCAT(u.nombre," ",u.apellido) sacado,sa.devuelto,sa.observaciones
        FROM salidas_inventario sa JOIN sucursales s ON s.id_sucursal=sa.id_sucursal
          JOIN insumos p ON p.id_producto=sa.id_producto
          JOIN usuarios u ON u.id_usuario=sa.id_usuario_envia
        WHERE 1=1'.filtroSede($admin,$sitios,'sa.id_sucursal',$sede).$filtros.' ORDER BY sa.fecha_salida DESC';
  $encabezados=['Fecha y hora','Número','Sucursal','Código','Insumo','Cantidad','Sacado por','Estado','Observaciones'];
  foreach($db->query($sql) as $r){
    $estado=$r['devuelto']===null?'No aplica':((int)$r['devuelto']?'Devuelto':'No devuelto');
    $filas[]=[date('d/m/Y H:i',strtotime($r['fecha_salida'])),$r['numero_salida'],$r['sede'],$r['codigo'],$r['insumo'],(int)$r['cantidad'],$r['sacado'],$estado,$r['observaciones']?:'—'];
  }
}elseif($tipo==='devoluciones'){
  $filtros='';$suc=ctype_digit((string)($_GET['suc']??''))?(int)$_GET['suc']:0;
  $prod=ctype_digit((string)($_GET['prod']??''))?(int)$_GET['prod']:0;
  $areas=$db->query("SELECT DISTINCT area FROM usuarios WHERE area IS NOT NULL AND area<>''")->fetchAll(PDO::FETCH_COLUMN);
  $va=$_GET['area']??'';$area=in_array($va,$areas,true)?$va:'';
  $fecha=trim((string)($_GET['fecha']??''));if(!preg_match('/^\d{4}-\d{2}(-\d{2})?$/',$fecha))$fecha='';
  if($suc)$filtros.=' AND sa.id_sucursal='.$suc;
  if($prod)$filtros.=' AND sa.id_producto='.$prod;
  if($area!=='')$filtros.=' AND u.area='.$db->quote($area);
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND DATE(sa.fecha_devolucion)='.$db->quote($fecha);
    else $filtros.=' AND DATE_FORMAT(sa.fecha_devolucion,\'%Y-%m\')='.$db->quote($fecha);
  }
  $sql='SELECT sa.fecha_devolucion,sa.numero_salida,s.nombre sede,p.codigo_interno codigo,p.nombre_comercial insumo,sa.cantidad_devuelta,u.correo devuelto_por,u.area area,sa.observaciones_devolucion FROM salidas_inventario sa JOIN sucursales s ON s.id_sucursal=sa.id_sucursal JOIN insumos p ON p.id_producto=sa.id_producto LEFT JOIN usuarios u ON u.id_usuario=sa.id_usuario_devuelve WHERE sa.devuelta=1'.filtroSede($admin,$sitios,'sa.id_sucursal',$sede).$filtros.' ORDER BY sa.fecha_devolucion DESC';
  $encabezados=['Fecha devolución','Número','Sucursal','Código','Insumo','Devuelto','Área','Registrado por','Observaciones'];
  foreach($db->query($sql) as $r)$filas[]=[date('d/m/Y H:i',strtotime($r['fecha_devolucion'])),$r['numero_salida'],$r['sede'],$r['codigo'],$r['insumo'],(int)$r['cantidad_devuelta'],$r['area']?:'—',$r['devuelto_por']?:'—',$r['observaciones_devolucion']?:'—'];
}else{
  $filtros='';$cat=preg_match('/^Insumos (Descartables|Reutilizables)$/',$_GET['cat']??'')?$_GET['cat']:'';
  $suc=(int)($_GET['suc']??0);$usr=(int)($_GET['usr']??0);$fecha=trim((string)($_GET['fecha']??''));
  if($cat!=='')$filtros.=' AND p.categoria='.$db->quote($cat);
  if($suc)$filtros.=' AND a.id_sucursal='.$suc;
  if($usr)$filtros.=' AND a.id_usuario_responsable='.$usr;
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND DATE(a.fecha_aprobacion)='.$db->quote($fecha);
    elseif(preg_match('/^\d{4}-\d{2}$/',$fecha))$filtros.=' AND DATE_FORMAT(a.fecha_aprobacion,\'%Y-%m\')='.$db->quote($fecha);
  }
  $sql='SELECT a.fecha_aprobacion,a.numero_ajuste,s.nombre sede,p.codigo_interno codigo,p.nombre_comercial insumo,a.cantidad_enviada,CONCAT(ur.nombre," ",ur.apellido) solicitante,CONCAT(ua.nombre," ",ua.apellido) aprobador FROM ajustes_inventario a JOIN ajustes_inventario_detalle d USING(id_ajuste) JOIN sucursales s ON s.id_sucursal=a.id_sucursal JOIN insumos p ON p.id_producto=d.id_producto JOIN usuarios ur ON ur.id_usuario=a.id_usuario_responsable LEFT JOIN usuarios ua ON ua.id_usuario=a.id_usuario_aprueba WHERE a.estado=\'Confirmado\''.filtroSede($admin,$sitios,'a.id_sucursal',$sede).$filtros.' ORDER BY a.fecha_aprobacion DESC';
  $encabezados=['Fecha y hora','Número','Sucursal','Código','Insumo','Enviado','Solicitado por','Aprobado por'];
  foreach($db->query($sql) as $r)$filas[]=[date('d/m/Y H:i',strtotime($r['fecha_aprobacion'])),$r['numero_ajuste'],$r['sede'],$r['codigo'],$r['insumo'],(int)$r['cantidad_enviada'],$r['solicitante'],$r['aprobador']?:'—'];
}
?>
<?php
$miArea=$_SESSION['area']??'';
if($miArea==='' && !empty($_SESSION['uid'])){$qa=$db->prepare('SELECT area FROM usuarios WHERE id_usuario=?');$qa->execute([(int)$_SESSION['uid']]);$miArea=(string)$qa->fetchColumn();}
$reportadoPor=trim(($_SESSION['nombre']??'—').($miArea!==''?' · '.$miArea:''));
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title><?=h($tipos[$tipo][0])?></title>
<style>body{font-family:Arial,sans-serif;padding:24px;color:#222;max-width:1000px;margin:0 auto}
table{border-collapse:collapse;width:100%}
td,th{border:1px solid #ccc;padding:7px;font-size:12px;text-align:left}th{background:#e6f0f4}
.rep-header{display:flex;align-items:flex-start;gap:14px}
.rep-header img{width:92px;height:auto;flex:none}
.rep-datos{flex:1;text-align:right;font-size:13px;line-height:1.4;color:#232d37}
.rep-datos b{display:block;font-size:26px;color:#0f3a64;letter-spacing:.5px;line-height:1.1;margin-bottom:2px}
.rep-linea{display:flex;align-items:center;justify-content:flex-end;gap:7px}
.rep-ico{width:8px;height:8px;border-radius:50%;display:inline-block;flex:none}
.rep-barra{display:flex;height:6px;margin:10px 0 18px}
.rep-barra i{flex:1}
.rep-barra i:nth-child(1){background:#0d2b45}.rep-barra i:nth-child(2){background:#1b4f72}
.rep-barra i:nth-child(3){background:#5b9bc4}.rep-barra i:nth-child(4){background:#9aa9b5}
h1{font-size:23px;color:#333;font-weight:600;text-align:center;margin:0 0 6px}
.rep-meta{font-size:13px;color:#555;text-align:center;margin:0 0 2px}
.no-print{margin-bottom:12px}@media print{.no-print{display:none}}</style></head><body>
<div class="no-print"><button onclick="window.print()">Imprimir</button></div>
<header class="rep-header"><img src="assets/img/logo-home.png" alt="SABIMEDIC">
 <div class="rep-datos"><b>SABIMEDIC JESUS</b>
  <div class="rep-linea"><span class="rep-ico" style="background:#6e7e8e"></span>NIT: 01 95747234</div>
  <div class="rep-linea"><span class="rep-ico" style="background:#5a8caf"></span>TEL: 52-32210 &middot; CEL: 75573730</div>
  <div class="rep-linea"><span class="rep-ico" style="background:#6e7e8e"></span>ORURO - BOLIVIA</div>
 </div>
</header>
<div class="rep-barra"><i></i><i></i><i></i><i></i></div>
<h1><?=h($tipos[$tipo][0])?></h1>
<p class="rep-meta">Generado: <?=date('d/m/Y H:i')?><?=$sede?' &middot; Sucursal filtrada':''?></p>
<p class="rep-meta">Reportado por: <?=h($reportadoPor)?></p>
<table><thead><tr><?php foreach($encabezados as $cab):?><th><?=h($cab)?></th><?php endforeach?></tr></thead><tbody>
<?php if(!$filas):?><tr><td colspan="<?=count($encabezados)?>">No hay registros con los filtros seleccionados.</td></tr><?php endif;?>
<?php foreach($filas as $fila):?><tr><?php foreach($fila as $c):?><td><?=h($c)?></td><?php endforeach?></tr><?php endforeach?>
</tbody></table></body></html>
