<?php
/**
 * OBSOLETA desde la fase 6: las tablas roles, usuario_rol y usuarios_sucursales
 * fueron eliminadas. NO ejecutar este script sobre la base actual.
 *
 * Migracion 004 - SABIMEDIC JESUS (FASE 2): usuarios, roles y claves iniciales.
 * Ejecutar desde consola:
 *   php migrations/004_usuarios_fase2.php --reset-claves
 *
 * --reset-claves : aplica las claves definidas abajo (necesario la primera vez).
 * Sin esa bandera, crea usuarios nuevos (por ejemplo jefes de sucursales nuevas)
 * sin sobrescribir claves que el administrador ya haya cambiado.
 *
 * Usuarios (login = campo correo):
 *   admin / admin123
 *   almacenero / alme123
 *   jefe_<sucursal> / jefe123  (uno por cada sucursal activa, asignado a su sucursal)
 *   quirofano / Quirofano123
 *   enfermeria / Enfermeria123
 *   emergencia / Emergencia123
 */
require_once __DIR__ . '/../config/db.php';

$reset = in_array('--reset-claves', $argv ?? [], true);
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (Throwable $e) {
    die('No se pudo conectar a la base de datos: ' . $e->getMessage() . "\n");
}

/**Crea o actualiza un usuario. Devuelve [id, esNuevo].*/
function ensureUser(PDO $pdo, $idFijo, $correo, $dni, $nombre, $apellido, $clave, $reset)
{
    $row = null;
    if ($idFijo) {
        $q = $pdo->prepare('SELECT * FROM usuarios WHERE id_usuario=?');
        $q->execute([(int)$idFijo]);
        $row = $q->fetch();
    }
    if (!$row) {
        $q = $pdo->prepare('SELECT * FROM usuarios WHERE correo=?');
        $q->execute([$correo]);
        $row = $q->fetch();
    }
    $hash = password_hash($clave, PASSWORD_DEFAULT);
    if ($row) {
        // No se sobrescribe la cedula ni el nombre reales si el usuario ya existia.
        $q = $pdo->prepare('UPDATE usuarios SET correo=?,nombre=?,apellido=?,estado=? WHERE id_usuario=?');
        $q->execute([$correo, $nombre, $apellido, 'Activo', (int)$row['id_usuario']]);
        if ($reset) {
            $q = $pdo->prepare('UPDATE usuarios SET contrasenia_hash=? WHERE id_usuario=?');
            $q->execute([$hash, (int)$row['id_usuario']]);
        }
        return [(int)$row['id_usuario'], false];
    }
    $q = $pdo->prepare('INSERT INTO usuarios(dni_cedula,nombre,apellido,correo,contrasenia_hash,estado) VALUES(?,?,?,?,?,?)');
    $q->execute([$dni, $nombre, $apellido, $correo, $hash, 'Activo']);
    return [(int)$pdo->lastInsertId(), true];
}

function assignRole(PDO $pdo, $uid, $rol)
{
    $q = $pdo->prepare('INSERT IGNORE INTO usuario_rol(id_usuario,id_role) SELECT ?,id_role FROM roles WHERE nombre_rol=?');
    $q->execute([(int)$uid, $rol]);
}

function assignSite(PDO $pdo, $uid, $sucursal, $principal)
{
    $q = $pdo->prepare('INSERT INTO usuarios_sucursales(id_usuario,id_sucursal,es_sede_principal) VALUES(?,?,?) ON DUPLICATE KEY UPDATE es_sede_principal=VALUES(es_sede_principal)');
    $q->execute([(int)$uid, (int)$sucursal, $principal ? 1 : 0]);
}

$pdo->exec("INSERT IGNORE INTO roles(nombre_rol,descripcion,estado) VALUES
 ('Personal Quirofano','Registro de consumo e insumos de quirófano','Activo'),
 ('Personal Enfermeria','Registro de consumo e insumos de enfermería','Activo'),
 ('Personal Emergencia','Registro de consumo e insumos de emergencia','Activo')");

$sucursales = $pdo->query("SELECT id_sucursal,nombre FROM sucursales WHERE estado='Activa' ORDER BY id_sucursal")->fetchAll();
$porNombre = [];
foreach ($sucursales as $s) $porNombre[$s['nombre']] = (int)$s['id_sucursal'];
$idsSucursales = array_column($sucursales, 'id_sucursal');

// Usuario fijo de cada sucursal conocida; para sucursales nuevas se genera un slug.
$aliasJefe = [
    'Sede Central' => 'jefe_central',
    'Sede Norte' => 'jefe_norte',
    'Corazon de Jesus' => 'jefe_corazon',
];
$jugador = [];

// 1. Administrador (ya existe como id 1).
list($id) = ensureUser($pdo, 1, 'admin', 'ADM-001', 'Miguel', 'Escobar Churata', 'admin123', $reset);
assignRole($pdo, $id, 'Administrador');
$jugador[$id] = 'admin';

// 2. Almacenero (antes "almacen", id 2).
list($id) = ensureUser($pdo, 2, 'almacenero', 'ALM-001', 'Edwin', 'Aguirre Mamani', 'alme123', $reset);
assignRole($pdo, $id, 'Almacen');
$jugador[$id] = 'almacenero';
if (isset($porNombre['Sede Norte'])) assignSite($pdo, $id, $porNombre['Sede Norte'], true);

// 3. Un jefe por cada sucursal activa. El de Corazón de Jesús aprovecha el usuario 4 existente.
foreach ($sucursales as $s) {
    $nombre = $s['nombre'];
    $login = $aliasJefe[$nombre] ?? ('jefe_' . strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $nombre), '_')));
    $esCorazon = ($nombre === 'Corazon de Jesus');
    list($id, $esNuevo) = ensureUser(
        $pdo,
        $esCorazon ? 4 : null,
        $login,
        'JEF-' . $s['id_sucursal'],
        $esCorazon ? 'Maria' : 'Jefe',
        $esCorazon ? 'Galindo' : $nombre,
        'jefe123',
        $reset || $esNuevo
    );
    assignRole($pdo, $id, 'Jefe Sucursal');
    assignSite($pdo, $id, $s['id_sucursal'], true);
    $jugador[$id] = $login;
}

// 4. Personal clinico: accesos a todas las sucursales activas.
$personal = [
    ['quirofano', 'QUI-001', 'Personal', 'Quirofano', 'Quirofano123', 'Personal Quirofano'],
];
foreach ($personal as $p) {
    list($id, $esNuevo) = ensureUser($pdo, null, $p[0], $p[1], $p[2], $p[3], $p[4], $reset || $esNuevo);
    assignRole($pdo, $id, $p[5]);
    foreach ($idsSucursales as $sid) assignSite($pdo, $id, $sid, false);
    $jugador[$id] = $p[0];
}

// Informe final.
echo "Migracion 004 ejecutada. Claves " . ($reset ? 'REESTABLECIDAS a las definidas en el script.' : 'conservadas (salvo usuarios nuevos).') . "\n\n";
$q = $pdo->query("SELECT u.id_usuario,u.correo,u.nombre,u.apellido,u.estado,
  GROUP_CONCAT(DISTINCT r.nombre_rol ORDER BY r.nombre_rol SEPARATOR ', ') roles,
  GROUP_CONCAT(DISTINCT s.nombre ORDER BY s.nombre SEPARATOR ', ') sucursales
  FROM usuarios u
  LEFT JOIN usuario_rol ur ON ur.id_usuario=u.id_usuario
  LEFT JOIN roles r ON r.id_role=ur.id_role
  LEFT JOIN usuarios_sucursales us ON us.id_usuario=u.id_usuario
  LEFT JOIN sucursales s ON s.id_sucursal=us.id_sucursal
  GROUP BY u.id_usuario ORDER BY u.id_usuario");
printf("%-4s %-18s %-22s %-40s %s\n", 'ID', 'USUARIO', 'NOMBRE', 'ROLES', 'SUCURSALES');
foreach ($q as $r) {
    printf("%-4d %-18s %-22s %-40s %s\n", $r['id_usuario'], $r['correo'], $r['nombre'] . ' ' . $r['apellido'], $r['roles'] ?: '-', $r['sucursales'] ?: '-');
}
