<?php
session_start(); require_once __DIR__.'/config/db.php'; require_once __DIR__.'/includes/security.php';
if(empty($_SESSION['uid'])){header('Location: sistema.php');exit;}
$db=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
touch_session($db); require_module($db,'flujos');
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: sistema.php?m=insumos');exit;}
if(!csrf_valid()){csrf_die();}
if(!(is_jefe_sucursal($db)||is_quirofano($db))){http_response_code(403);die('Solo jefes y personal de sucursal pueden solicitar ajustes; administración y almacenero aprueban.');}
$suc=sucursal_del_usuario($db);
$prod=(int)($_POST['id_producto']??0);
$phy=(int)($_POST['physical']??0);
$note=trim((string)($_POST['note']??''));
if(!$suc||$prod<1||$phy<0){$_SESSION['solicitud_msg']='No se pudo registrar la solicitud. Revise los datos.';header('Location: sistema.php?m=insumos');exit;}
$q=$db->prepare('SELECT stock_actual FROM inventario_sucursal WHERE id_sucursal=? AND id_producto=?');
$q->execute([(int)$suc['id_sucursal'],$prod]);
$sys=$q->fetchColumn(); if($sys===false)$sys=0;
try{
  $db->beginTransaction();
  $numero='AJU-'.date('YmdHis').random_int(10,99);
  $db->prepare("INSERT INTO ajustes_inventario(numero_ajuste,id_sucursal,id_usuario_responsable,motivo,estado,observaciones) VALUES(?,?,?,'Conteo_Fisico','Pendiente_Aprobacion',?)")
     ->execute([$numero,(int)$suc['id_sucursal'],(int)$_SESSION['uid'],$note]);
  $id=(int)$db->lastInsertId();
  $db->prepare('INSERT INTO ajustes_inventario_detalle(id_ajuste,id_producto,cantidad_sistema,cantidad_fisica,motivo_detalle) VALUES(?,?,?,?,?)')
     ->execute([$id,$prod,(int)$sys,$phy,$note]);
  $db->commit();
  $_SESSION['solicitud_msg']='Solicitud '.$numero.' enviada para '.$suc['nombre'].'. Está en espera de aprobación.';
}catch(Throwable $e){
  if($db->inTransaction())$db->rollBack();
  $_SESSION['solicitud_msg']='No se pudo registrar la solicitud. Intente de nuevo.';
}
header('Location: sistema.php?m=insumos');exit;
