<?php
/** Componentes de interfaz compartidos. No modifica la base de datos ni el login. */
if(!function_exists('h')){function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}}
if(!function_exists('fmtDur')){function fmtDur($seg){$seg=max(0,(int)$seg);$h=floor($seg/3600);$m=floor(($seg%3600)/60);$s=$seg%60;return $h>0?$h.' h '.$m.' min':($m>0?$m.' min '.$s.' s':$s.' s');}}

/** Etiqueta legible para columnas de base de datos (nunca se muestran nombres técnicos). */
function etiqueta($col){
  static $mapa=[
    'nombre'=>'Nombre','direccion'=>'Dirección','telefono'=>'Teléfono','estado'=>'Estado',
    'descripcion'=>'Descripción','categoria'=>'Categoría','codigo_interno'=>'Código interno (automático)','nombre_comercial'=>'Nombre de Insumos',
    'descripcion_tecnica'=>'Descripción técnica',
    'fecha_vencimiento'=>'Fecha de vencimiento','identificacion_fiscal'=>'NIT / identificación fiscal',
    'contacto'=>'Contacto','correo'=>'Usuario','area'=>'A cargo de...','dni_cedula'=>'CI / cédula','apellido'=>'Apellido',
    'fecha_creacion'=>'Fecha de creación',
    'id_sucursal'=>'Sucursal','id_usuario'=>'Usuario','id_producto'=>'Insumo'
  ];
  if(isset($mapa[$col]))return $mapa[$col];
  if(strpos($col,'id_')===0)return 'ID';
  return ucfirst(str_replace('_',' ',$col));
}

/** Iconos en SVG (no dependen de la fuente del equipo, así nunca aparecen como cuadros vacíos). */
function ui_icono($nombre){
  static $trazos=[
    'inicio'=>'<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/>',
    'operaciones'=>'<path d="M7 20V4M7 4L4 7M7 4l3 3"/><path d="M17 4v16M17 20l-3-3M17 20l3-3"/>',
    'consumo'=>'<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
    'historial'=>'<path d="M8 6h12M8 12h12M8 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
    'reporte'=>'<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    'sede'=>'<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
    'producto'=>'<path d="M3 7l9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/>',
    'usuario'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    'existencias'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    'alerta'=>'<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/>',
    'reportes'=>'<path d="M6 3h9l4 4v14H6z"/><path d="M9 13h7M9 17h7M9 9h3"/>',
    'exportar'=>'<path d="M12 4v12M6 11l6 6 6-6M4 20h16"/>',
    'sesiones'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'menu'=>'<path d="M4 7h16M4 12h16M4 17h16"/>',
    'info'=>'<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
  ];
  if($nombre==='cruz')return '<svg class="icon-solid" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9.5 3h5v6.5H21v5h-6.5V21h-5v-6.5H3v-5h6.5z"/></svg>';
  $d=$trazos[$nombre]??$trazos['info'];
  return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$d.'</svg>';
}

function ui_sesion($db){
  if(empty($_SESSION['id_sesion']))return '';
  $q=$db->prepare('SELECT fecha_inicio,TIMESTAMPDIFF(SECOND,fecha_inicio,NOW()) seg FROM sesiones_usuario WHERE id_sesion=?');
  $q->execute([(int)$_SESSION['id_sesion']]);
  $r=$q->fetch();
  if(!$r)return '';
  return '<small class="sesion">Ingreso '.h(date('d/m H:i',strtotime($r['fecha_inicio']))).' · En sesión <span class="contador-sesion" data-seg="'.(int)$r['seg'].'">'.h(fmtDur($r['seg'])).'</span></small>';
}

/**
 * Menú completo. Cada opción indica el permiso necesario:
 * null = cualquier usuario con sesión, 'admin' = solo administrador,
 * o el nombre de un módulo validado por can_module().
 */
function ui_nav($db){
  // Los grupos ya no llevan título: cada uno se representa solo con un separador.
  // El último campo de cada opción es el permiso que debe cumplir el usuario.
  $grupos=[
    [
      ['sistema.php?m=sucursales','Sucursal','sede','m_sucursales','admin'],
      ['sistema.php?m=usuarios','Usuarios','usuario','m_usuarios','solo_admin'],
      ['sistema.php?m=insumos','Insumos','producto','m_insumos','insumos'],
    ],
    [
      ['operaciones.php','Salidas Insumos','operaciones','operaciones','operaciones'],
      ['flujos_avanzados.php','Ajustes de inventario','consumo','flujos','flujos'],
      ['devoluciones.php','Devoluciones','operaciones','devoluciones','devoluciones'],
      ['sistema.php?m=alertas','Alertas Stock','alerta','alertas','alertas'],
      ['sistema.php?m=inventario','Existencia por Stock','existencias','inventario','inventario'],
    ],
    [
      ['sistema.php?m=reportes&tipo=ingresos','Reportes insumos','reporte','reportes','reportes'],
      ['sistema.php?m=reportes&tipo=existencias','Reportes Stock','reportes','reportes_stock','reportes'],
      ['sistema.php?m=reportes&tipo=sucursal','Reportes Sucursal','exportar','reportes_sucursal','reportes'],
    ],
    [
      ['sistema.php?m=sesiones','Sesiones y accesos','sesiones','sesiones','admin'],
    ],
  ];
  $puede=function($permiso)use($db){
    if($permiso===null)return true;
    if($permiso==='admin')return is_admin($db);
    if($permiso==='solo_admin')return es_admin_login($db);
    if($permiso==='operaciones')return can_module($db,'operaciones');
    if($permiso==='devoluciones')return is_operador($db);
    return can_module($db,$permiso);
  };
  $out=[];
  foreach($grupos as $items){
    $visibles=array_values(array_filter($items,function($it)use($puede){return $puede($it[4]);}));
    if($visibles)$out[]=$visibles;
  }
  return $out;
}

/** Imprime el menú lateral; $activo es la clave de la opción actual. */
function ui_sidebar($db,$activo){
  echo '<nav class="sidebar" id="menuPrincipal" aria-label="Menú principal">';
  foreach(ui_nav($db) as $items){
    echo '<div class="nav-separator" aria-hidden="true"></div>';
    foreach($items as $it){
      $esActiva=($activo===$it[3]);
      echo '<a'.($esActiva?' class="active" aria-current="page"':'').' href="'.h($it[0]).'"><span class="ico" aria-hidden="true">'.ui_icono($it[2]).'</span><span>'.h($it[1]).'</span></a>';
    }
  }
  echo '</nav>';
}

function ui_header($db,$titulo,$seccion,$activo){
  ?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?=h($titulo)?> | Clínica SABIMEDIC JESUS</title><link rel="stylesheet" href="assets/css/app.css?v=13"></head><body>
<a class="skip-link" href="#contenido">Ir al contenido</a>
<div class="system-strip">Sistema de información web · Registro y control de entrada, salida y existencias · Clínica SABIMEDIC JESUS · Oruro – Bolivia</div>
<header class="top">
  <button class="sidebar-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="menuPrincipal"><?=ui_icono('menu')?></button>
  <div class="brand"><span class="brand-icon" aria-hidden="true"><?=ui_icono('cruz')?></span><span>Clínica SABIMEDIC JESUS<small>Control de entrada, salida y existencias de insumos quirúrgicos</small></span></div>
  <div class="top-user">
    <span class="avatar" aria-hidden="true"><?=h(mb_strtoupper(mb_substr($_SESSION['nombre']??'',0,1,'UTF-8'),'UTF-8'))?></span>
    <span class="who"><?=h($_SESSION['nombre']??'')?><?=ui_sesion($db)?></span>
    <a class="logout" href="sistema.php?salir=1" data-nombre="<?=h($_SESSION['nombre']??'')?>" data-area="<?=h($_SESSION['area']??'')?>">Cerrar sesión</a>
  </div>
</header>
<div class="clinical-bar"><span><span class="pulse" aria-hidden="true"></span><b>Clínica SABIMEDIC JESUS</b> · Servicio de Farmacia e Insumos</span>
<span class="bar-right"><span data-clock></span><a href="sistema.php?m=alertas">Alertas</a><a href="sistema.php?m=inventario">Existencias</a></span></div>
<div class="layout">
<?php ui_sidebar($db,$activo); ?>
<main id="contenido" tabindex="-1">
<nav class="breadcrumb" aria-label="Ubicación"><a href="sistema.php">Panel</a> <span aria-hidden="true">/</span> <b><?=h($seccion)?></b></nav>
<?php
}

function ui_logout_dialog(){
  ?>
<style>
.logout-modal{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;z-index:10000;padding:18px}
.logout-modal[hidden]{display:none}
.logout-modal-card{background:#fff;border:1px solid #d8dee2;border-radius:10px;padding:20px 24px;width:min(480px,94vw);box-shadow:0 12px 40px rgba(0,0,0,.25)}
.logout-modal-card h2{margin:0 0 10px;font-size:16px;color:#143a52}
.logout-modal-card p{margin:0 0 8px;font-size:14px;line-height:1.5}
.logout-actions{display:flex;gap:10px;margin-top:16px}
</style>
<div class="logout-modal" id="logoutModal" hidden onclick="if(event.target===this)cerrarLogout()">
 <div class="logout-modal-card">
  <h2>Cerrar sesión</h2>
  <p id="logoutMsj"></p>
  <p class="muted">Cierre automático por inactividad: 15 min</p>
  <div class="logout-actions">
   <button type="button" class="btn" onclick="cerrarLogout()">Cancelar</button>
   <button type="button" class="btn btn-danger" id="logoutConfirmar">Cerrar sesión</button>
  </div>
 </div>
</div>
<script>
function cerrarLogout(){var m=document.getElementById('logoutModal');if(m)m.setAttribute('hidden','');}
document.addEventListener('DOMContentLoaded',function(){
 var modal=document.getElementById('logoutModal');if(!modal)return;
 document.querySelectorAll('a.logout').forEach(function(a){
  a.addEventListener('click',function(e){
   e.preventDefault();
   document.getElementById('logoutMsj').textContent=(a.dataset.nombre||'')+' · '+(a.dataset.area||'')+' ¿Cerrar sesión?';
   document.getElementById('logoutConfirmar').onclick=function(){window.location.href=a.href;};
   modal.removeAttribute('hidden');
  });
 });
});
</script>
<?php
}
function ui_footer(){
  ?></main></div><script src="assets/js/app.js?v=8" defer></script><?php ui_logout_dialog(); ?></body></html><?php
}
