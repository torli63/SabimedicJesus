<?php
/**
 * Instalador protegido - SABIMEDIC JESUS
 * NO crea ni modifica usuarios si el sistema ya esta instalado.
 * NO cambia contrasenas ni hashes existentes.
 */
require_once __DIR__.'/config/db.php';
header('Content-Type: text/html; charset=utf-8');
try {
  $pdo=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);

  $nUsuarios=(int)$pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
  if($nUsuarios>0){
    http_response_code(403);
    echo '<h2>Instalacion ya completada</h2><p>El sistema ya tiene usuarios registrados. '
       .'Por seguridad, este instalador esta desactivado y no modifica las cuentas existentes.</p>'
       .'<p><a href="sistema.php">Ir al sistema</a></p>';
    exit;
  }

  $correo='admin';
  $q=$pdo->prepare('SELECT id_usuario FROM usuarios WHERE correo=?');$q->execute([$correo]);
  if(!$q->fetch()){
    $q=$pdo->prepare('INSERT INTO usuarios(dni_cedula,nombre,apellido,correo,contrasenia_hash) VALUES(?,?,?,?,?)');
    $q->execute(['ADMIN-001','Administrador','Sistema',$correo,password_hash('admin123',PASSWORD_DEFAULT)]);
  }
  echo '<h2>Instalacion inicial completada</h2><p>Usuario: admin</p><p>Contrasena inicial: admin123</p><p>Cambie la contrasena y elimine este archivo.</p><p><a href="sistema.php">Abrir sistema</a></p>';
} catch(Throwable $e){
  http_response_code(500);
  echo 'Error de instalacion: '.htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8');
}
