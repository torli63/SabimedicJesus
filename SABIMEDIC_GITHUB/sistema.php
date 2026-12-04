<?php
session_start(); require_once __DIR__.'/config/db.php'; require_once __DIR__.'/includes/security.php';
try{$db=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}catch(Throwable $e){die('No se pudo conectar a bdsabimedicjesus. Importe bdsabimedicjesus.sql y ejecute instalar.php.');}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function fmtDur($seg){$seg=max(0,(int)$seg);$h=floor($seg/3600);$m=floor(($seg%3600)/60);$s=$seg%60;return $h>0?$h.' h '.$m.' min':($m>0?$m.' min '.$s.' s':$s.' s');}
if(isset($_GET['salir'])){if(!empty($_SESSION['id_sesion'])){$q=$db->prepare('UPDATE sesiones_usuario SET fecha_fin=NOW(),activa=0 WHERE id_sesion=? AND activa=1');$q->execute([(int)$_SESSION['id_sesion']]);}session_destroy();header('Location: sistema.php');exit;}
close_inactive_sessions($db,15); touch_session($db);
require_once __DIR__.'/includes/ui.php';
$error='';
if(isset($_POST['login'])){
  if(!csrf_valid()){http_response_code(403);die('Solicitud no autorizada.');}
  $ui=trim((string)($_POST['correo']??''));
  $wait=security_login_throttle();
  if($wait>0){$error='Demasiados intentos. Espere '.ceil($wait/60).' minuto(s) antes de intentar nuevamente.';} else {
  $q=$db->prepare("SELECT u.* FROM usuarios u WHERE u.correo=? LIMIT 1");$q->execute([$ui]);$u=$q->fetch();
  $ok=$u && $u['estado']==='Activo' && password_verify((string)($_POST['clave']??''),$u['contrasenia_hash']);
  if($ok){
    session_regenerate_id(true);
    $_SESSION['uid']=$u['id_usuario'];$_SESSION['nombre']=$u['nombre'].' '.$u['apellido'];$_SESSION['login']=$u['correo'];$_SESSION['area']=$u['area'];
    $db->prepare('UPDATE usuarios SET ultimo_acceso=NOW() WHERE id_usuario=?')->execute([$u['id_usuario']]);
    $sq=$db->prepare('INSERT INTO sesiones_usuario(id_usuario,fecha_inicio,ultima_actividad,direccion_ip,activa) VALUES(?,NOW(),NOW(),?,1)');
    $sq->execute([$u['id_usuario'],$_SERVER['REMOTE_ADDR']??null]);
    $_SESSION['id_sesion']=(int)$db->lastInsertId();
    $sucSesion=sucursal_del_usuario($db);
    $_SESSION['id_sucursal']=(int)($sucSesion['id_sucursal']??0);
    $_SESSION['nombre_sucursal']=(string)($sucSesion['nombre']??'');
    security_login_success();
    header('Location: sistema.php');exit;
  }
  security_login_fail();
  $error='Credenciales incorrectas o usuario inactivo.';
  }
}
if(empty($_SESSION['uid'])){?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Acceso | Clínica SABIMEDIC JESUS</title>
<link rel="stylesheet" href="assets/css/login.css?v=1"></head><body>
<div class="system-strip">SISTEMA DE INFORMACIÓN WEB · REGISTRO Y CONTROL DE ENTRADA, SALIDA Y EXISTENCIAS · CLÍNICA SABIMEDIC JESUS · ORURO – BOLIVIA</div>
<div class="login-scene">
  <div class="clinic-photo"></div>
  <div class="med-zone" aria-hidden="true">
    <div class="med bottle"><svg viewBox="0 0 40 60"><rect x="10" y="18" width="20" height="38" rx="4" fill="#cfe9f7"/><rect x="14" y="6" width="12" height="12" rx="3" fill="#8fc6e6"/><rect x="12" y="30" width="16" height="18" rx="2" fill="#ffffff"/><path d="M20 34v10M15 39h10" stroke="#2f9ede" stroke-width="2"/></svg></div>
    <div class="med bottle vial"><svg viewBox="0 0 40 60"><rect x="12" y="14" width="16" height="42" rx="4" fill="#dff0f7"/><rect x="15" y="6" width="10" height="9" rx="2" fill="#9fd0ea"/><rect x="14" y="28" width="12" height="16" rx="2" fill="#fff"/></svg></div>
    <div class="med capsule"></div>
    <div class="med capsule two"></div>
    <div class="med kit"></div>
    <div class="med cross"></div>
  </div>
  <section class="login-card">
    <div class="brand">
      <img src="assets/img/logo.png" alt="Logo Clínica SABIMEDIC JESUS">
      <h1>SABIMEDIC JESUS<small>ORURO – BOLIVIA</small></h1>
      <p class="tag">"Cuidamos tu salud con compromiso y confianza."</p>
    </div>
    <div class="divider"></div>
    <?php if($error):?><div class="alert" role="alert"><?=h($error)?></div><?php endif;?>
    <form method="post" autocomplete="on"><?php echo csrf_field(); ?>
      <div class="field">
        <label for="correo">Usuario</label>
        <div class="input-wrap"><span class="ico"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/></svg></span><input id="correo" type="text" name="correo" placeholder="Ingrese su usuario" autocomplete="username" required autofocus></div>
      </div>
      <div class="field">
        <label for="clave">Contraseña</label>
        <div class="input-wrap"><span class="ico"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span><input id="clave" type="password" name="clave" placeholder="Ingrese su contraseña" autocomplete="current-password" required><button class="toggle-pass" type="button" id="togglePass">Mostrar</button></div>
      </div>
      <button class="submit" type="submit" name="login" value="1">Iniciar sesión </button>
    </form>
    <center><div class="secure-note"><span class="secure-icon"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z"/><path d="M9 12l2 2 4-4"/></svg></span><span>Ingrese con tu cuenta y contraseña.</span></div></center>
    <p class="health-phrase">ORURO - BOLIVIA.</p>
    <div class="login-foot">¿Problemas para ingresar? Contacta al administrador del sistema.</div>
  
  </section>
</div>
<script>document.getElementById('togglePass').addEventListener('click',function(){var p=document.getElementById('clave'),show=p.type==='password';p.type=show?'text':'password';this.textContent=show?'Ocultar':'Mostrar';});</script>
</body></html>
<?php exit;}



$modules=[
'sucursales'=>['Sucursales','id_sucursal','nombre,direccion,telefono,estado'],
'insumos'=>['Insumos','id_producto','categoria,id_sucursal,codigo_interno,nombre_comercial,descripcion_tecnica,fecha_vencimiento,estado'],
'usuarios'=>['Usuarios','id_usuario','dni_cedula,nombre,apellido,area,correo,estado']];
$primaryKeys=['sucursales'=>['id_sucursal'],'insumos'=>['id_producto'],'usuarios'=>['id_usuario']];
$mod=$_GET['m']??'inicio';$isAdmin=es_admin_login($db);require_module($db,$mod);
if($mod==='usuarios'&&!es_admin_login($db)){http_response_code(403);die('Solo el administrador puede ver Usuarios.');}
$msg=$_SESSION['solicitud_msg']??'';unset($_SESSION['solicitud_msg']);
$loginActual=login_usuario($db);
$puedeSolicitar=is_jefe_sucursal($db)||is_quirofano($db);
$centralId=(int)$db->query("SELECT id_sucursal FROM sucursales WHERE estado='Activa' ORDER BY id_sucursal LIMIT 1")->fetchColumn();
if($_SERVER['REQUEST_METHOD']==='POST' && !csrf_valid()){csrf_die();}
if($_SERVER['REQUEST_METHOD']==='POST' && (isset($_POST['delete_record']) || isset($_POST['delete_selected']) || isset($_POST['update_record']))) {
 if(!is_operador($db)){http_response_code(403);die('Solo administración y almacenero pueden modificar o eliminar registros.');}
 require_write_catalog($db);
 try {
  if(!isset($modules[$mod],$primaryKeys[$mod])) throw new Exception('Módulo no compatible.');
  $keys=$primaryKeys[$mod];
  if(isset($_POST['update_record'])) {
   $where=[];$keyVals=[];foreach($keys as $k){$v=$_POST['_pk_'.$k]??null;if($v===null||$v==='')throw new Exception('Falta la clave del registro.');$where[]="`$k`=?";$keyVals[]=$v;}
   $cols=explode(',',$modules[$mod][2]);$sets=[];$vals=[];
   // Personal de Quirófano/Enfermería/Emergencias: no tiene usuario ni contraseña propios; no se modifican.
   $esPers=($mod==='usuarios'&&in_array((string)($_POST['area']??''),['Personal de Quirófano','Personal de Enfermería','Personal de Emergencias'],true));
   foreach($cols as $c){if($mod==='usuarios'&&$c==='contrasenia_hash')continue;if($esPers&&$c==='correo')continue;$v=$_POST[$c]??null;if(in_array($c,['requiere_lote','requiere_vencimiento','es_sede_principal']))$v=$v?1:0;if($v==='')$v=null;$sets[]="`$c`=?";$vals[]=$v;}
   if($mod==='usuarios'&&!$esPers&&!empty($_POST['nueva_clave'])){$sets[]='contrasenia_hash=?';$vals[]=password_hash($_POST['nueva_clave'],PASSWORD_DEFAULT);}
   $st=$db->prepare('UPDATE `'.$mod.'` SET '.implode(',',$sets).' WHERE '.implode(' AND ',$where));$st->execute(array_merge($vals,$keyVals));$msg='Registro actualizado correctamente.';
  } else {
   $records=[];
   if(isset($_POST['delete_selected'])) { $records=$_POST['selected']??[]; if(!$records)throw new Exception('Seleccione al menos un registro.'); }
   else { $records=[(string)($_POST['record_key']??'')]; }
   $deleted=0;$skipped=0;
   foreach($records as $encoded){$parts=explode('~',(string)$encoded);if(count($parts)!==count($keys))continue;$where=[];$vals=[];foreach($keys as $i=>$k){$where[]="`$k`=?";$vals[]=$parts[$i];}
    if($mod==='usuarios' && (int)$parts[0]===(int)($_SESSION['uid']??0)){$skipped++;continue;}
    try{$st=$db->prepare('DELETE FROM `'.$mod.'` WHERE '.implode(' AND ',$where));$st->execute($vals);$deleted+=$st->rowCount();}catch(Throwable $one){$skipped++;}
   }
   $msg=$deleted.' registro(s) eliminado(s). '.$skipped.' se conservaron por protección o por tener datos relacionados.';
  }
 } catch(Throwable $e) {$msg='No se pudo completar la operación. Puede haber datos relacionados o valores duplicados; revise las dependencias y los campos obligatorios.';}
}
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['save'])&&isset($modules[$mod])){if(!csrf_valid()){csrf_die();}if($mod!=='insumos')require_write_catalog($db);}
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['save'])&&isset($modules[$mod])){
 if(!csrf_valid()){csrf_die();}if($mod!=='insumos')require_write_catalog($db);
 $cfg=$modules[$mod];$cols=explode(',',$cfg[2]);$vals=[];
  if($mod==='usuarios'&&in_array((string)($_POST['area']??''),['Personal de Quirófano','Personal de Enfermería','Personal de Emergencias'],true)){
    // Personal a cargo: NO se registra nombre de usuario ni contraseña (se ignora lo que llegue del navegador).
    $_POST['correo']='';$_POST['nueva_clave']='';
    try{ // autoreparación: estas dos columnas deben admitir NULL para el personal sin acceso al sistema
      foreach(['correo'=>'VARCHAR(150) NULL','contrasenia_hash'=>'VARCHAR(255) NULL'] as $col=>$def){
        $nn=$db->prepare("SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios' AND COLUMN_NAME=?");$nn->execute([$col]);
        if($nn->fetchColumn()==='NO')$db->exec('ALTER TABLE usuarios MODIFY `'.$col.'` '.$def);
      }
    }catch(Throwable $e){$msg='No se pudo preparar la tabla de usuarios para personal sin acceso: '.$e->getMessage();}
  }
 if($mod==='insumos'&&empty($_POST['tiene_vencimiento']))$_POST['fecha_vencimiento']='';if($mod==='insumos'&&empty($_POST['estado']))$_POST['estado']='Activo';if($mod==='insumos'){
  if(is_operador($db)){
    if(!isset($_POST['id_sucursal']))$_POST['id_sucursal']=(int)$db->query("SELECT id_sucursal FROM sucursales WHERE estado='Activa' ORDER BY id_sucursal LIMIT 1")->fetchColumn();
    elseif((int)$_POST['id_sucursal']<1)$_POST['id_sucursal']=null;
  }else{
    $suForzar=sucursal_del_usuario($db);
    $_POST['id_sucursal']=(int)($suForzar['id_sucursal']??0);
  }
 }
 foreach($cols as $c){$v=$_POST[$c]??null;if(in_array($c,['requiere_lote','requiere_vencimiento','es_sede_principal']))$v=$v?1:0;if($v==='')$v=null;$vals[]=$v;}
 try{
  $db->beginTransaction();
  $selIns=(string)($_POST['insumo_existente']??'nuevo');
  // Catalogo general: si el producto ya existe, se reutiliza; nunca se duplica por sucursal.
  if($mod==='insumos'&&$selIns==='nuevo'&&!empty($_POST['nombre_comercial'])){
    $nombreNuevo=trim((string)$_POST['nombre_comercial']);
    $buscar=$db->prepare('SELECT id_producto FROM insumos WHERE LOWER(nombre_comercial)=LOWER(?) ORDER BY id_producto LIMIT 1');
    $buscar->execute([$nombreNuevo]);
    $yaExiste=(int)$buscar->fetchColumn();
    if($yaExiste>0)$selIns=(string)$yaExiste;
  }
  $esNuevo=!($mod==='insumos'&&$selIns!=='nuevo'&&(int)$selIns>0);
  $insumoId=0;
  if($esNuevo){
   if($mod==='usuarios'&&!empty($_POST['nueva_clave'])){$cols[]='contrasenia_hash';$vals[]=password_hash($_POST['nueva_clave'],PASSWORD_DEFAULT);}
   if($mod==='usuarios'&&empty($_POST['nueva_clave'])){$cols=array_values(array_filter($cols,fn($c)=>$c!=='contrasenia_hash'));}
   $sql='INSERT INTO '.$mod.' ('.implode(',',$cols).') VALUES('.implode(',',array_fill(0,count($cols),'?')).')';
   $st=$db->prepare($sql);$st->execute($vals);
   $insumoId=(int)$db->lastInsertId();
  } else {$insumoId=(int)$selIns;}
  if($mod==='insumos'){
   $cantidad=max(0,(int)($_POST['cantidad_ingreso']??0));
   // Todo ingresa a la sucursal principal (primera activa); no se elige en el formulario.
   if(is_operador($db)){
    $suc=(int)$db->query("SELECT id_sucursal FROM sucursales WHERE estado='Activa' ORDER BY id_sucursal LIMIT 1")->fetchColumn();
   }else{
    $suReg=sucursal_del_usuario($db);
    $suc=(int)($suReg['id_sucursal']??0);
   }
   if(!$suc)throw new Exception('Su cuenta no tiene una sucursal asignada. Contacte al administrador.');
   $idProv=0;
   if(!empty($_POST['nuevo_proveedor'])){
    $pn=trim((string)($_POST['prov_nombre']??''));
    if($pn==='')throw new Exception('Ingrese el nombre del nuevo proveedor.');
    $q=$db->prepare("INSERT INTO proveedores(nombre,identificacion_fiscal,contacto,telefono,correo,direccion,estado) VALUES(?,?,?,?,?,?,'Activo')");
    $q->execute([$pn,trim((string)($_POST['prov_identificacion_fiscal']??''))?:null,trim((string)($_POST['prov_contacto']??''))?:null,
      trim((string)($_POST['prov_telefono']??''))?:null,trim((string)($_POST['prov_correo']??''))?:null,trim((string)($_POST['prov_direccion']??''))?:null]);
    $idProv=(int)$db->lastInsertId();
   } else {$idProv=(int)($_POST['id_proveedor_ingreso']??0);}
   if(!$idProv)throw new Exception('Seleccione un proveedor o marque la opción de proveedor nuevo.');
   $venc=(!empty($_POST['tiene_vencimiento'])&&!empty($_POST['fecha_vencimiento']))?$_POST['fecha_vencimiento']:null;if(!$esNuevo&&$venc!==null)$db->prepare('UPDATE insumos SET fecha_vencimiento=? WHERE id_producto=?')->execute([$venc,$insumoId]);
   $numero='ING-'.date('YmdHis').random_int(10,99);
   $q=$db->prepare('INSERT INTO ingresos_insumos(numero_ingreso,id_sucursal,id_producto,cantidad,id_proveedor,fecha_vencimiento,id_usuario_registra,observaciones) VALUES(?,?,?,?,?,?,?,?)');
   $q->execute([$numero,$suc,$insumoId,$cantidad,$idProv,$venc,(int)$_SESSION['uid'],($esNuevo?'Ingreso inicial del insumo':'Ingreso a insumo registrado')]);
   $q=$db->prepare('SELECT stock_actual FROM inventario_sucursal WHERE id_sucursal=? AND id_producto=? FOR UPDATE');$q->execute([$suc,$insumoId]);$stockAntes=$q->fetchColumn();$stockAntes=$stockAntes===false?0:(int)$stockAntes;
   $q=$db->prepare('INSERT INTO inventario_sucursal(id_sucursal,id_producto,stock_actual,stock_minimo) VALUES(?,?,?,0) ON DUPLICATE KEY UPDATE stock_actual=stock_actual+VALUES(stock_actual)');
   $q->execute([$suc,$insumoId,$cantidad]);
   $db->prepare('INSERT INTO movimientos_inventario(tipo_movimiento,id_producto,id_sucursal,cantidad,stock_anterior,stock_posterior,id_usuario,fecha_movimiento,motivo,referencia,operacion) VALUES(?,?,?,?,?,?,?,NOW(),?,?,?)')
      ->execute(['Entrada',$insumoId,$suc,$cantidad,$stockAntes,$stockAntes+$cantidad,(int)$_SESSION['uid'],'Ingreso de insumo',$numero,'Recepcion']);
   $msg=($esNuevo?'Insumo, ingreso y existencias guardados':'Ingreso y existencias guardados para el insumo existente').' correctamente.';
  } else {$msg='Registro guardado correctamente.';}
  $db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$msg='No se pudo guardar. Revise los campos obligatorios, duplicados y relaciones existentes.';}
}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Clínica SABIMEDIC JESUS | Control de insumos</title><link rel="stylesheet" href="assets/css/app.css?v=12"></head><body><div class="system-strip">SISTEMA DE INFORMACIÓN WEB · REGISTRO Y CONTROL DE ENTRADA, SALIDA Y EXISTENCIAS · CLÍNICA SABIMEDIC JESUS · ORURO – BOLIVIA</div><header class="top"><button class="sidebar-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="menuPrincipal"><?=ui_icono('menu')?></button><div class="brand"><span class="brand-icon" aria-hidden="true"><?=ui_icono('cruz')?></span><span>CLÍNICA SABIMEDIC JESUS<small>SISTEMA DE CONTROL DE ENTRADA, SALIDA Y EXISTENCIAS DE INSUMOS QUIRÚRGICOS</small></span></div><div class="top-user"><span class="avatar"><?=h(mb_strtoupper(mb_substr($_SESSION['nombre'],0,1,'UTF-8'),'UTF-8'))?></span><span class="who"><?=h($_SESSION['nombre'])?><?php if($isAdmin):?><span class="role">ADMINISTRADOR</span><?php elseif(is_almacenero($db)):?><span class="role">ALMACENERO</span><?php else:?><?php $suCab=sucursal_del_usuario($db); if($suCab):?><span class="role">SUCURSAL: <?=h(mb_strtoupper($suCab['nombre'],'UTF-8'))?></span><?php endif; endif?><?php if(!empty($_SESSION['id_sesion'])): $sq=$db->prepare('SELECT fecha_inicio,TIMESTAMPDIFF(SECOND,fecha_inicio,NOW()) seg FROM sesiones_usuario WHERE id_sesion=?');$sq->execute([(int)$_SESSION['id_sesion']]);$row=$sq->fetch(); if($row): ?><small class="sesion">Ingreso <?=h(date('d/m H:i',strtotime($row['fecha_inicio'])))?> · En sesión <span class="contador-sesion" data-seg="<?=h($row['seg'])?>"><?=h(fmtDur($row['seg']))?></span></small><?php endif; endif; ?></span><a class="logout" href="?salir=1" data-nombre="<?=h($_SESSION['nombre'])?>" data-area="<?=h($_SESSION['area']??'')?>">Cerrar sesión </a></div></header><div class="clinical-bar"><span><span class="pulse"></span><b>Clínica SABIMEDIC JESUS</b> · Servicio de Farmacia e Insumos</span><span class="bar-right"><span data-clock></span><a href="sistema.php?m=alertas">Alertas</a><?php if(is_operador($db)):?><a href="sistema.php?m=reportes">Reportes</a><?php endif?><a href="sistema.php?m=inventario">Existencias</a></span></div><div class="layout"><?php $activoNav=$mod==='inicio'?'inicio':(isset($modules[$mod])?'m_'.$mod:$mod); if($mod==='reportes'){$tt=$_GET['tipo']??'';$activoNav=$tt==='existencias'?'reportes_stock':($tt==='sucursal'?'reportes_sucursal':'reportes');} ui_sidebar($db,$activoNav); ?><main><?php if($msg):?><section class="msg"><?=h($msg)?></section><?php endif?>
<?php if($mod==='inicio'){$stats=[];
  $stats['Sucursales activas']=(int)$db->query("SELECT COUNT(*) FROM sucursales WHERE estado='Activa'")->fetchColumn();
  $stats['Insumos activos']=(int)$db->query("SELECT COUNT(*) FROM insumos WHERE estado='Activo'")->fetchColumn();
  $stats['Alertas abiertas']=(int)$db->query("SELECT COUNT(*) FROM alertas_inventario WHERE estado IN ('Abierta','En Gestion')")->fetchColumn();
  ?><section class="home-hero"><img class="home-logo" src="assets/img/logo-home.png" alt="Logo Clínica SABIMEDIC JESUS"><div class="home-text"><h2>Clínica SABIMEDIC JESUS</h2><p class="muted">Control de insumos quirúrgicos · Oruro – Bolivia</p><div class="home-actions"><?php if(can_module($db,'insumos')):?><a class="btn btn-primary" href="sistema.php?m=insumos">Insumos</a><?php endif?><?php if(es_admin_login($db)):?><a class="btn btn-primary" href="sistema.php?m=usuarios">Usuarios</a><?php endif?><?php if($isAdmin):?><a class="btn btn-primary" href="sistema.php?m=sucursales">Sucursales</a><?php endif?></div></div></section><h2>Panel principal</h2><div class="grid"><?php foreach($stats as $k=>$v):?><section><div><?=h($k)?></div><div class="num"><?=$v?></div></section><?php endforeach?></div><section><h3>Flujo operativo</h3>Administre catálogo y sucursales; registre salidas y consumos desde Operaciones; ajuste el inventario con aprobación independiente y consulte existencias y alertas de stock.</section><section class="dashboard-guide"><h3>Accesos rápidos y funciones</h3><div class="guide-cards"><article><span class="guide-symbol" aria-hidden="true"><?=ui_icono('operaciones')?></span><b>Operaciones e inventario</b><p>Registrar salidas y consumos de insumos desde el almacén hacia los servicios.</p><small>Entrega · Consumo · Control de stock</small></article><article><span class="guide-symbol" aria-hidden="true"><?=ui_icono('consumo')?></span><b>Ajustes de inventario</b><p>Registrar ajustes por conteo físico con aprobación independiente.</p><small>Ajuste de inventario · Aprobación</small></article><article><span class="guide-symbol" aria-hidden="true"><?=ui_icono('existencias')?></span><b>Existencias por sucursal</b><p>Consultar cuánto hay disponible de cada insumo y su nivel mínimo.</p><small>Disponibles · Mínimos · Sucursal</small></article><article><span class="guide-symbol" aria-hidden="true"><?=ui_icono('alerta')?></span><b>Alertas</b><p>Identificar insumos con stock bajo o crítico para priorizar reposición.</p><small>Stock bajo · Stock crítico · Vencimiento</small></article></div></section>
<?php } elseif(isset($modules[$mod])) { $cfg=$modules[$mod]; $cols=explode(',',$cfg[2]); $keys=$primaryKeys[$mod]??[$cfg[1]]; $editRow=null;
$moduleHelp=[
'sucursales'=>['Organiza las sucursales donde se almacenan y distribuyen los insumos.','Central · Oruro | Av. 6 de Octubre | Activa'],
'insumos'=>['Administra el catálogo de insumos, su código interno y stock mínimo.','Gasa estéril 10 × 10 cm · Mínimo: 20'],
'usuarios'=>['Administra las cuentas de acceso y su estado.','María López · Cuenta activa']];
$help=$moduleHelp[$mod]??['Administra los registros de este catálogo.','Registro de referencia del sistema'];
if(isset($_GET['edit'])&&isset($primaryKeys[$mod])){try{$parts=explode('~',(string)$_GET['edit']);if(count($parts)===count($keys)){$w=[];foreach($keys as $k)$w[]="`$k`=?";$st=$db->prepare('SELECT * FROM `'.$mod.'` WHERE '.implode(' AND ',$w).' LIMIT 1');$st->execute($parts);$editRow=$st->fetch()?:null;}}catch(Throwable $e){$editRow=null;}}
$provForm=$db->query("SELECT id_proveedor,nombre FROM proveedores WHERE estado='Activo' ORDER BY nombre")->fetchAll();
// Catalogo general compartido: un producto existe una sola vez; las existencias se separan en inventario_sucursal.
$insForm=$db->query("SELECT id_producto,categoria,codigo_interno,nombre_comercial,fecha_vencimiento FROM insumos WHERE estado='Activo' ORDER BY codigo_interno")->fetchAll();
$fields=['id_sucursal'=>['sucursales','id_sucursal','nombre'],'id_producto'=>['insumos','id_producto','nombre_comercial'],'id_usuario'=>['usuarios','id_usuario','nombre']];
$renderField=function($c,$value=null,$editing=false) use($db,$fields,$mod){$name=h($c);$val=h($value??'');$html='';if($c==='area'&&$mod==='usuarios'){$opsArea=$db->query("SELECT nombre FROM sucursales WHERE estado='Activa' ORDER BY nombre")->fetchAll(PDO::FETCH_COLUMN);$opsArea=array_merge(['Central'],$opsArea,['Personal de Quirófano','Personal de Enfermería','Personal de Emergencias']);$html='<select name="'.$name.'"><option value="">Seleccione</option>';foreach($opsArea as $op){$sel=((string)$value===$op)?' selected':'';$html.='<option value="'.h($op).'"'.$sel.'>'.h($op).'</option>';}$html.='</select>';}elseif($c==='id_sucursal'&&$mod==='insumos'){$su=sucursal_del_usuario($db);$txt=is_operador($db)?'Central':($su['nombre']??'—');$vid=(int)($su['id_sucursal']??0);$html='<input type="text" value="'.h($txt).'" readonly><input type="hidden" name="id_sucursal" value="'.$vid.'">';}elseif(isset($fields[$c])){$f=$fields[$c];try{$opts=$db->query('SELECT `'.$f[1].'`,`'.$f[2].'` FROM `'.$f[0].'` ORDER BY 2')->fetchAll();}catch(Throwable $e){$opts=[];}$required=str_starts_with($c,'id_')?' required':'';$html='<select name="'.$name.'"'.$required.'><option value="">Seleccione</option>';foreach($opts as $o){$sel=((string)($value??'')===(string)$o[$f[1]])?' selected':'';$html.='<option value="'.h($o[$f[1]]).'"'.$sel.'>'.h($o[$f[2]]).'</option>';}$html.='</select>';}elseif($c==='codigo_interno'&&$mod==='insumos'){$html='<input name="'.$name.'" value="'.$val.'" readonly placeholder="Se genera automáticamente">';
}elseif(in_array($c,['estado','categoria'],true)){$options=[];try{$meta=$db->query("SHOW COLUMNS FROM `".$mod."` LIKE '".$c."'")->fetch();if($meta&&preg_match("/^enum\((.*)\)$/",$meta['Type'],$mm)){preg_match_all("/'((?:\\\\'|[^'])*)'/",$mm[1],$matches);$options=$matches[1];}}catch(Throwable $e){}if(!$options)$options=['Activo','Inactivo'];$html='<select name="'.$name.'">';if($value!==null&&!in_array((string)$value,$options,true))$options[]=(string)$value;foreach(array_unique($options) as $o)$html.='<option'.(((string)($value??'')===$o)?' selected':'').'>'.h($o).'</option>';$html.='</select>';}elseif(in_array($c,['requiere_lote','requiere_vencimiento','es_sede_principal'],true)){$html='<input type="checkbox" name="'.$name.'" value="1"'.(!empty($value)?' checked':'').'>';}elseif(in_array($c,['descripcion','descripcion_tecnica','observaciones'],true)){$html='<textarea name="'.$name.'">'.$val.'</textarea>';}elseif(str_starts_with($c,'fecha_')){$html='<input type="date" name="'.$name.'" value="'.h(substr((string)($value??''),0,10)).'">';}elseif(str_contains($c,'cantidad')||str_contains($c,'stock_minimo')){$html='<input type="number" min="0" name="'.$name.'" value="'.$val.'">';}else{$req=in_array($c,['nombre','nombre_comercial','dni_cedula','correo','numero_lote'],true)?' required':'';$html='<input name="'.$name.'" value="'.$val.'"'.$req.'>'; }return $html;};
?>
<?php
$puedeEditar=is_operador($db);
$stockPorInsumo=[];$nombreSucStock='Central';$registroInfo=[];
if($mod==='insumos'){
 $idSucStock=$puedeEditar?(int)$db->query("SELECT id_sucursal FROM sucursales WHERE estado='Activa' ORDER BY id_sucursal LIMIT 1")->fetchColumn():(int)(sucursal_del_usuario($db)['id_sucursal']??0);
 if(!$puedeEditar){$ns=$db->prepare('SELECT nombre FROM sucursales WHERE id_sucursal=?');$ns->execute([$idSucStock]);$nombreSucStock=$ns->fetchColumn()?:$nombreSucStock;}
 foreach($db->query("SELECT i.id_producto,i.stock_actual FROM inventario_sucursal i WHERE i.id_sucursal=".$idSucStock) as $sr)$stockPorInsumo[(int)$sr['id_producto']]=(int)$sr['stock_actual'];
 if($puedeEditar){
  foreach($db->query("SELECT g.id_producto,CONCAT(u.nombre,' ',u.apellido) usuario,s.nombre sede,DATE_FORMAT(g.fecha_ingreso,'%d/%m/%Y %H:%i') fecha FROM ingresos_insumos g JOIN usuarios u ON u.id_usuario=g.id_usuario_registra JOIN sucursales s ON s.id_sucursal=g.id_sucursal ORDER BY g.fecha_ingreso DESC") as $gr)
   if(!isset($registroInfo[(int)$gr['id_producto']]))$registroInfo[(int)$gr['id_producto']]=$gr;
 }
}
?>
<h2><?=h($cfg[0])?></h2><section class="module-guide"><div class="guide-icon" aria-hidden="true"><?=ui_icono('info')?></div><div><h3>Funciones de este módulo</h3><p><?=h($help[0])?></p><div class="guide-example"><b>Referencia de uso</b><span><?=h($help[1])?></span></div></div></section>
<?php if($editRow&&!$puedeEditar):?><?php elseif($editRow):?><section id="formulario"><h3>Modificar registro · <?=h($cfg[0])?></h3><form method="post"><?php echo csrf_field(); ?><div class="form-grid"><?php foreach($keys as $k):?><input type="hidden" name="_pk_<?=$k?>" value="<?=h($editRow[$k])?>"><?php endforeach?><?php foreach($cols as $c):if($mod==='usuarios'&&$c==='contrasenia_hash')continue;?><label><span data-lbl="<?=h($c)?>"><?=h(etiqueta($c))?></span><br><?=$renderField($c,$editRow[$c]??null,true)?></label><?php endforeach?><?php if($mod==='usuarios'):?><label><span data-lbl="clave">Cambiar contraseña (opcional)</span><br><span class="pass-wrap"><input type="password" name="nueva_clave" minlength="6"><button type="button" class="btn" onclick="verClave(this)">Mostrar</button></span></label><?php endif?></div><button name="update_record" value="1">Guardar cambios</button> <a href="?m=<?=h($mod)?>">Cancelar</a></form></section><?php else:?><?php if(is_operador($db)):?><section><h3>Nuevo registro</h3><?php else:?><p><button type="button" class="btn btn-primary" onclick="document.getElementById('modalNuevo').removeAttribute('hidden')">Nuevo registro</button></p><div class="modal-nuevo" id="modalNuevo" hidden onclick="if(event.target===this)this.setAttribute('hidden','')"><div class="modal-nuevo-card"><h1>Nuevo registro · <?=h($cfg[0])?></h1><?php endif?>

 <form method="post"><?php echo csrf_field(); ?><div class="form-grid"><?php foreach($cols as $c):if($mod==='insumos'&&$c==='estado')continue;?><label><span data-lbl="<?=h($c)?>"><?=h(etiqueta($c))?></span><br><?=$renderField($c,null,false)?></label><?php if($mod==='insumos'&&$c==='codigo_interno'):?><label>Buscar insumo existente<br><input type="search" id="buscarInsumoExistente" placeholder="Escriba el nombre o código del insumo" autocomplete="off"></label><label>Insumo<select name="insumo_existente" id="insumoSelect" required><option value="">Seleccione</option><option value="nuevo">+ Registrar uno nuevo</option><?php foreach($insForm as $x):?><option value="<?=(int)$x['id_producto']?>" data-categoria="<?=h($x['categoria'])?>" data-vencimiento="<?=h($x['fecha_vencimiento']??'')?>"><?=h($x['codigo_interno'].' — '.$x['nombre_comercial'])?><?=$x['fecha_vencimiento']?' (vence '.h(date('d/m/Y',strtotime($x['fecha_vencimiento']))).')':''?></option><?php endforeach?></select></label><?php endif?><?php endforeach?><?php if($mod==='usuarios'):?><label><span data-lbl="clave">Contraseña inicial</span><br><span class="pass-wrap"><input type="password" name="nueva_clave" required minlength="6"><button type="button" class="btn" onclick="verClave(this)">Mostrar</button></span></label><?php endif?><?php if($mod==='insumos'):?>
<label>Cantidad /U<br><span class="cantidad-ingreso"><input type="number" min="0" name="cantidad_ingreso" value="0" required placeholder="¿Cuánta cantidad?"></span><span class="aviso-cantidad" id="avisoCantidad" hidden></span></label>
<label>Proveedor<select name="id_proveedor_ingreso" id="provSelect" required><option value="">Seleccione</option><?php foreach($provForm as $pf):?><option value="<?=(int)$pf['id_proveedor']?>"><?=h($pf['nombre'])?></option><?php endforeach?></select></label>
<label class="chk"><input type="checkbox" name="nuevo_proveedor" id="nuevoProv" value="1"> Nuevo proveedor</label>
<div id="camposProv" style="display:none;grid-column:1/-1"><h4>Datos del nuevo proveedor</h4>
<label>Nombre<input name="prov_nombre"></label><label>NIT / identificación fiscal<input name="prov_identificacion_fiscal"></label>
<label>Contacto<input name="prov_contacto"></label><label>Teléfono<input name="prov_telefono"></label>
<label>Correo<input name="prov_correo"></label><label>Dirección<input name="prov_direccion"></label></div>
<label class="chk"><input type="checkbox" name="tiene_vencimiento" id="tieneVenc" value="1"> Tiene fecha de vencimiento</label>
<?php endif?></div><div class="modal-actions"><button name="save" value="1" onclick="return confirmarCantidad()">Guardar</button> <button type="button" class="btn" onclick="document.getElementById('modalNuevo').setAttribute('hidden','')">Cancelar</button></div></form>
<?php if(!is_operador($db)):?></div></div><?php else:?></section><?php endif?>

<style>
.modal-nuevo{position:fixed;inset:0;background:rgba(15,30,40,.55);display:flex;align-items:center;justify-content:center;z-index:9999;padding:18px}
.modal-nuevo[hidden]{display:none}
.modal-nuevo-card{background:#fff;border-radius:12px;padding:24px;width:min(860px,96vw);max-height:90vh;overflow:auto;box-shadow:0 18px 50px rgba(0,0,0,.25)}
.modal-nuevo-card h1{font-size:20px;margin:0 0 12px}
.modal-actions{display:flex;gap:10px;align-items:center;margin-top:18px;flex-wrap:wrap}
.pass-wrap{display:flex;gap:8px;align-items:center}
.pass-wrap input{flex:1}
.pass-wrap .btn{min-height:34px;padding:6px 12px}
</style>
<?php endif?>
<?php if($mod==='usuarios'):?>
<style>.pass-wrap{display:flex;gap:8px;align-items:center}.pass-wrap input{flex:1}.pass-wrap .btn{min-height:34px;padding:6px 12px}</style>
<script>
/* Botón Mostrar / Ocultar de la contraseña (antes solo existía en la pantalla de Reportes). */
function verClave(btn){var w=btn.parentNode,input=w&&w.querySelector('input');if(!input)return;var mostrar=input.type==='password';input.type=mostrar?'text':'password';btn.textContent=mostrar?'Ocultar':'Mostrar';btn.setAttribute('aria-pressed',mostrar?'true':'false');}
/* Si «A cargo de...» es Personal de Quirófano / Enfermería / Emergencias: se renombran y se DESACTIVAN
   «Asignar nombre de usuario» y «Contraseña de usuario»; para ese personal no se registran estos datos. */
(function(){
  var PERS=['Personal de Quirófano','Personal de Enfermería','Personal de Emergencias'];
  document.querySelectorAll('select[name="area"]').forEach(function(sel){
    var form=sel.closest('form');if(!form)return;
    var lu=form.querySelector('[data-lbl="correo"]'),lc=form.querySelector('[data-lbl="clave"]');
    var iu=form.querySelector('[name="correo"]'),ic=form.querySelector('[name="nueva_clave"]');
    var bv=ic?ic.parentNode.querySelector('button'):null;
    var u0=lu?lu.textContent:'',c0=lc?lc.textContent:'',req0=ic?ic.required:false,ph0=iu?iu.placeholder:'';
    var primera=true;
    function aplicar(){
      var p=PERS.indexOf(sel.value)!==-1;
      if(lu)lu.textContent=p?'Asignar nombre de usuario':u0;
      if(lc)lc.textContent=p?'Contraseña de usuario':c0;
      if(iu){iu.disabled=p;iu.placeholder=p?'No aplica para este personal':ph0;if(p&&!primera)iu.value='';}
      if(ic){ic.disabled=p;ic.required=p?false:req0;ic.placeholder=p?'No aplica para este personal':'';if(p){if(!primera)ic.value='';ic.type='password';}}
      if(bv){bv.disabled=p;bv.textContent='Mostrar';}
    }
    sel.addEventListener('change',function(){primera=false;aplicar();});aplicar();primera=false;
  });
})();
</script>
<?php endif?>
<script>(function(){
 var np=document.getElementById('nuevoProv'),ps=document.getElementById('provSelect'),cp=document.getElementById('camposProv');
 function toggleProv(){if(!np)return;var on=np.checked;if(cp)cp.style.display=on?'block':'none';if(ps){ps.disabled=on;if(on)ps.value='';ps.required=!on;}}
 if(np)np.addEventListener('change',toggleProv);toggleProv();
 var tv=document.getElementById('tieneVenc'),fv=document.querySelector('[name="fecha_vencimiento"]'),lbl=fv&&fv.closest('label');
 function toggleVen(){if(!tv||!fv)return;fv.disabled=!tv.checked;if(!tv.checked)fv.value='';if(lbl)lbl.style.display=tv.checked?'':'none';}
 if(tv)tv.addEventListener('change',toggleVen);toggleVen();
 var is=document.getElementById('insumoSelect'),nf=document.querySelector('[name="nombre_comercial"]'),nl=nf&&nf.closest('label');
 function toggleInsumo(){if(!is||!nf)return;var nuevo=is.value==='nuevo';if(nl)nl.style.display=nuevo?'':'none';nf.required=nuevo;if(!nuevo)nf.value='';
 var tv=document.getElementById('tieneVenc'),fv=document.querySelector('[name="fecha_vencimiento"]');if(!tv||!fv)return;
 var venc=nuevo?'':(is.selectedOptions[0]?is.selectedOptions[0].getAttribute('data-vencimiento')||'':'');tv.checked=!!venc;fv.value=venc;toggleVen();}
 if(is)is.addEventListener('change',toggleInsumo);toggleInsumo();
 var cat=document.querySelector('[name="categoria"]');
 var buscarExistente=document.getElementById('buscarInsumoExistente');
 function normalizarTexto(valor){
   var t=String(valor||'').toLocaleLowerCase('es').trim();
   if(t.normalize)t=t.normalize('NFD').replace(/[\u0300-\u036f]/g,'');
   return t.replace(/\s+/g,' ');
 }
 function filtrarInsumos(){
   if(!is)return;
   var c=cat?normalizarTexto(cat.value):'';
   var q=buscarExistente?normalizarTexto(buscarExistente.value):'';
   Array.prototype.forEach.call(is.options,function(o){
     if(!o.value)return;
     var categoria=normalizarTexto(o.getAttribute('data-categoria')||'');
     var texto=normalizarTexto(o.textContent||'');
     var categoriaOk=!c||o.value==='nuevo'||categoria===c;
     var textoOk=!q||o.value==='nuevo'||texto.indexOf(q)!==-1;
     var ok=categoriaOk&&textoOk;
     o.hidden=!ok;o.disabled=!ok;
   });
   if(is.selectedOptions[0]&&is.selectedOptions[0].disabled)is.value='';
 }
 if(cat)cat.addEventListener('change',filtrarInsumos);
 if(buscarExistente)buscarExistente.addEventListener('input',filtrarInsumos);
 filtrarInsumos();
})();</script>
<script>
/* Máximos recomendados por criterio clínico de la Clínica SABIMEDIC JESUS (fijos en código, no en la BD). */
var REC_MAX = <?=json_encode([
  'reglas'=>[
    'jeringa'=>500,'aguja'=>500,'guante'=>500,'mascarilla'=>500,'barbijo'=>500,
    'algodon'=>100,'gasas'=>200,'gasa'=>200,'venda'=>200,'sutura'=>100,
    'paracetamol'=>500,'bisturi'=>50,'pinza'=>50,'bandeja'=>50
  ],
  'porDefecto'=>['Insumos Descartables'=>300,'Insumos Reutilizables'=>50]
], JSON_UNESCAPED_UNICODE)?>;
function maxRecomendado(){
  var catEl=document.querySelector('[name="categoria"]');
  var cat=catEl?catEl.value:'';
  var sel=document.getElementById('insumoSelect');
  var nombre='';
  if(sel&&sel.selectedIndex>0&&sel.selectedOptions[0]){
    var op=sel.selectedOptions[0];
    nombre=op.textContent||'';
    var dc=op.getAttribute('data-categoria');
    if(dc)cat=dc;
  }else{
    var nf=document.querySelector('[name="nombre_comercial"]');
    nombre=nf?nf.value:'';
  }
  nombre=(nombre||'').toLowerCase();
  for(var k in REC_MAX.reglas){if(nombre.indexOf(k)!==-1)return REC_MAX.reglas[k];}
  return REC_MAX.porDefecto[cat]||300;
}
function actualizarAvisoCantidad(){
  var inp=document.querySelector('[name="cantidad_ingreso"]');
  var av=document.getElementById('avisoCantidad');
  if(!inp||!av)return;
  var max=maxRecomendado(), cant=parseInt(inp.value,10)||0;
  if(cant>max){
    av.textContent='Supera el máximo recomendado de '+max+' unidades (criterio clínico de la clínica).';
    av.hidden=false; inp.classList.add('excedido');
  }else{
    av.textContent=''; av.hidden=true; inp.classList.remove('excedido');
  }
}
function confirmarCantidad(){
  var inp=document.querySelector('[name="cantidad_ingreso"]');
  if(!inp)return true;
  var cant=parseInt(inp.value,10)||0, max=maxRecomendado();
  if(cant>max)return confirm('La cantidad ('+cant+') supera el máximo recomendado de '+max+' unidades (criterio clínico de la clínica). ¿Desea continuar de todos modos?');
  return true;
}
document.addEventListener('DOMContentLoaded',function(){
  actualizarAvisoCantidad();
  ['[name="cantidad_ingreso"]','[name="categoria"]','[name="nombre_comercial"]','#insumoSelect'].forEach(function(s){
    var el=document.querySelector(s);
    if(el){el.addEventListener('input',actualizarAvisoCantidad);el.addEventListener('change',actualizarAvisoCantidad);}
  });
});
</script>
<section><div class="panel-tools"><div><h3>Registros</h3><p class="muted">Toque una fila para modificarla. Seleccione varios registros para eliminarlos en una sola operación.</p></div><div><input type="search" data-filter-table="tablaCatalogo" placeholder="Buscar por nombre, código, categoría o sucursal…" aria-label="Buscar en este catálogo"><small class="muted">Coincidencias: <b data-filter-count>0</b></small></div></div><form method="post" id="bulkForm" onsubmit="return confirm('¿Seguro que desea eliminar los registros seleccionados? Los registros relacionados podrían no eliminarse.')"><?php if($puedeEditar):?><div class="bulk-bar"><label class="check-inline"><input type="checkbox" id="selectAll"> Seleccionar todos</label><button name="delete_selected" value="1" class="btn-danger">Eliminar seleccionados</button></div><?php endif?><div class="table-wrap"><table id="tablaCatalogo"><thead><tr><?php if($puedeEditar):?><th></th><?php endif?><?php foreach(array_merge([$cfg[1]],$cols) as $c):?><th class="sortable"><?=h(etiqueta($c))?></th><?php endforeach?><?php if($mod==='insumos'):?><th class="num sortable">Stock <?=h($nombreSucStock)?></th><?php endif?><?php if($mod==='insumos'&&$puedeEditar):?><th>Registrado por</th><th>Sucursal registro</th><th>Fecha registro</th><?php endif?><?php if($mod==='insumos'&&$puedeSolicitar):?><th>Solicitar</th><?php endif?><?php if($puedeEditar):?><th>Acción</th><?php endif?></tr></thead><tbody><?php $lk=[]; foreach($cols as $c){ if(isset($fields[$c])){ $f=$fields[$c]; try{ foreach($db->query('SELECT `'.$f[1].'`,`'.$f[2].'` FROM `'.$f[0].'`')->fetchAll(PDO::FETCH_NUM) as $o){ $lk[$c][$o[0]]=$o[1]; } }catch(Throwable $e){} } }
try{$sqlCatalogo='SELECT * FROM `'.$mod.'`';$parCatalogo=[];$sqlCatalogo.=' ORDER BY `'.$keys[0].'` DESC LIMIT 500';$qc=$db->prepare($sqlCatalogo);$qc->execute($parCatalogo);$rows=$qc->fetchAll();foreach($rows as $r){$parts=[];foreach($keys as $k)$parts[]=(string)$r[$k];$recordKey=implode('~',$parts);$editUrl='?m='.rawurlencode($mod).'&edit='.rawurlencode($recordKey);echo '<tr'.($puedeEditar?' class="editable-row" data-href="'.h($editUrl).'" tabindex="0" title="Tocar para modificar"':'').'>';if($puedeEditar)echo '<td><input class="row-check" type="checkbox" name="selected[]" value="'.h($recordKey).'" onclick="event.stopPropagation()" style="margin:0"></td>';foreach(array_merge([$cfg[1]],$cols) as $c){$valor=isset($lk[$c][$r[$c]])?$lk[$c][$r[$c]]:($r[$c]??'');if($mod==='insumos'&&!$puedeEditar&&$c==='id_sucursal')$valor='Catálogo general';elseif($c==='id_sucursal'&&(int)$r[$c]===$centralId)$valor='Central';echo '<td>'.h($valor).'</td>';}if($mod==='insumos')echo '<td class="num"><b>'.(int)($stockPorInsumo[(int)$r['id_producto']]??0).'</b></td>';if($mod==='insumos'&&$puedeEditar){$ri=$registroInfo[(int)$r['id_producto']]??null;echo '<td>'.h($ri['usuario']??'—').'</td><td>'.h($ri['sede']??'—').'</td><td>'.h($ri['fecha']??'—').'</td>';}if($mod==='insumos'&&$puedeSolicitar)echo '<td><button type="button" class="btn" onclick="abrirSolicitud(this)" data-id="'.(int)$r['id_producto'].'" data-codigo="'.h($r['codigo_interno']).'" data-insumo="'.h($r['nombre_comercial']).'">Solicitar</button></td>';if($puedeEditar)echo '<td><a class="edit-link" href="'.h($editUrl).'">Modificar</a> <button type="button" class="delete-one" data-key="'.h($recordKey).'" class="btn-danger btn-sm">Eliminar</button></td>';echo '</tr>';}}catch(Throwable $e){echo '<tr><td colspan="30">No se pudieron cargar los registros; compruebe que la tabla y sus columnas existan.</td></tr>';}?></tbody></table></div></form><form method="post" id="singleDelete"><?php echo csrf_field(); ?><input type="hidden" name="record_key" id="singleKey"><button name="delete_record" value="1" hidden></button></form></section>
<script>document.querySelectorAll('.editable-row').forEach(function(row){row.addEventListener('click',function(e){if(e.target.closest('a,button,input,select,label,form'))return;location.href=row.dataset.href;});row.addEventListener('keydown',function(e){if(e.key==='Enter')location.href=row.dataset.href;});});var all=document.getElementById('selectAll');if(all)all.addEventListener('change',function(){document.querySelectorAll('.row-check').forEach(function(c){c.checked=all.checked;});});document.querySelectorAll('.delete-one').forEach(function(b){b.addEventListener('click',function(e){e.stopPropagation();if(confirm('¿Eliminar este registro? Si tiene relaciones asociadas, se conservará.')){document.getElementById('singleKey').value=b.dataset.key;document.querySelector('#singleDelete button[name=delete_record]').click();}});});</script>
<?php if($mod==='insumos'&&$puedeSolicitar): $su=sucursal_del_usuario($db); ?>
<style>
.modal-solicitud{position:fixed;inset:0;background:rgba(15,30,40,.55);display:flex;align-items:center;justify-content:center;z-index:9999;padding:18px}
.modal-solicitud[hidden]{display:none}
.modal-solicitud-card{background:#fff;border-radius:12px;padding:24px;width:min(620px,94vw);max-height:88vh;overflow:auto;box-shadow:0 18px 50px rgba(0,0,0,.25)}
.modal-solicitud-card h1{font-size:20px;margin:0 0 4px}
.modal-solicitud-card .detail-grid > div{padding:9px 0;border-bottom:1px solid #e3eaee}
.modal-solicitud-card .detail-grid span{display:inline-block;min-width:170px;color:#5b7080;font-size:12px}
.modal-actions{display:flex;gap:10px;align-items:center;margin-top:18px;flex-wrap:wrap}
</style>
<div class="modal-solicitud" id="modalSolicitud" hidden onclick="if(event.target===this)cerrarSolicitud()">
 <div class="modal-solicitud-card">
  <h1>Solicitar ajuste de insumo</h1>
  <p class="muted">La sucursal se detecta automáticamente por su inicio de sesión.</p>
  <form method="post" action="solicitar_ajuste.php"><?php echo csrf_field(); ?>
   <input type="hidden" name="id_producto" id="sol-id">
   <div class="detail-grid">
    <div><span>Sucursal</span><b><?=h($su['nombre']??'—')?></b></div>
    <div><span>Insumo</span><b id="sol-insumo"></b></div>
    <div><span>Cantidad física</span><input type="number" min="0" name="physical" required></div>
    <div><span>Motivo y evidencia</span><textarea name="note" required></textarea></div>
   </div>
   <div class="modal-actions"><button type="submit">Enviar solicitud</button>
    <button type="button" class="btn" onclick="cerrarSolicitud()">Cancelar</button></div>
  </form>
 </div>
</div>
<script>
function abrirSolicitud(btn){
 document.getElementById('sol-id').value=btn.dataset.id;
 document.getElementById('sol-insumo').textContent=btn.dataset.codigo+' — '+btn.dataset.insumo;
 document.getElementById('modalSolicitud').removeAttribute('hidden');
}
function cerrarSolicitud(){document.getElementById('modalSolicitud').setAttribute('hidden','');}
</script>
<?php endif?>
<?php } elseif($mod==='inventario') {
 $suInv=sucursal_del_usuario($db);
 $filtroSede=is_operador($db)?'':' AND i.id_sucursal='.(int)($suInv['id_sucursal']??0);
 $catF=preg_match('/^Insumos (Descartables|Reutilizables)$/',$_GET['cat']??'')?$_GET['cat']:'';
 $fechaF=trim((string)($_GET['fecha']??''));
 $sucF=(int)($_GET['suc']??0);
 $usrF=(int)($_GET['usr']??0);
 $fechaSalidaF=trim((string)($_GET['fechasalida']??''));
 $sucOpciones=$db->query("SELECT id_sucursal,nombre FROM sucursales WHERE estado='Activa'".(is_operador($db)?'':' AND id_sucursal='.(int)(sucursal_del_usuario($db)['id_sucursal']??0))." ORDER BY nombre")->fetchAll();
 $usrOpciones=$db->query("SELECT id_usuario,nombre,apellido FROM usuarios WHERE estado='Activo' ORDER BY nombre")->fetchAll();
 $filtros='';
 if($catF!=='')$filtros.=' AND p.categoria='.$db->quote($catF);
 if($sucF)$filtros.=' AND i.id_sucursal='.$sucF;
 if($usrF)$filtros.=' AND EXISTS(SELECT 1 FROM ingresos_insumos gu WHERE gu.id_sucursal=i.id_sucursal AND gu.id_producto=i.id_producto AND gu.id_usuario_registra='.$usrF.')';
 if($fechaF!==''){
   if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fechaF))$filtros.=' AND EXISTS(SELECT 1 FROM ingresos_insumos g WHERE g.id_sucursal=i.id_sucursal AND g.id_producto=i.id_producto AND DATE(g.fecha_ingreso)='.$db->quote($fechaF).')';
   elseif(preg_match('/^\d{4}-\d{2}$/',$fechaF))$filtros.=' AND EXISTS(SELECT 1 FROM ingresos_insumos g WHERE g.id_sucursal=i.id_sucursal AND g.id_producto=i.id_producto AND DATE_FORMAT(g.fecha_ingreso,\'%Y-%m\')='.$db->quote($fechaF).')';
 }
 if($fechaSalidaF!==''){
   if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$fechaSalidaF))$filtros.=' AND EXISTS(SELECT 1 FROM salidas_inventario sa WHERE sa.id_sucursal=i.id_sucursal AND sa.id_producto=i.id_producto AND DATE(sa.fecha_salida)='.$db->quote($fechaSalidaF).')';
   elseif(preg_match('/^\d{4}-\d{2}$/',$fechaSalidaF))$filtros.=' AND EXISTS(SELECT 1 FROM salidas_inventario sa WHERE sa.id_sucursal=i.id_sucursal AND sa.id_producto=i.id_producto AND DATE_FORMAT(sa.fecha_salida,\'%Y-%m\')='.$db->quote($fechaSalidaF).')';
 }
 ?><h2>Existencias por sucursal</h2>
 <?php if(!is_operador($db)):?><p class="muted">Mostrando solo <?=h($suInv['nombre']??'su sucursal')?>.</p><?php endif?>
 <section><form method="get" class="filter-bar"><input type="hidden" name="m" value="inventario">
 <div class="f"><label for="fcat">Categoría</label><select name="cat" id="fcat"><option value="">Todas</option><option value="Insumos Descartables"<?=$catF==='Insumos Descartables'?' selected':''?>>Insumos Descartables</option><option value="Insumos Reutilizables"<?=$catF==='Insumos Reutilizables'?' selected':''?>>Insumos Reutilizables</option></select></div>
 <div class="f"><label for="fsuc">Sucursal</label><select name="suc" id="fsuc"><option value="">Todas</option><?php foreach($sucOpciones as $x):?><option value="<?=(int)$x['id_sucursal']?>"<?=$sucF===(int)$x['id_sucursal']?' selected':''?>><?=h($x['nombre'])?></option><?php endforeach?></select></div>
 <div class="f"><label for="fusr">Usuario / personal</label><select name="usr" id="fusr"><option value="">Todos</option><?php foreach($usrOpciones as $u):?><option value="<?=(int)$u['id_usuario']?>"<?=$usrF===(int)$u['id_usuario']?' selected':''?>><?=h($u['nombre'].' '.$u['apellido'])?></option><?php endforeach?></select></div>
 <div class="f"><label for="ffecha">Fecha ingreso</label><span class="date-row"><input type="date" name="fecha" id="ffecha" value="<?=h(preg_match('/^\d{4}-\d{2}$/',$fechaF)?'':$fechaF)?>"><label class="check-inline"><input type="checkbox" id="ffechaMes" onchange="cambiarFecha(this,'ffecha')"<?=preg_match('/^\d{4}-\d{2}$/',$fechaF)?' checked':''?>> Mes</label></span></div>
 <div class="f"><label for="ffsalida">Fecha de salida</label><span class="date-row"><input type="date" name="fechasalida" id="ffsalida" value="<?=h(preg_match('/^\d{4}-\d{2}$/',$fechaSalidaF)?'':$fechaSalidaF)?>"><label class="check-inline"><input type="checkbox" id="ffsalidaMes" onchange="cambiarFecha(this,'ffsalida')"<?=preg_match('/^\d{4}-\d{2}$/',$fechaSalidaF)?' checked':''?>> Mes</label></span></div>
 <div class="f"><button class="btn btn-primary" type="submit">Aplicar filtros</button></div></form>
 <div class="table-wrap"><table id="tablaExistencias"><thead><tr><th class="sortable">Sucursal</th><th class="sortable">Producto</th><th class="num sortable">Existencia</th><th class="num sortable">Mínimo</th><th>Estado</th><th>Actualizado</th></tr></thead><tbody>
 <?php foreach($db->query('SELECT s.nombre sede,p.nombre_comercial producto,i.stock_actual,i.stock_minimo,i.actualizado_en FROM inventario_sucursal i JOIN sucursales s USING(id_sucursal) JOIN insumos p USING(id_producto) WHERE 1=1'.$filtroSede.$filtros.' ORDER BY s.nombre,p.nombre_comercial LIMIT 500') as $r):
   $critico=(int)$r['stock_actual']<=(int)$r['stock_minimo']; ?>
 <tr><td><?=h($r['sede'])?></td><td><?=h($r['producto'])?></td><td class="num"><b><?=(int)$r['stock_actual']?></b></td><td class="num"><?=(int)$r['stock_minimo']?></td><td><span class="chip <?=$critico?'bad':'ok'?>"><?=$critico?'Stock bajo':'Normal'?></span></td><td><?=$r['actualizado_en']?h(date('d/m/Y H:i',strtotime($r['actualizado_en']))):'—'?></td></tr>
 <?php endforeach?></tbody></table></div></section>
<?php } elseif($mod==='alertas') {
 $sitiosAlerta=implode(',',array_map('intval',allowed_sites($db)))?:'0';
  try{$db->exec("INSERT INTO alertas_inventario(id_sucursal,id_producto,tipo_alerta,estado,mensaje) SELECT i.id_sucursal,i.id_producto,IF(i.stock_actual=0,'Stock_Critico','Stock_Bajo'),'Abierta',CONCAT('Stock ',i.stock_actual,'; mínimo ',i.stock_minimo) FROM inventario_sucursal i WHERE i.id_sucursal IN ($sitiosAlerta) AND i.stock_actual<=i.stock_minimo AND NOT EXISTS(SELECT 1 FROM alertas_inventario a WHERE a.id_sucursal=i.id_sucursal AND a.id_producto=i.id_producto AND a.tipo_alerta IN ('Stock_Bajo','Stock_Critico') AND a.estado IN ('Abierta','En Gestion'))");$db->exec("UPDATE alertas_inventario SET estado='Resuelta',fecha_resolucion=NOW() WHERE id_sucursal IN ($sitiosAlerta) AND estado IN ('Abierta','En Gestion') AND tipo_alerta IN ('Stock_Bajo','Stock_Critico') AND NOT EXISTS(SELECT 1 FROM inventario_sucursal i WHERE i.id_sucursal=alertas_inventario.id_sucursal AND i.id_producto=alertas_inventario.id_producto AND i.stock_actual<=i.stock_minimo)");}catch(Throwable $ignore){}
 $sitiosUsuario=allowed_sites($db);
 $filtroSede=is_admin($db)?'':(empty($sitiosUsuario)?' AND 1=0':' AND a.id_sucursal IN ('.implode(',',$sitiosUsuario).')');
 $filtroSedeStock=is_admin($db)?'':(empty($sitiosUsuario)?' AND 1=0':' AND i.id_sucursal IN ('.implode(',',$sitiosUsuario).')');
 $sucOpc=$db->query("SELECT id_sucursal,nombre FROM sucursales WHERE estado='Activa'".(is_operador($db)?'':' AND id_sucursal='.(int)(sucursal_del_usuario($db)['id_sucursal']??0))." ORDER BY nombre")->fetchAll();
 $prodOpc=$db->query("SELECT id_producto,nombre_comercial FROM insumos WHERE estado='Activo' ORDER BY nombre_comercial")->fetchAll();
 $dispOpc=$db->query("SELECT DISTINCT stock_actual FROM inventario_sucursal WHERE stock_actual<=stock_minimo ORDER BY stock_actual")->fetchAll(PDO::FETCH_COLUMN);
 $minOpc=$db->query("SELECT DISTINCT stock_minimo FROM inventario_sucursal WHERE stock_actual<=stock_minimo ORDER BY stock_minimo")->fetchAll(PDO::FETCH_COLUMN);
 $msgOpc=$db->query("SELECT DISTINCT mensaje FROM alertas_inventario WHERE mensaje IS NOT NULL ORDER BY mensaje")->fetchAll(PDO::FETCH_COLUMN);
 $sucF=ctype_digit((string)($_GET['suc']??''))?(int)$_GET['suc']:0;
 $prodF=ctype_digit((string)($_GET['prod']??''))?(int)$_GET['prod']:0;
 $dispF=ctype_digit((string)($_GET['disp']??''))?(int)$_GET['disp']:'';
 $minF=ctype_digit((string)($_GET['min']??''))?(int)$_GET['min']:'';
 $nv=$_GET['nivel']??'';$nivelF=in_array($nv,['','Agotado','Bajo'],true)?$nv:'';
 $hFecha=trim((string)($_GET['h_fecha']??''));
 if(!preg_match('/^\d{4}-\d{2}(-\d{2})?$/',$hFecha))$hFecha='';
 $hSuc=ctype_digit((string)($_GET['h_suc']??''))?(int)$_GET['h_suc']:0;
 $hProd=ctype_digit((string)($_GET['h_prod']??''))?(int)$_GET['h_prod']:0;
 $hv=$_GET['h_tipo']??'';$hTipo=in_array($hv,['','Stock_Bajo','Stock_Critico'],true)?$hv:'';
 $hv=$_GET['h_estado']??'';$hEstado=in_array($hv,['','Abierta','En Gestion','Resuelta','Descartada'],true)?$hv:'';
 $hv=$_GET['h_msg']??'';$hMsg=in_array($hv,$msgOpc,true)?$hv:'';
 $fStock='';
 if($sucF)$fStock.=' AND i.id_sucursal='.$sucF;
 if($prodF)$fStock.=' AND i.id_producto='.$prodF;
 if($dispF!=='')$fStock.=' AND i.stock_actual='.(int)$dispF;
 if($minF!=='')$fStock.=' AND i.stock_minimo='.(int)$minF;
 if($nivelF==='Agotado')$fStock.=' AND i.stock_actual=0';
 if($nivelF==='Bajo')$fStock.=' AND i.stock_actual>0';
 $fHist='';
 if($hFecha!==''){
   if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$hFecha))$fHist.=' AND DATE(a.fecha_generacion)='.$db->quote($hFecha);
   else $fHist.=' AND DATE_FORMAT(a.fecha_generacion,\'%Y-%m\')='.$db->quote($hFecha);
 }
 if($hSuc)$fHist.=' AND a.id_sucursal='.$hSuc;
 if($hProd)$fHist.=' AND a.id_producto='.$hProd;
 if($hTipo!=='')$fHist.=' AND a.tipo_alerta='.$db->quote($hTipo);
 if($hEstado!=='')$fHist.=' AND a.estado='.$db->quote($hEstado);
 if($hMsg!=='')$fHist.=' AND a.mensaje='.$db->quote($hMsg);
 $rows=$db->query('SELECT s.nombre sede,p.nombre_comercial producto,i.stock_actual,i.stock_minimo FROM inventario_sucursal i JOIN sucursales s USING(id_sucursal) JOIN insumos p USING(id_producto) WHERE i.stock_actual<=i.stock_minimo'.$filtroSedeStock.$fStock.' ORDER BY i.stock_actual ASC')->fetchAll();
 $agotados=0;foreach($rows as $rr)if((int)$rr['stock_actual']===0)$agotados++;
 $hist=$db->query('SELECT a.fecha_generacion,s.nombre sede,p.nombre_comercial producto,a.tipo_alerta,a.estado,a.mensaje FROM alertas_inventario a JOIN sucursales s USING(id_sucursal) JOIN insumos p USING(id_producto) WHERE 1=1'.$filtroSede.$fHist.' ORDER BY a.fecha_generacion DESC LIMIT 300')->fetchAll();
 $pdfParams=['tipo'=>'alertas'];
 foreach([['suc',$sucF],['prod',$prodF],['disp',$dispF],['min',$minF],['nivel',$nivelF]] as $pp)if($pp[1]!==''&&$pp[1]!==0)$pdfParams[$pp[0]]=$pp[1];
 $pdfUrl='exportar.php?'.http_build_query($pdfParams);
 ?>
 <h2>Alertas de inventario</h2>
 <p class="muted">Insumos agotados (stock 0) en el filtro actual: <b><?=$agotados?></b>. Filtre por columna y descargue el PDF de los resultados.</p>
 <section><h3>Stock crítico y bajo</h3>
 <form method="get" class="filter-bar"><input type="hidden" name="m" value="alertas">
 <div class="f"><label>Sucursal</label><select name="suc"><option value="">Todas</option><?php foreach($sucOpc as $x):?><option value="<?=(int)$x['id_sucursal']?>"<?=$sucF===(int)$x['id_sucursal']?' selected':''?>><?=h($x['nombre'])?></option><?php endforeach?></select></div>
 <div class="f"><label>Producto</label><select name="prod"><option value="">Todos</option><?php foreach($prodOpc as $x):?><option value="<?=(int)$x['id_producto']?>"<?=$prodF===(int)$x['id_producto']?' selected':''?>><?=h($x['nombre_comercial'])?></option><?php endforeach?></select></div>
 <div class="f"><label>Disponible</label><select name="disp"><option value="">Todos</option><?php foreach($dispOpc as $v):?><option value="<?=(int)$v?>"<?=$dispF===(int)$v?' selected':''?>><?=(int)$v?></option><?php endforeach?></select></div>
 <div class="f"><label>Mínimo</label><select name="min"><option value="">Todos</option><?php foreach($minOpc as $v):?><option value="<?=(int)$v?>"<?=$minF===(int)$v?' selected':''?>><?=(int)$v?></option><?php endforeach?></select></div>
 <div class="f"><label>Nivel</label><select name="nivel"><option value="">Todos</option><option value="Agotado"<?=$nivelF==='Agotado'?' selected':''?>>Agotado</option><option value="Bajo"<?=$nivelF==='Bajo'?' selected':''?>>Bajo</option></select></div>
 <div class="f"><button class="btn btn-primary" type="submit">Filtrar</button></div>
 <div class="f"><button type="button" class="btn" onclick="location.href='<?=h($pdfUrl)?>'">Descargar PDF</button></div>
 </form>
 <?php if(!$rows):?><p class="empty">No hay insumos con estos filtros.</p><?php else:?>
 <div class="table-wrap"><table><thead><tr><th>Sucursal</th><th>Producto</th><th class="num">Disponible</th><th class="num">Mínimo</th><th>Nivel</th></tr></thead><tbody>
 <?php foreach($rows as $r):$critico=(int)$r['stock_actual']===0;?><tr><td><?=h($r['sede'])?></td><td><?=h($r['producto'])?></td><td class="num"><b><?=(int)$r['stock_actual']?></b></td><td class="num"><?=(int)$r['stock_minimo']?></td><td><span class="chip <?=$critico?'bad':'warn'?>"><?=$critico?'Crítico · agotado':'Bajo'?></span></td></tr><?php endforeach?>
 </tbody></table></div><?php endif;?></section>
 <section><h3>Historial de alertas</h3>
 <form method="get" class="filter-bar"><input type="hidden" name="m" value="alertas">
 <div class="f"><label>Fecha</label><span class="date-row"><input type="date" name="h_fecha" value="<?=h(strlen($hFecha)===10?$hFecha:'')?>"><label class="check-inline"><input type="checkbox" onchange="cambiarFecha(this,'h_fecha')"<?=strlen($hFecha)===7?' checked':''?>> Mes</label></span></div>
 <div class="f"><label>Sucursal</label><select name="h_suc"><option value="">Todas</option><?php foreach($sucOpc as $x):?><option value="<?=(int)$x['id_sucursal']?>"<?=$hSuc===(int)$x['id_sucursal']?' selected':''?>><?=h($x['nombre'])?></option><?php endforeach?></select></div>
 <div class="f"><label>Producto</label><select name="h_prod"><option value="">Todos</option><?php foreach($prodOpc as $x):?><option value="<?=(int)$x['id_producto']?>"<?=$hProd===(int)$x['id_producto']?' selected':''?>><?=h($x['nombre_comercial'])?></option><?php endforeach?></select></div>
 <div class="f"><label>Tipo</label><select name="h_tipo"><option value="">Todos</option><option value="Stock_Bajo"<?=$hTipo==='Stock_Bajo'?' selected':''?>>Stock bajo</option><option value="Stock_Critico"<?=$hTipo==='Stock_Critico'?' selected':''?>>Stock crítico</option></select></div>
 <div class="f"><label>Estado</label><select name="h_estado"><option value="">Todos</option><?php foreach(['Abierta','En Gestion','Resuelta','Descartada'] as $es):?><option value="<?=$es?>"<?=$hEstado===$es?' selected':''?>><?=$es?></option><?php endforeach?></select></div>
 <div class="f"><label>Mensaje</label><select name="h_msg"><option value="">Todos</option><?php foreach($msgOpc as $mns):?><option value="<?=h($mns)?>"<?=$hMsg===$mns?' selected':''?>><?=h($mns)?></option><?php endforeach?></select></div>
 <div class="f"><button class="btn btn-primary" type="submit">Filtrar</button></div>
 </form>
 <div class="table-wrap"><table id="tablaAlertas"><thead><tr><th class="sortable">Fecha</th><th class="sortable">Sucursal</th><th class="sortable">Producto</th><th>Tipo</th><th>Estado</th><th>Mensaje</th></tr></thead><tbody>
 <?php foreach($hist as $a):
   $abierta=in_array($a['estado'],['Abierta','En Gestion'],true); ?>
 <tr><td><?=h(date('d/m/Y H:i',strtotime($a['fecha_generacion'])))?></td><td><?=h($a['sede'])?></td><td><?=h($a['producto'])?></td><td><?=h(str_replace('_',' ',$a['tipo_alerta']))?></td><td><span class="chip <?=$abierta?'warn':'ok'?>"><?=h($a['estado'])?></span></td><td><?=h($a['mensaje'])?></td></tr>
 <?php endforeach?></tbody></table></div></section><?php } elseif($mod==='sesiones') {
 if(!$isAdmin){http_response_code(403);die('Solo el administrador puede ver los accesos.');}
  
 ?><h2>Sesiones y accesos</h2>
 <section><h3>Conectados ahora</h3><table><tr><th>Usuario</th><th>Ingreso</th><th>Tiempo en sesión</th></tr><?php foreach($db->query("SELECT u.nombre,u.apellido,u.correo,s.fecha_inicio,TIMESTAMPDIFF(SECOND,s.fecha_inicio,NOW()) seg FROM sesiones_usuario s JOIN usuarios u ON u.id_usuario=s.id_usuario WHERE s.activa=1 ORDER BY s.fecha_inicio DESC") as $r):?><tr><td><?=h($r['nombre'].' '.$r['apellido'])?> (<?=h($r['correo'])?>)</td><td><?=h($r['fecha_inicio'])?></td><td><span class="contador-sesion" data-seg="<?=h($r['seg'])?>"><?=h(fmtDur($r['seg']))?></span></td></tr><?php endforeach?></table></section>
 <section><h3>Historial de ingresos</h3><table><tr><th>Usuario</th><th>Ingreso</th><th>Salida</th><th>Duración</th></tr><?php foreach($db->query("SELECT u.nombre,u.apellido,u.correo,s.fecha_inicio,s.fecha_fin,TIMESTAMPDIFF(SECOND,s.fecha_inicio,COALESCE(s.fecha_fin,NOW())) seg FROM sesiones_usuario s JOIN usuarios u ON u.id_usuario=s.id_usuario ORDER BY s.fecha_inicio DESC LIMIT 300") as $r):?><tr><td><?=h($r['nombre'].' '.$r['apellido'])?> (<?=h($r['correo'])?>)</td><td><?=h($r['fecha_inicio'])?></td><td><?=h($r['fecha_fin']??'En curso')?></td><td><?=h(fmtDur($r['seg']))?></td></tr><?php endforeach?></table></section>

<?php } elseif($mod==='reportes') {
  $sedesR=$db->query("SELECT id_sucursal,nombre FROM sucursales ORDER BY nombre")->fetchAll();
  $usuariosR=$db->query("SELECT id_usuario,nombre,apellido,area FROM usuarios WHERE estado='Activo' ORDER BY nombre")->fetchAll();
  $areasR=$db->query("SELECT DISTINCT area FROM usuarios WHERE area<>'' AND estado='Activo' ORDER BY area")->fetchAll(PDO::FETCH_COLUMN);
  $ra=$_GET['area']??'';$rArea=in_array($ra,$areasR,true)?$ra:'';
  $rSede=ctype_digit((string)($_GET['sede']??''))?(int)$_GET['sede']:0;
  $rUsr=ctype_digit((string)($_GET['usr']??''))?(int)$_GET['usr']:0;
  $rv=$_GET['cat']??'';$rCat=in_array($rv,['','Insumos Descartables','Insumos Reutilizables'],true)?$rv:'';
  $rFecha=trim((string)($_GET['fecha']??''));if(!preg_match('/^\d{4}-\d{2}(-\d{2})?$/',$rFecha))$rFecha='';
  $rFsalida=trim((string)($_GET['fechasalida']??''));if(!preg_match('/^\d{4}-\d{2}(-\d{2})?$/',$rFsalida))$rFsalida='';
  $rVenc=trim((string)($_GET['vencimiento']??''));if(!preg_match('/^\d{4}-\d{2}(-\d{2})?$/',$rVenc))$rVenc='';
  if($rCat!==''){$rSede=0;$rUsr=0;$rArea='';$rFecha='';$rFsalida='';$rVenc='';} // con categoría activa, los demás filtros se ignoran
  $rvTipo=$_GET['tipo']??'';$rTipo=in_array($rvTipo,['','ingresos','existencias','alertas','aprobados','salidas','sucursal','areas','comparativa','movimientos'],true)?$rvTipo:'';
  $titulosReporte=['ingresos'=>'Reportes insumos','existencias'=>'Reportes Stock','sucursal'=>'Reportes Sucursal','areas'=>'Reportes por área','comparativa'=>'Comparación de existencias','movimientos'=>'Movimientos por sucursal','alertas'=>'Alertas de stock','aprobados'=>'Insumos aprobados','salidas'=>'Salidas registradas'];
  if(!is_operador($db)){$suR=sucursal_del_usuario($db);$nomSuc=$suR['nombre']??'';$idSucUsuario=(int)($suR['id_sucursal']??0);$sedesR=array_values(array_filter($sedesR,function($x)use($idSucUsuario){return (int)$x['id_sucursal']===$idSucUsuario;}));$usuariosR=array_values(array_filter($usuariosR,function($x)use($nomSuc){return ($x['area']??'')===$nomSuc;}));$rSede=$idSucUsuario;}
  $reportes=[
    ['existencias','Existencias por sucursal','Disponible y stock mínimo por insumo; filtrable por sucursal, personal, categoría y fechas.','existencias'],
    ['alertas','Alertas de stock','Insumos con stock bajo o agotado; filtrable por sucursal, personal y fecha de vencimiento.','alertas'],
    ['ingresos','Reporte de ingresos','Ingresos por fecha y hora; filtrable por sucursal, personal, categoría y fecha.','reportes'],
    ['aprobados','Insumos aprobados','Aprobaciones por fecha y hora; filtrable por sucursal, personal, categoría y fecha.','reportes'],
    ['salidas','Salidas registradas','Salidas de sucursales y personal; filtrable por sucursal, personal, categoría y fecha.','reportes'],
    ['areas','Reportes por área','Insumos registrados agrupados por área; filtrable por sucursal y fechas.','reportes'],
    ['comparativa','Comparación de existencias','Existencias del mismo insumo en todas las sucursales, una columna por sucursal.','reportes'],
    ['movimientos','Movimientos por sucursal','Ingresos, salidas y ajustes por sucursal, área, usuario y fecha.','reportes'],
  ];
  $visibles=array_values(array_filter($reportes,function($r)use($db){return can_module($db,$r[3])&&($r[0]!=='comparativa'||is_operador($db));}));
  $mostrarFiltros=true;$mostrarSucursal=true; // se muestran todos los reportes; el elegido queda activo (resaltado y primero)
  $personalSede=[];
  foreach($sedesR as $sx){$nn=[];foreach($usuariosR as $u){if(($u['area']??'')===$sx['nombre'])$nn[]=trim($u['nombre'].' '.$u['apellido']);}$personalSede[(int)$sx['id_sucursal']]=implode(', ',$nn);}
  $personalInicial=($rSede&&isset($personalSede[$rSede]))?($personalSede[$rSede]?:'Sin personal asignado'):'Todo el personal';
  ?>
<script>window.addEventListener('DOMContentLoaded',function(){window.scrollTo(0,0);});</script>
<h2><?=h($titulosReporte[$rTipo]??'Reportes en PDF')?></h2>
<?php if(!is_operador($db)):$suRpt=sucursal_del_usuario($db);?><p class="muted"><b>Sucursal: <?=h($suRpt['nombre']??'—')?></b>. Solo puede consultar los reportes de su sucursal; no tiene acceso a los reportes generales de otras sucursales.</p><?php endif?>
<section>
 <p class="muted">Elija el reporte y pulse <b>Descargar PDF</b>. Puede filtrar por sucursal; se incluyen todas las sucursales activas.</p>
 <form method="get" action="exportar.php" class="report-form">
<?php if($mostrarFiltros):?>
  <div class="filter-bar">
   <div class="f"><label for="rsede">Sucursal</label><select name="sede" id="rsede" onchange="sincronizarPersonal()"><option value="">Todas las sucursales</option><?php foreach($sedesR as $x):?><option value="<?=(int)$x['id_sucursal']?>"<?=$rSede===(int)$x['id_sucursal']?' selected':''?>><?=h($x['nombre'])?></option><?php endforeach?></select></div>
   <div class="f"><label for="rusu">Usuario / personal</label><input type="text" id="rusu" value="<?=h($personalInicial)?>" readonly tabindex="-1" aria-readonly="true" title="Personal a cargo de la sucursal seleccionada (solo lectura)"></div>
   <div class="f"><label for="rcat">Categoría</label><select name="cat" id="rcat" onchange="bloquearPorCategoria()"><option value="">Todas</option><option value="Insumos Descartables"<?=$rCat==='Insumos Descartables'?' selected':''?>>Insumos Descartables</option><option value="Insumos Reutilizables"<?=$rCat==='Insumos Reutilizables'?' selected':''?>>Insumos Reutilizables</option></select></div>
   <div class="f"><label for="rarea">Personal a cargo de...</label><select id="rarea" disabled><option value="">Todas las áreas</option><?php foreach($areasR as $ar):?><option value="<?=h($ar)?>"<?=$rArea===$ar?' selected':''?>><?=h($ar)?></option><?php endforeach?></select></div>
    <div class="f"><label for="rfecha">Fecha ingreso</label><span class="date-row"><input type="date" name="fecha" id="rfecha" value="<?=h(strlen($rFecha)===10?$rFecha:'')?>"><label class="check-inline"><input type="checkbox" onchange="cambiarFecha(this,'rfecha')"<?=strlen($rFecha)===7?' checked':''?>> Mes</label></span></div>
   <div class="f"><label for="rfsalida">Fecha de salida</label><span class="date-row"><input type="date" name="fechasalida" id="rfsalida" value="<?=h(strlen($rFsalida)===10?$rFsalida:'')?>"><label class="check-inline"><input type="checkbox" onchange="cambiarFecha(this,'rfsalida')"<?=strlen($rFsalida)===7?' checked':''?>> Mes</label></span></div>
   <div class="f"><label for="rvenc">Fecha de vencimiento</label><span class="date-row"><input type="date" name="vencimiento" id="rvenc" value="<?=h(strlen($rVenc)===10?$rVenc:'')?>"><label class="check-inline"><input type="checkbox" onchange="cambiarFecha(this,'rvenc')"<?=strlen($rVenc)===7?' checked':''?>> Mes</label></span></div>
   <div class="f"><button type="button" class="btn btn-primary" onclick="filtrarReportes()">Filtrar</button></div>
  </div>
<?php endif?>
  <div class="guide-cards">
   <?php foreach($visibles as $r):?>
   <article<?=$r[0]===$rTipo?' class="reporte-activo"':''?>><span class="guide-symbol" aria-hidden="true"><?=ui_icono('reportes')?></span><b><?=h($r[1])?></b><p><?=h($r[2])?></p>
    <button type="button" onclick="verReporte('<?=h($r[0])?>')">Vista previa</button> <button type="submit" name="tipo" value="<?=h($r[0])?>">Descargar PDF</button></article>
   <?php endforeach?>
  </div>
 </form>
<?php if($mostrarSucursal):?><div class="guide-cards" style="margin-top:16px"><article id="card-sucursal"<?=$rTipo==='sucursal'?' class="reporte-activo"':''?>>
  <span class="guide-symbol" aria-hidden="true"><?=ui_icono('exportar')?></span><b>Reportes Sucursal</b>
  <p>Genera un PDF con los datos de una sola sucursal: ID, nombre, dirección, teléfono, estado y fecha de creación.</p>
  <div class="f"><label for="sucursalReporteUnico">Sucursal</label><select id="sucursalReporteUnico"><?php foreach($sedesR as $x):?><option value="<?=(int)$x['id_sucursal']?>"<?=$rSede===(int)$x['id_sucursal']?' selected':''?>><?=h($x['nombre'])?></option><?php endforeach?></select></div>
  <button type="button" onclick="verReporte('sucursal')">Vista previa</button> <button type="button" onclick="descargarSucursal()">Descargar PDF</button>
 </article></div>
<?php endif?>
</section>
<div class="modal-reporte" id="modalReporte" hidden onclick="if(event.target===this)cerrarReporte()">
 <div class="modal-reporte-card">
  <h1 id="rp-titulo">Vista previa del reporte</h1>
  <iframe id="rp-frame" title="Vista previa"></iframe>
  <div class="modal-actions"><button type="button" onclick="document.getElementById('rp-frame').contentWindow.print()">Imprimir</button>
   <button type="button" class="btn" onclick="cerrarReporte()">Cerrar</button></div>
 </div>
</div>
<style>
.modal-reporte{position:fixed;inset:0;background:rgba(15,30,40,.55);display:flex;align-items:center;justify-content:center;z-index:9999;padding:18px}
.modal-reporte[hidden]{display:none}
.modal-reporte-card{background:#fff;border-radius:12px;padding:20px;width:min(1000px,96vw);max-height:92vh;overflow:auto}
.modal-reporte-card h1{font-size:18px;margin:0 0 10px}
.modal-reporte-card iframe{width:100%;height:62vh;border:1px solid #d9e2e7;background:#fff}
.report-form{margin:0}
.report-form .filter-bar{margin-bottom:12px}
.report-form .guide-cards{margin-top:0}
.guide-cards article.reporte-activo{border-color:#5fd3c6;box-shadow:0 0 0 2px rgba(95,211,198,.35)}
</style>
<script>
function verReporte(tipo){
 var src='reporte_vista.php?tipo='+encodeURIComponent(tipo);
 if(tipo==='sucursal'){
  var s=document.getElementById('sucursalReporteUnico');
  if(!s||!s.value){alert('Seleccione una sucursal.');return;}
  src+='&sede='+encodeURIComponent(s.value);
 }else{
  [['rsede','sede'],['rcat','cat'],['rfecha','fecha'],['rfsalida','fechasalida'],['rvenc','vencimiento']].forEach(function(p){var el=document.getElementById(p[0]);if(el&&!el.disabled&&el.value)src+='&'+p[1]+'='+encodeURIComponent(el.value);});
 }
 document.getElementById('rp-frame').src=src;
 document.getElementById('rp-titulo').textContent='Vista previa: '+(tipo==='sucursal'?'Reportes Sucursal':tipo);
 document.getElementById('modalReporte').removeAttribute('hidden');
}
function descargarSucursal(){
 var s=document.getElementById('sucursalReporteUnico');
 if(!s||!s.value){alert('Seleccione una sucursal.');return;}
 location.href='exportar.php?tipo=sucursal&sede='+encodeURIComponent(s.value);
}
function cerrarReporte(){document.getElementById('modalReporte').setAttribute('hidden','');}
var PERSONAL=<?=json_encode($personalSede,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
function sincronizarPersonal(){
 var s=document.getElementById('rsede'),u=document.getElementById('rusu'),a=document.getElementById('rarea');
 if(!s||!u)return;
 var id=s.value;
 u.value=(id&&PERSONAL[id]!==undefined)?(PERSONAL[id]||'Sin personal asignado'):'Todo el personal';
 if(a){var nom=id?s.options[s.selectedIndex].text:'';a.value='';for(var i=0;i<a.options.length;i++){if(nom&&a.options[i].value===nom){a.value=nom;break;}}}
}
function bloquearPorCategoria(){
 var c=document.getElementById('rcat');if(!c)return;
 var on=c.value!=='';
 ['rsede','rfecha','rfsalida','rvenc'].forEach(function(id){var el=document.getElementById(id);if(!el)return;if(on)el.value='';el.disabled=on;});
 document.querySelectorAll('.report-form .date-row input[type=checkbox]').forEach(function(k){k.disabled=on;});
 var u=document.getElementById('rusu');if(u)u.disabled=on;
 sincronizarPersonal();
}
document.addEventListener('DOMContentLoaded',function(){sincronizarPersonal();bloquearPorCategoria();});
<?php if($rTipo!==''):?>
document.addEventListener('DOMContentLoaded',function(){
 var c=document.querySelector('.reporte-activo');
 var grid=document.querySelector('.guide-cards');
 if(c&&grid){grid.insertBefore(c,grid.firstChild);}
 window.scrollTo(0,0);
});
<?php endif?>
</script><?php } ?></main></div>
<script>(function(){var els=document.querySelectorAll('.contador-sesion');if(!els.length)return;function fmt(s){s=Math.max(0,parseInt(s,10)||0);var h=Math.floor(s/3600),m=Math.floor((s%3600)/60),x=s%60;return h>0?h+' h '+m+' min':(m>0?m+' min '+x+' s':x+' s');}els.forEach(function(el){var seg=parseInt(el.getAttribute('data-seg'),10)||0;el.textContent=fmt(seg);setInterval(function(){seg++;el.textContent=fmt(seg);},1000);});})();</script>
<script>function verClave(btn){var input=btn.parentNode.querySelector('input');if(!input)return;var mostrar=input.type==='password';input.type=mostrar?'text':'password';btn.textContent=mostrar?'Ocultar':'Mostrar';}
function cambiarFecha(chk,id){var el=document.getElementById(id);if(!el)return;el.type=chk.checked?'month':'date';if(chk.checked&&el.value.length===10)el.value=el.value.slice(0,7);else if(!chk.checked&&el.value.length===7)el.value=el.value+'-01';}
document.addEventListener('DOMContentLoaded',function(){document.querySelectorAll('input[type=checkbox][onchange]').forEach(function(c){var m=c.getAttribute('onchange').match(/cambiarFecha\(this,\s*'([^']+)'\)/);if(m)cambiarFecha(c,m[1]);});});
function filtrarReportes(){var u='sistema.php?m=reportes';[['rsede','sede'],['rcat','cat'],['rfecha','fecha'],['rfsalida','fechasalida'],['rvenc','vencimiento']].forEach(function(p){var el=document.getElementById(p[0]);if(el&&!el.disabled&&el.value)u+='&'+p[1]+'='+encodeURIComponent(el.value);});var tp=<?=json_encode($rTipo)?>;if(tp)u+='&tipo='+encodeURIComponent(tp);window.location.href=u;}</script>
<script src="assets/js/app.js?v=8" defer></script><?php ui_logout_dialog(); ?></body></html>
