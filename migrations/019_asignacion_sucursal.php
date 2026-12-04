<?php
/**
 * Migracion 019 - Asignacion real de sucursal a usuarios.
 * Anadidas: usuarios.id_sucursal (nullable) + indice + FK a sucursales.
 * La asignacion se deriva SOLO de datos existentes:
 *   1) usuarios.area que coincide exactamente con sucursales.nombre;
 *   2) cuentas del sistema documentadas en includes/security.php (mapa historico),
 *      nunca al azar;
 *   3) los demas usuarios quedan NULL y se informan (no se inventa asignacion).
 * Reproducible: si la columna ya existe, no vuelve a crearla; solo completa NULL.
 */
require_once __DIR__.'/../config/db.php';
$pdo=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);

$col=$pdo->query("SHOW COLUMNS FROM usuarios LIKE 'id_sucursal'")->fetch();
if(!$col){
  $pdo->exec("ALTER TABLE usuarios ADD COLUMN id_sucursal int(10) unsigned NULL AFTER area,
              ADD KEY ix_usuarios_sucursal (id_sucursal),
              ADD CONSTRAINT fk_usuarios_sucursal FOREIGN KEY (id_sucursal) REFERENCES sucursales(id_sucursal) ON UPDATE CASCADE ON DELETE RESTRICT");
  echo "Columna usuarios.id_sucursal creada.\n";
}else{
  echo "Columna usuarios.id_sucursal ya existia.\n";
}

// 1) Asignacion por coincidencia exacta de area con el nombre de la sucursal.
$pdo->exec("UPDATE usuarios u JOIN sucursales s ON s.nombre=u.area
            SET u.id_sucursal=s.id_sucursal
            WHERE u.id_sucursal IS NULL AND s.estado='Activa'");

// 2) Cuentas del sistema: mapa documentado, no aleatorio.
$mapaSistema=[
  'admin'=>'Sucursal Sur',       // Administrador general: sede base de la central.
  'almacenero'=>'Sucursal Sur',  // Almacenero: sede base de la central.
  'quirofano'=>'Sucursal Sur',   // Mapeo historico de includes/security.php.
];
$qs=$pdo->prepare('SELECT id_sucursal FROM sucursales WHERE nombre=? AND estado=\'Activa\' LIMIT 1');
$qu=$pdo->prepare('UPDATE usuarios SET id_sucursal=? WHERE correo=? AND id_sucursal IS NULL');
foreach($mapaSistema as $correo=>$nombre){
  $qs->execute([$nombre]);
  $id=(int)$qs->fetchColumn();
  if($id>0){$qu->execute([$id,$correo]);echo "Asignado $correo -> $nombre ($id)\n";}
}

// 3) Informar usuarios sin sucursal determinable (NO se inventa).
$sin=$pdo->query("SELECT id_usuario,correo,nombre,apellido,area FROM usuarios WHERE id_sucursal IS NULL ORDER BY id_usuario")->fetchAll();
if($sin){
  echo "\nUSUARIOS SIN SUCURSAL ASIGNADA (requieren revision manual):\n";
  foreach($sin as $u) echo "  id=".$u['id_usuario']." correo=".$u['correo']." area=".$u['area']."\n";
}else{
  echo "\nTodos los usuarios tienen sucursal asignada.\n";
}

echo "\nRESUMEN:\n";
foreach($pdo->query("SELECT s.nombre,COUNT(u.id_usuario) usuarios FROM sucursales s LEFT JOIN usuarios u ON u.id_sucursal=s.id_sucursal GROUP BY s.id_sucursal ORDER BY s.id_sucursal") as $r)
 echo "  ".$r['nombre'].": ".$r['usuarios']." usuario(s)\n";
