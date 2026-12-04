<?php
/**
 * Reportes en PDF de SABIMEDIC JESUS.
 * Uso: exportar.php?tipo=existencias|alertas|ingresos[&sede=ID]
 * Respeta el rol del usuario y las sucursales asignadas. No modifica la base de datos.
 */
session_start();
require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/security.php';
require_once __DIR__.'/includes/fpdf/fpdf.php';
if(empty($_SESSION['uid'])){header('Location: sistema.php');exit;}
$db=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
require_reportes($db);

$tipos=[
  'existencias'=>['Existencias por sucursal','inventario'],
  'alertas'=>['Alertas de stock crítico y bajo','alertas'],
  'ingresos'=>['Reporte de ingresos','reportes'],
  'aprobados'=>['Insumos aprobados','reportes'],
  'salidas'=>['Salidas registradas','reportes'],
  'devoluciones'=>['Devoluciones registradas','reportes'],
  'sucursal'=>['Reporte de sucursal','reportes'],
  'areas'=>['Reportes por área','reportes'],
  'comparativa'=>['Comparación de existencias','reportes'],
  'movimientos'=>['Movimientos por sucursal','reportes'],
];
$tipo=$_GET['tipo']??'existencias';
if(!isset($tipos[$tipo])){http_response_code(400);die('Reporte no válido.');}
[$titulo,$modulo]=$tipos[$tipo];
if($tipo==='comparativa'&&!is_operador($db)){http_response_code(403);die('La comparación entre sucursales es solo para administración y almacenero.');}
require_module($db,$modulo);

$admin=is_operador($db);
$sitios=$admin?allowed_sites($db):[];
if(!$admin){$su=sucursal_del_usuario($db);$sitios=$su?[(int)$su['id_sucursal']]:[];}
$sede=(int)($_GET['sede']??0);
$areasLista=$db->query("SELECT DISTINCT area FROM usuarios WHERE area<>'' ORDER BY area")->fetchAll(PDO::FETCH_COLUMN);
$va=$_GET['area']??'';$areaF=in_array($va,$areasLista,true)?$va:'';

/** Filtro de sede: el administrador ve todo; los demás solo sus sucursales asignadas. */
function filtroSede($admin,$sitios,$campo,$sede){
  if(!$admin){ if(!$sitios) return ' AND 1=0'; $f=' AND '.$campo.' IN ('.implode(',',$sitios).')'; }
  else $f='';
  if($sede) $f.=' AND '.$campo.'='.(int)$sede;
  return $f;
}

$encabezados=[]; $filas=[]; $anchos=[]; $resumen=[]; $orientacion='L';

if($tipo==='comparativa'){
  $sucs=$db->query("SELECT id_sucursal,nombre FROM sucursales WHERE estado='Activa' ORDER BY nombre")->fetchAll();
  $encabezados=['Código','Insumo'];$anchos=[26,58];
  foreach($sucs as $sc){$encabezados[]=$sc['nombre'];$anchos[]=30;}
  $encabezados[]='Total';$anchos[]=22;
  $sql='SELECT i.codigo_interno codigo,i.nombre_comercial insumo,iv.id_sucursal,SUM(iv.stock_actual) stock
        FROM inventario_sucursal iv JOIN insumos i ON i.id_producto=iv.id_producto
          JOIN sucursales s ON s.id_sucursal=iv.id_sucursal
        WHERE 1=1'.filtroSede($admin,$sitios,'iv.id_sucursal',$sede).'
        GROUP BY i.id_producto,iv.id_sucursal ORDER BY i.nombre_comercial';
  $mapa=[];
  foreach($db->query($sql) as $r){$k=$r['codigo'].'|'.$r['insumo'];$mapa[$k][(int)$r['id_sucursal']]=(int)$r['stock'];}
  foreach($mapa as $k=>$stocks){
    $partes=explode('|',$k,2);$fila=[$partes[0],$partes[1]];$total=0;
    foreach($sucs as $sc){$v=(int)($stocks[(int)$sc['id_sucursal']]??0);$fila[]=$v;$total+=$v;}
    $fila[]=$total;$filas[]=$fila;
  }
  $resumen=['Insumos'=>count($filas),'Sucursales'=>count($sucs)];
}
elseif($tipo==='movimientos'){
  $filtros='';$suc=(int)($_GET['suc']??0);$usr=(int)($_GET['usr']??0);$fecha=trim((string)($_GET['fecha']??''));
  if($suc)$filtros.=' AND m.id_sucursal='.$suc;
  if($usr)$filtros.=' AND m.id_usuario='.$usr;
  if($areaF!=='')$filtros.=' AND u.area='.$db->quote($areaF);
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND DATE(m.fecha_movimiento)='.$db->quote($fecha);
    elseif(preg_match('/^\d{4}-\d{2}$/',$fecha))$filtros.=' AND DATE_FORMAT(m.fecha_movimiento,\'%Y-%m\')='.$db->quote($fecha);
  }
  $sql='SELECT m.fecha_movimiento,m.tipo_movimiento,s.nombre sede,u.area area,CONCAT(u.nombre," ",u.apellido) usuario,
          i.codigo_interno codigo,i.nombre_comercial insumo,m.cantidad,m.stock_anterior,m.stock_posterior,m.motivo
        FROM movimientos_inventario m JOIN sucursales s ON s.id_sucursal=m.id_sucursal
          JOIN insumos i ON i.id_producto=m.id_producto
          LEFT JOIN usuarios u ON u.id_usuario=m.id_usuario
        WHERE 1=1'.filtroSede($admin,$sitios,'m.id_sucursal',$sede).$filtros.' ORDER BY m.fecha_movimiento DESC';
  $encabezados=['Fecha y hora','Tipo','Sucursal','Área','Usuario','Código','Insumo','Cantidad','Stock anterior','Stock posterior','Motivo'];
  $anchos=[34,26,38,38,44,24,58,20,24,24,60];
  foreach($db->query($sql) as $r)
    $filas[]=[date('d/m/Y H:i',strtotime($r['fecha_movimiento'])),$r['tipo_movimiento'],$r['sede'],$r['area']?:'—',$r['usuario']?:'—',$r['codigo'],$r['insumo'],(int)$r['cantidad'],(int)$r['stock_anterior'],(int)$r['stock_posterior'],$r['motivo']?:'—'];
  $resumen=['Movimientos'=>count($filas)];
}
elseif($tipo==='areas'){
  $filtros='';$fecha=trim((string)($_GET['fecha']??''));
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND DATE(g.fecha_ingreso)='.$db->quote($fecha);
    elseif(preg_match('/^\d{4}-\d{2}$/',$fecha))$filtros.=' AND DATE_FORMAT(g.fecha_ingreso,\'%Y-%m\')='.$db->quote($fecha);
  }
  if($areaF!=='')$filtros.=' AND u.area='.$db->quote($areaF);
  $sql='SELECT s.nombre sede,u.area area,COUNT(*) ingresos,SUM(g.cantidad) unidades
        FROM ingresos_insumos g JOIN sucursales s ON s.id_sucursal=g.id_sucursal
          JOIN usuarios u ON u.id_usuario=g.id_usuario_registra
        WHERE 1=1'.filtroSede($admin,$sitios,'g.id_sucursal',$sede).$filtros.'
        GROUP BY s.nombre,u.area ORDER BY s.nombre,u.area';
  $encabezados=['Sucursal','Área','Ingresos','Unidades'];$anchos=[50,60,26,26];
  $totalUnidades=0;
  foreach($db->query($sql) as $r){
    $filas[]=[$r['sede'],$r['area'],(int)$r['ingresos'],(int)$r['unidades']];
    $totalUnidades+=(int)$r['unidades'];
  }
  $resumen=['Áreas reportadas'=>count($filas),'Unidades'=>$totalUnidades];
}
elseif($tipo==='sucursal'){
  // Este reporte siempre corresponde a una sola sucursal.
  if($sede<=0){http_response_code(400);die('Seleccione una sucursal para generar el reporte.');}
  $q=$db->prepare('SELECT id_sucursal,nombre,direccion,telefono,estado,fecha_creacion FROM sucursales WHERE id_sucursal=? LIMIT 1');
  $q->execute([$sede]);
  $s=$q->fetch();
  if(!$s){http_response_code(404);die('La sucursal seleccionada no existe.');}
  // Administrador puede consultar cualquier sucursal. Los demás roles quedan
  // limitados a las sucursales que tienen autorizadas.
  if(!is_admin($db) && !in_array($sede,allowed_sites($db),true)){
    http_response_code(403);die('No tiene permiso para consultar esa sucursal.');
  }
  $encabezados=['ID de sucursal','Nombre','Dirección','Teléfono','Estado','Fecha de creación'];
  $anchos=[25,48,65,32,25,43];
  $fechaCreacion=$s['fecha_creacion']?date('d/m/Y H:i',strtotime($s['fecha_creacion'])):'—';
  $filas[]=[(int)$s['id_sucursal'],$s['nombre'],$s['direccion'],$s['telefono']?:'—',$s['estado'],$fechaCreacion];
  $resumen=['Sucursales reportadas'=>1,'Sucursal'=>$s['nombre']];
}
elseif($tipo==='existencias'){
  $filtros='';
  $cat=preg_match('/^Insumos (Descartables|Reutilizables)$/',$_GET['cat']??'')?$_GET['cat']:'';
  $fecha=trim((string)($_GET['fecha']??''));
  $suc=(int)($_GET['suc']??0);
  $usr=(int)($_GET['usr']??0);
  $fechaSalida=trim((string)($_GET['fechasalida']??''));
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
  $anchos=[50,28,100,28,25,30];
  $crit=0;$bajo=0;
  foreach($db->query($sql) as $r){
    $est=(int)$r['stock_actual']===0?'Agotado':((int)$r['stock_actual']<=(int)$r['stock_minimo']?'Stock bajo':'Normal');
    if($est==='Agotado')$crit++; elseif($est==='Stock bajo')$bajo++;
    $filas[]=[$r['sede'],$r['codigo'],$r['producto'],(int)$r['stock_actual'],(int)$r['stock_minimo'],$est];
  }
  $resumen=['Registros'=>count($filas),'Agotados'=>$crit,'Stock bajo'=>$bajo];
}
elseif($tipo==='alertas'){
  $filtros='';
  $cat=preg_match('/^Insumos (Descartables|Reutilizables)$/',$_GET['cat']??'')?$_GET['cat']:'';
  $suc=(int)($_GET['suc']??0);
  $usr=(int)($_GET['usr']??0);
  $venc=trim((string)($_GET['vencimiento']??''));
  $prod=ctype_digit((string)($_GET['prod']??''))?(int)$_GET['prod']:0;
  $disp=ctype_digit((string)($_GET['disp']??''))?(int)$_GET['disp']:'';
  $min=ctype_digit((string)($_GET['min']??''))?(int)$_GET['min']:'';
  $nv=$_GET['nivel']??'';$nivel=in_array($nv,['','Agotado','Bajo'],true)?$nv:'';
  if($cat!=='')$filtros.=' AND p.categoria='.$db->quote($cat);
  if($suc)$filtros.=' AND i.id_sucursal='.$suc;
  if($prod)$filtros.=' AND i.id_producto='.$prod;
  if($disp!=='')$filtros.=' AND i.stock_actual='.(int)$disp;
  if($min!=='')$filtros.=' AND i.stock_minimo='.(int)$min;
  if($nivel==='Agotado')$filtros.=' AND i.stock_actual=0';
  if($nivel==='Bajo')$filtros.=' AND i.stock_actual>0';
  if($usr)$filtros.=' AND EXISTS(SELECT 1 FROM ingresos_insumos gu WHERE gu.id_sucursal=i.id_sucursal AND gu.id_producto=i.id_producto AND gu.id_usuario_registra='.$usr.')';
  if($venc!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$venc))$filtros.=' AND DATE(p.fecha_vencimiento)='.$db->quote($venc);
    elseif(preg_match('/^\d{4}-\d{2}$/',$venc))$filtros.=' AND DATE_FORMAT(p.fecha_vencimiento,\'%Y-%m\')='.$db->quote($venc);
  }
  $sql='SELECT s.nombre sede,p.codigo_interno codigo,p.nombre_comercial producto,i.stock_actual,i.stock_minimo,p.fecha_vencimiento
        FROM inventario_sucursal i JOIN sucursales s ON s.id_sucursal=i.id_sucursal JOIN insumos p ON p.id_producto=i.id_producto
        WHERE i.stock_actual<=i.stock_minimo'.filtroSede($admin,$sitios,'i.id_sucursal',$sede).$filtros.' ORDER BY i.stock_actual ASC,s.nombre';
  $encabezados=['Sucursal','Código','Insumo','Disponible','Mínimo','Nivel','Vencimiento'];
  $anchos=[50,28,100,28,25,30,30];
  foreach($db->query($sql) as $r){
    $nivel=(int)$r['stock_actual']===0?'Crítico (agotado)':'Bajo';
    $filas[]=[$r['sede'],$r['codigo'],$r['producto'],(int)$r['stock_actual'],(int)$r['stock_minimo'],$nivel,$r['fecha_vencimiento']?date('d/m/Y',strtotime($r['fecha_vencimiento'])):'—'];
  }
  $resumen=['Insumos en alerta'=>count($filas)];
}
elseif($tipo==='ingresos'){
  $filtros='';
  $cat=preg_match('/^Insumos (Descartables|Reutilizables)$/',$_GET['cat']??'')?$_GET['cat']:'';
  $suc=(int)($_GET['suc']??0);$usr=(int)($_GET['usr']??0);$fecha=trim((string)($_GET['fecha']??''));
  if($cat!=='')$filtros.=' AND i.categoria='.$db->quote($cat);
  if($suc)$filtros.=' AND g.id_sucursal='.$suc;
  if($usr)$filtros.=' AND g.id_usuario_registra='.$usr;
  if($areaF!=='')$filtros.=' AND u.area='.$db->quote($areaF);
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND DATE(g.fecha_ingreso)='.$db->quote($fecha);
    elseif(preg_match('/^\d{4}-\d{2}$/',$fecha))$filtros.=' AND DATE_FORMAT(g.fecha_ingreso,\'%Y-%m\')='.$db->quote($fecha);
  }
  $sql='SELECT g.fecha_ingreso,g.numero_ingreso,s.nombre sede,i.codigo_interno codigo,i.nombre_comercial insumo,
          g.cantidad,pr.nombre proveedor,g.fecha_vencimiento,CONCAT(u.nombre," ",u.apellido) registrador,u.area area
        FROM ingresos_insumos g JOIN sucursales s ON s.id_sucursal=g.id_sucursal
          JOIN insumos i ON i.id_producto=g.id_producto
          JOIN proveedores pr ON pr.id_proveedor=g.id_proveedor
           JOIN usuarios u ON u.id_usuario=g.id_usuario_registra
        WHERE 1=1'.filtroSede($admin,$sitios,'g.id_sucursal',$sede).$filtros.' ORDER BY g.fecha_ingreso DESC';
  $encabezados=['Fecha y hora','Número','Sucursal','Código','Insumo','Cantidad','Proveedor','Vencimiento','Registrado por','Área'];
  $anchos=[34,40,38,24,56,20,50,24,44,40];
  $total=0;
  foreach($db->query($sql) as $r){
    $total+=(int)$r['cantidad'];
    $filas[]=[date('d/m/Y H:i',strtotime($r['fecha_ingreso'])),$r['numero_ingreso'],$r['sede'],$r['codigo'],
      $r['insumo'],(int)$r['cantidad'],$r['proveedor'],$r['fecha_vencimiento']?date('d/m/Y',strtotime($r['fecha_vencimiento'])):'—',$r['registrador']?:'—',$r['area']?:'—'];
  }
  $resumen=['Ingresos'=>count($filas),'Unidades ingresadas'=>$total];
}
elseif($tipo==='aprobados'){
  $filtros='';
  $cat=preg_match('/^Insumos (Descartables|Reutilizables)$/',$_GET['cat']??'')?$_GET['cat']:'';
  $suc=(int)($_GET['suc']??0);$usr=(int)($_GET['usr']??0);$fecha=trim((string)($_GET['fecha']??''));
  if($cat!=='')$filtros.=' AND p.categoria='.$db->quote($cat);
  if($suc)$filtros.=' AND a.id_sucursal='.$suc;
  if($usr)$filtros.=' AND a.id_usuario_responsable='.$usr;
  if($areaF!=='')$filtros.=' AND ur.area='.$db->quote($areaF);
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND DATE(a.fecha_aprobacion)='.$db->quote($fecha);
    elseif(preg_match('/^\d{4}-\d{2}$/',$fecha))$filtros.=' AND DATE_FORMAT(a.fecha_aprobacion,\'%Y-%m\')='.$db->quote($fecha);
  }
  $sql='SELECT a.fecha_aprobacion,a.numero_ajuste,s.nombre sede,p.codigo_interno codigo,p.nombre_comercial insumo,
          a.cantidad_enviada,CONCAT(ur.nombre," ",ur.apellido) solicitante,CONCAT(ua.nombre," ",ua.apellido) aprobador
        FROM ajustes_inventario a JOIN ajustes_inventario_detalle d USING(id_ajuste)
          JOIN sucursales s ON s.id_sucursal=a.id_sucursal
          JOIN insumos p ON p.id_producto=d.id_producto
          JOIN usuarios ur ON ur.id_usuario=a.id_usuario_responsable
          LEFT JOIN usuarios ua ON ua.id_usuario=a.id_usuario_aprueba
        WHERE a.estado=\'Confirmado\''.filtroSede($admin,$sitios,'a.id_sucursal',$sede).$filtros.' ORDER BY a.fecha_aprobacion DESC';
  $encabezados=['Fecha y hora','Número','Sucursal','Código','Insumo','Enviado','Solicitado por','Aprobado por'];
  $anchos=[34,44,42,26,60,22,50,50];
  $total=0;
  foreach($db->query($sql) as $r){
    $total+=(int)$r['cantidad_enviada'];
    $filas[]=[date('d/m/Y H:i',strtotime($r['fecha_aprobacion'])),$r['numero_ajuste'],$r['sede'],$r['codigo'],
      $r['insumo'],(int)$r['cantidad_enviada'],$r['solicitante'],$r['aprobador']?:'—'];
  }
  $resumen=['Aprobaciones'=>count($filas),'Unidades enviadas'=>$total];
}
elseif($tipo==='salidas'){
  $filtros='';
  $cat=preg_match('/^Insumos (Descartables|Reutilizables)$/',$_GET['cat']??'')?$_GET['cat']:'';
  if($cat!=='')$filtros.=' AND p.categoria='.$db->quote($cat);
  $suc=(int)($_GET['suc']??0);
  $usr=(int)($_GET['usr']??0);
  $fecha=trim((string)($_GET['fecha']??''));
  if($suc)$filtros.=' AND sa.id_sucursal='.$suc;
  if($usr)$filtros.=' AND sa.id_usuario_envia='.$usr;
  if($areaF!=='')$filtros.=' AND u.area='.$db->quote($areaF);
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND DATE(sa.fecha_salida)='.$db->quote($fecha);
    elseif(preg_match('/^\d{4}-\d{2}$/',$fecha))$filtros.=' AND DATE_FORMAT(sa.fecha_salida,\'%Y-%m\')='.$db->quote($fecha);
  }
  $sql='SELECT sa.fecha_salida,sa.numero_salida,s.nombre sede,p.codigo_interno codigo,p.nombre_comercial insumo,sa.cantidad,
          CONCAT(u.nombre," ",u.apellido) sacado,sa.devuelto,sa.observaciones
        FROM salidas_inventario sa JOIN sucursales s ON s.id_sucursal=sa.id_sucursal
          JOIN insumos p ON p.id_producto=sa.id_producto
          JOIN usuarios u ON u.id_usuario=sa.id_usuario_envia
        WHERE 1=1'.filtroSede($admin,$sitios,'sa.id_sucursal',$sede).$filtros.' ORDER BY sa.fecha_salida DESC';
  $encabezados=['Fecha y hora','Número','Sucursal','Código','Insumo','Cantidad','Sacado por','Estado','Observaciones'];
  $anchos=[36,46,42,26,64,22,52,28,60];
  $total=0;
  foreach($db->query($sql) as $r){
    $total+=(int)$r['cantidad'];
    $estado=$r['devuelto']===null?'No aplica':((int)$r['devuelto']?'Devuelto':'No devuelto');
    $filas[]=[date('d/m/Y H:i',strtotime($r['fecha_salida'])),$r['numero_salida'],$r['sede'],$r['codigo'],$r['insumo'],(int)$r['cantidad'],$r['sacado'],$estado,$r['observaciones']?:'—'];
  }
  $resumen=['Salidas'=>count($filas),'Unidades sacadas'=>$total];
}
elseif($tipo==='devoluciones'){
  $filtros='';
  $suc=ctype_digit((string)($_GET['suc']??''))?(int)$_GET['suc']:0;
  $prod=ctype_digit((string)($_GET['prod']??''))?(int)$_GET['prod']:0;
  $areas=$db->query("SELECT DISTINCT area FROM usuarios WHERE area IS NOT NULL AND area<>''")->fetchAll(PDO::FETCH_COLUMN);
  $va=$_GET['area']??'';$area=in_array($va,$areas,true)?$va:'';
  $fecha=trim((string)($_GET['fecha']??''));
  if(!preg_match('/^\d{4}-\d{2}(-\d{2})?$/',$fecha))$fecha='';
  if($suc)$filtros.=' AND sa.id_sucursal='.$suc;
  if($prod)$filtros.=' AND sa.id_producto='.$prod;
  if($area!=='')$filtros.=' AND u.area='.$db->quote($area);
  if($fecha!==''){
    if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fecha))$filtros.=' AND DATE(sa.fecha_devolucion)='.$db->quote($fecha);
    else $filtros.=' AND DATE_FORMAT(sa.fecha_devolucion,\'%Y-%m\')='.$db->quote($fecha);
  }
  $sql='SELECT sa.fecha_devolucion,sa.numero_salida,s.nombre sede,p.codigo_interno codigo,p.nombre_comercial insumo,
          sa.cantidad_devuelta,sa.fecha_salida,u.correo devuelto_por,u.area area,sa.observaciones_devolucion
        FROM salidas_inventario sa JOIN sucursales s ON s.id_sucursal=sa.id_sucursal
          JOIN insumos p ON p.id_producto=sa.id_producto
          LEFT JOIN usuarios u ON u.id_usuario=sa.id_usuario_devuelve
        WHERE sa.devuelta=1'.filtroSede($admin,$sitios,'sa.id_sucursal',$sede).$filtros.' ORDER BY sa.fecha_devolucion DESC';
  $encabezados=['Fecha devolución','Número salida','Sucursal','Código','Insumo','Devuelto','Área','Registrado por','Observaciones'];
  $anchos=[34,46,42,26,64,22,48,48,60];
  $total=0;
  foreach($db->query($sql) as $r){
    $total+=(int)$r['cantidad_devuelta'];
    $filas[]=[date('d/m/Y H:i',strtotime($r['fecha_devolucion'])),$r['numero_salida'],$r['sede'],$r['codigo'],$r['insumo'],(int)$r['cantidad_devuelta'],$r['area']?:'—',$r['devuelto_por']?:'—',$r['observaciones_devolucion']?:'—'];
  }
  $resumen=['Devoluciones'=>count($filas),'Unidades devueltas'=>$total];
}
/** Texto compatible con las fuentes básicas de FPDF (Latin-1). */
function tx($s){return mb_convert_encoding((string)$s,'ISO-8859-1','UTF-8');}

/** Recorta el texto para que quepa en la celda medida en mm (sin usar caracteres fuera de Latin-1). */
function ajustar($pdf,$texto,$ancho){
  $t=tx($texto);
  if($pdf->GetStringWidth($t)<=$ancho) return $t;
  while(mb_strlen($t,'ISO-8859-1')>1 && $pdf->GetStringWidth($t.'..')>$ancho){ $t=mb_substr($t,0,-1,'ISO-8859-1'); }
  return $t.'..';
}

class ReportePDF extends FPDF{
  public $titulo='';public $subtitulo='';public $reportadoPor='';
  function Header(){
    // Logo a la izquierda y razón social a la derecha (diseño de recibo SABIMEDIC).
    $logo=__DIR__.'/assets/img/logo-home.png';
    if(file_exists($logo)) $this->Image($logo,10,7,27);
    $this->SetXY(42,8); $this->SetFont('Helvetica','B',18); $this->SetTextColor(15,58,100);
    $this->Cell(0,10,tx('SABIMEDIC JESUS'),0,1,'R');

    $datos=[
      ['NIT: 01 95747234',[110,126,142]],
      ['TEL: 52-32210  ·  CEL: 75573730',[90,140,175]],
      ['ORURO - BOLIVIA',[110,126,142]],
    ];
    $this->SetFont('Helvetica','',9);
    $y=19;
    foreach($datos as $d){
      $txt=tx($d[0]);$ancho=$this->GetStringWidth($txt);
      $this->SetFillColor($d[1][0],$d[1][1],$d[1][2]);
      $this->Rect(287-$ancho-4,$y+1,1.8,1.8,'F');
      $this->SetXY(150,$y);$this->SetTextColor(35,45,55);
      $this->Cell(137,4,$txt,0,1,'R');
      $y+=5;
    }

    // Barra de colores corporativa.
    $anchos=[70,70,70,67];
    $colores=[[13,43,69],[27,79,114],[91,155,196],[154,169,181]];
    $x=10;
    foreach($anchos as $i=>$w){
      $this->SetFillColor($colores[$i][0],$colores[$i][1],$colores[$i][2]);
      $this->Rect($x,36,$w,1.8,'F');$x+=$w;
    }

    // Título del reporte, centrado y con la misma jerarquía visual en todos.
    $this->SetXY(10,43);$this->SetTextColor(51,51,51);
    $this->SetFont('Helvetica','B',16);$this->Cell(0,8,tx($this->titulo),0,1,'C');
    $this->SetFont('Helvetica','',9);$this->SetTextColor(95,95,95);
    $this->Cell(0,5,tx($this->subtitulo),0,1,'C');
    if($this->reportadoPor!==''){
      $this->SetFont('Helvetica','',9);$this->SetTextColor(70,70,70);
      $this->Cell(0,5,tx('Reportado por: '.$this->reportadoPor),0,1,'C');
    }
    $this->Ln(2);
  }
  function Footer(){
    $this->SetY(-12); $this->SetFont('Helvetica','',8); $this->SetTextColor(120,130,140);
    $this->Cell(0,6,tx('Sistema de control de insumos - Página ').$this->PageNo().' de {nb}',0,0,'C');
  }
}

$pdf=new ReportePDF($orientacion,'mm','A4');
$pdf->AliasNbPages();
$miArea=$_SESSION['area']??'';
if($miArea==='' && !empty($_SESSION['uid'])){
  $qa=$db->prepare('SELECT area FROM usuarios WHERE id_usuario=?');$qa->execute([(int)$_SESSION['uid']]);$miArea=(string)$qa->fetchColumn();
}
$pdf->titulo=$titulo;
$pdf->subtitulo='Generado: '.date('d/m/Y H:i');
$pdf->reportadoPor=trim(($_SESSION['nombre']??'—').($miArea!==''?' · '.$miArea:''));
$pdf->SetMargins(10,66,10);
$pdf->AddPage();

/* Resumen */
$pdf->SetFont('Helvetica','B',10); $pdf->SetTextColor(11,107,120);
$pdf->Cell(0,6,tx('Resumen'),0,1);
$pdf->SetFont('Helvetica','',10); $pdf->SetTextColor(30,46,59);
foreach($resumen as $k=>$v){ $pdf->Cell(60,6,tx($k.':'),0,0); $pdf->SetFont('Helvetica','B',10); $pdf->Cell(40,6,tx($v),0,1); $pdf->SetFont('Helvetica','',10); }
$pdf->Ln(3);

/* Tabla */
$pdf->SetFillColor(230,240,244); $pdf->SetTextColor(30,46,59); $pdf->SetDrawColor(200,215,224);
$pdf->SetFont('Helvetica','B',9);
foreach($encabezados as $i=>$h) $pdf->Cell($anchos[$i],7,tx($h),1,0,'L',true);
$pdf->Ln();
$pdf->SetFont('Helvetica','',8.5);
$zebra=false;
if(!$filas){ $pdf->Cell(array_sum($anchos),8,tx('No hay registros con los filtros seleccionados.'),1,1,'C'); }
foreach($filas as $fila){
  $pdf->SetFillColor($zebra?246:255,$zebra?250:255,$zebra?252:255);
  foreach($fila as $i=>$c){
    $txt=ajustar($pdf,(string)$c,$anchos[$i]-2);
    $align=is_numeric($c)?'R':'L';
    $pdf->Cell($anchos[$i],6,$txt,1,0,$align,true);
  }
  $pdf->Ln(); $zebra=!$zebra;
}

$nombreArchivo=$tipo.'-'.date('Ymd-His').'.pdf';
$pdf->Output('D',$nombreArchivo);
