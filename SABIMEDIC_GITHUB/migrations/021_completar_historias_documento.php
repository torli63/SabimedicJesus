<?php
/** Migración aditiva HU23/HU24-HU29. No modifica usuarios, contraseñas, hashes ni elimina datos. */
session_start();
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/security.php';
if(PHP_SAPI!=='cli' && empty($_SESSION['uid'])){header('Location: ../sistema.php');exit;}
$db=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if(PHP_SAPI!=='cli' && !es_admin_login($db)){http_response_code(403);die('Solo el administrador puede ejecutar esta migración.');}
function hasColumn(PDO $db,string $table,string $column):bool{
  $q=$db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
  $q->execute([$table,$column]); return (int)$q->fetchColumn()>0;
}
// Tabla de auditoría de acceso: crear solo si no existe.
$db->exec("CREATE TABLE IF NOT EXISTS intentos_login (id_intento BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, usuario_ingresado VARCHAR(150) NULL, direccion_ip VARCHAR(45) NULL, fecha_intento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, resultado ENUM('Exitoso','Fallido','Bloqueado') NOT NULL DEFAULT 'Fallido', motivo VARCHAR(150) NULL, KEY ix_intentos_usuario(usuario_ingresado), KEY ix_intentos_fecha(fecha_intento)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$changes=[
 'devuelta'=>"ALTER TABLE salidas_inventario ADD COLUMN devuelta TINYINT(1) NOT NULL DEFAULT 0",
 'cantidad_devuelta'=>"ALTER TABLE salidas_inventario ADD COLUMN cantidad_devuelta INT UNSIGNED NULL",
 'fecha_devolucion'=>"ALTER TABLE salidas_inventario ADD COLUMN fecha_devolucion DATETIME NULL",
 'id_usuario_devuelve'=>"ALTER TABLE salidas_inventario ADD COLUMN id_usuario_devuelve INT UNSIGNED NULL",
 'observaciones_devolucion'=>"ALTER TABLE salidas_inventario ADD COLUMN observaciones_devolucion TEXT NULL",
];
foreach($changes as $column=>$sql){if(!hasColumn($db,'salidas_inventario',$column))$db->exec($sql);}
if(!hasColumn($db,'salidas_inventario','id_usuario_devuelve')){throw new RuntimeException('No se pudo crear la columna de usuario que registra la devolución.');}
// Conserva compatibilidad con el campo histórico devuelto cuando existe.
if(hasColumn($db,'salidas_inventario','devuelto'))$db->exec('UPDATE salidas_inventario SET devuelta=1 WHERE devuelto=1 AND devuelta=0');
echo "Migración aplicada. No se modificaron cuentas ni contraseñas.";
