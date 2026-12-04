<?php
/** Seguridad centralizada SABIMEDIC JESUS. No requiere cambios en la base de datos. */
if(!function_exists('str_starts_with')){function str_starts_with($s,$p){return strncmp((string)$s,(string)$p,strlen((string)$p))===0;}}
if(!function_exists('str_contains')){function str_contains($s,$p){return $p===''||strpos((string)$s,(string)$p)!==false;}}
if(!function_exists('str_ends_with')){function str_ends_with($s,$p){return $p===''||substr_compare((string)$s,(string)$p,-strlen((string)$p))===0;}}
if(!function_exists('h')){function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}}
function csrf_token(){if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));return $_SESSION['csrf_token'];}
function csrf_field(){return '<input type="hidden" name="csrf_token" value="'.h(csrf_token()).'">';}
function csrf_valid(){ $t=$_POST['csrf_token']??($_SERVER['HTTP_X_CSRF_TOKEN']??'');return is_string($t)&&!empty($_SESSION['csrf_token'])&&hash_equals($_SESSION['csrf_token'],$t); }
function csrf_die(){http_response_code(403);die('Solicitud no autorizada (token de seguridad invalido).');}
/** Roles funcionales basados en las cuentas existentes. No se alteran usuarios ni hashes.
 * Los identificadores de inicio de sesión se conservan tal como están en la base actual.
 */
function login_usuario($db){
  if(!empty($_SESSION['login']))return (string)$_SESSION['login'];
  if(empty($_SESSION['uid']))return '';
  $q=$db->prepare('SELECT correo FROM usuarios WHERE id_usuario=?');
  $q->execute([(int)$_SESSION['uid']]);
  return (string)$q->fetchColumn();
}
function rol_usuario($db){
  $u=strtolower(login_usuario($db));
  if($u==='admin')return 'Administrador general';
  if($u==='almacenero')return 'Almacenero';
  if(str_starts_with($u,'jefe_'))return 'Jefe de sucursal';
  if($u==='quirofano')return 'Personal de quirófano';
  if(in_array($u,['enfermeria','emergencia'],true))return 'Personal clínico';
  return 'Consulta';
}
function user_roles($db){return empty($_SESSION['uid'])?[]:[rol_usuario($db)];}
function es_admin_login($db){return rol_usuario($db)==='Administrador general';}
function is_admin($db){return es_admin_login($db);}
function is_almacenero($db){return rol_usuario($db)==='Almacenero';}
function is_almacen($db){return in_array(rol_usuario($db),['Administrador general','Almacenero'],true);}
function is_operador($db){return is_almacen($db);}
function is_consulta($db){return rol_usuario($db)==='Consulta';}
function is_jefe_sucursal($db){return rol_usuario($db)==='Jefe de sucursal';}
function is_quirofano($db){return rol_usuario($db)==='Personal de quirófano';}
function is_enfermeria($db){return login_usuario($db)==='enfermeria';}
function is_emergencia($db){return login_usuario($db)==='emergencia';}
/** Cualquier cuenta autenticada vinculada a una sucursal opera solo sobre esa sucursal. */
function is_usuario_sucursal($db){
  if(empty($_SESSION['uid']) || is_almacen($db)) return false;
  $su=sucursal_del_usuario($db);
  return is_array($su) && (int)($su['id_sucursal']??0)>0;
}
function descripcion_sacado($login){
  $mapa=['jefe_sur'=>'Jefe de Sucursal Sur','jefe_norte'=>'Jefe de Sucursal Norte',
    'jefe_corazon'=>'Jefe de Sucursal Corazón de Jesús','quirofano'=>'Personal de Quirófano',
    'enfermeria'=>'Personal de Enfermería','emergencia'=>'Personal de Emergencias',
    'admin'=>'Administrador general','almacenero'=>'Almacenero'];
  return $mapa[(string)$login]??'Usuario';
}
function sucursal_del_usuario($db){
  // 1) Cache de la sesion (se llena al iniciar sesion desde la BD).
  if(!empty($_SESSION['id_sucursal'])&&!empty($_SESSION['nombre_sucursal'])){
    return ['id_sucursal'=>(int)$_SESSION['id_sucursal'],'nombre'=>(string)$_SESSION['nombre_sucursal']];
  }
  // 2) Fuente real: asignacionguardada en usuarios.id_sucursal (migracion 019).
  $uid=(int)($_SESSION['uid']??0);
  if($uid>0){
    try{
      $q=$db->prepare("SELECT s.id_sucursal,s.nombre FROM usuarios u
                        JOIN sucursales s ON s.id_sucursal=u.id_sucursal
                        WHERE u.id_usuario=? AND s.estado='Activa' LIMIT 1");
      $q->execute([$uid]); $row=$q->fetch();
      if($row)return $row;
    }catch(Throwable $e){ /* instalacion sin migrar: usa respaldo abajo */ }
  }
  // 3) Respaldo solo para instalaciones aun no migradas: area = nombre de sucursal.
  if($uid>0){
    $q=$db->prepare("SELECT s.id_sucursal,s.nombre FROM usuarios u JOIN sucursales s ON u.area=s.nombre
                     WHERE u.id_usuario=? AND s.estado='Activa' LIMIT 1");
    $q->execute([$uid]); return $q->fetch()?:null;
  }
  return null;
}
function can_module($db,$mod){
  if(empty($_SESSION['uid']))return false;
  if(is_admin($db))return true;
  $map=[
    'inicio'=>['Almacenero','Jefe de sucursal','Personal de quirófano','Personal clínico','Consulta'],
    'insumos'=>['Almacenero','Jefe de sucursal','Personal de quirófano','Personal clínico','Consulta'],
    'inventario'=>['Almacenero','Jefe de sucursal','Personal de quirófano','Personal clínico','Consulta'],
    'alertas'=>['Almacenero','Jefe de sucursal'],
    'reportes'=>['Almacenero'],
    'sesiones'=>[], 'usuarios'=>[], 'sucursales'=>[], 'proveedores'=>['Almacenero'],
    'operaciones'=>['Almacenero'], 'devoluciones'=>['Almacenero'],
    'flujos'=>['Almacenero','Jefe de sucursal','Personal de quirófano'],
  ];
  // La asignación de sucursal, no el nombre del usuario, habilita las funciones locales.
  if(is_usuario_sucursal($db) && in_array($mod,['insumos','inventario','operaciones','reportes'],true)) return true;
  return in_array(rol_usuario($db),$map[$mod]??[],true);
}
function puede_reportes($db){return can_module($db,'reportes');}
function require_reportes($db){if(!puede_reportes($db)){http_response_code(403);die('No tiene permiso para acceder a estos reportes.');}}
function require_module($db,$mod){if(!can_module($db,$mod)){http_response_code(403);die('No tiene permiso para esta sección.');}}
function require_write_catalog($db){if(!is_almacen($db)){http_response_code(403);die('Solo administración o almacenero pueden modificar catálogos.');}}
function require_approval($db){if(!is_operador($db)){http_response_code(403);die('Solo administrador y almacenero pueden aprobar ajustes.');}}
function allowed_sites($db){
  static $cache=null;if($cache!==null)return $cache;if(empty($_SESSION['uid']))return $cache=[];
  if(is_almacen($db))return $cache=array_map('intval',$db->query("SELECT id_sucursal FROM sucursales WHERE estado='Activa'")->fetchAll(PDO::FETCH_COLUMN));
  $su=sucursal_del_usuario($db);return $cache=$su?[(int)$su['id_sucursal']]:[];
}
function site_allowed($db,$id){return in_array((int)$id,allowed_sites($db),true);}
function require_site($db,$id){if(!site_allowed($db,$id)){http_response_code(403);die('No tiene permiso sobre esa sucursal.');}}
/** Mantiene la sesión activa y registra la última actividad sin alterar el esquema. */
function touch_session($db=null){
  if(empty($_SESSION['uid'])) return;
  $now=time();
  $last=(int)($_SESSION['security_last_activity']??$now);
  $timeout=900; // 15 minutos de inactividad
  if($last>0 && ($now-$last)>$timeout){
    if($db && !empty($_SESSION['id_sesion'])){
      try{$db->prepare('UPDATE sesiones_usuario SET fecha_fin=NOW(),activa=0 WHERE id_sesion=? AND activa=1')->execute([(int)$_SESSION['id_sesion']]);}catch(Throwable $e){}
    }
    $_SESSION=[];
    if(session_status()===PHP_SESSION_ACTIVE){session_destroy();}
    header('Location: sistema.php?expired=1'); exit;
  }
  $_SESSION['security_last_activity']=$now;
  if($db && !empty($_SESSION['id_sesion'])){
    try{$db->prepare('UPDATE sesiones_usuario SET ultima_actividad=NOW() WHERE id_sesion=? AND activa=1')->execute([(int)$_SESSION['id_sesion']]);}catch(Throwable $e){}
  }
}

/** Cierra únicamente sesiones marcadas como activas y sin actividad reciente. */
function close_inactive_sessions($db=null,$minutos=15){
  if(!$db instanceof PDO) return 0;
  $minutos=max(1,min(1440,(int)$minutos));
  try{
    $sql='UPDATE sesiones_usuario SET fecha_fin=COALESCE(fecha_fin,NOW()), activa=0 WHERE activa=1 AND COALESCE(ultima_actividad,fecha_inicio) < DATE_SUB(NOW(), INTERVAL '.$minutos.' MINUTE)';
    return $db->exec($sql);
  }catch(Throwable $e){return 0;}
}
function security_login_throttle(){ $now=time();$list=$_SESSION['login_attempts']??[];$list=array_values(array_filter($list,function($t)use($now){return ($now-(int)$t)<600;}));if(count($list)>=5){$_SESSION['login_attempts']=$list;return max(0,600-($now-(int)$list[0]));}$_SESSION['login_attempts']=$list;return 0;}
function security_login_fail(){$_SESSION['login_attempts'][]=time();}
function security_login_success(){unset($_SESSION['login_attempts']);}
