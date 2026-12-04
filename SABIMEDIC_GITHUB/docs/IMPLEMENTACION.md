# Sistema de control de insumos quirúrgicos — implementación

## Versión actual (simplificada)
Esta versión **no incluye** lotes/vencimientos, transacciones de inventario,
solicitudes (de insumos ni de reposición), traslados, devoluciones, descartes ni kits
quirúrgicos. Esas tablas y sus pantallas fueron eliminadas. Si necesitas esas
funciones, usa el respaldo `Control_2_done_backup_*`.

## Instalación local
1. Requiere PHP 8.1+, MySQL 8.0.16+ y PDO MySQL.
2. Haga copia de seguridad de cualquier base existente.
3. Importe `bdsabimedicjesus.sql` en MySQL (script de reconstrucción: elimina y crea las tablas).
4. Configure host, puerto, usuario y clave en `config/db.php`.
5. Ejecute `instalar.php` una sola vez; crea roles, permisos y el usuario inicial.
6. Inicie sesión en `sistema.php` y cambie la contraseña.

## Flujos incluidos
- Recepción física: registra cabecera y detalle y suma existencias al stock.
- Salida y consumo: validan stock con bloqueo de filas, descuentan existencias
  y registran auditoría; no se permiten existencias negativas.
- Ajuste con conteo físico: se registra pendiente y otro usuario lo aprueba y aplica.
- Consumo quirúrgico: sede, quirófano, código y fecha de cirugía y responsable clínico.
- Consultas de existencias, alertas de stock y reportes/exportación CSV.
- Catálogo de sedes, quirófanos, productos, categorías, usuarios y proveedores.
- Permisos por rol y filtrado por sede.
- **Registro de sesiones**: cada inicio de sesión se registra en `sesiones_usuario`;
  el cierre de sesión marca la salida. El administrador ve en *Sesiones y accesos*
  quién está conectado, desde cuándo y el tiempo en sesión, además del historial
  con duración e IP. Las sesiones sin cierre se marcan inactivas a los 30 minutos.

## Estado
Antes de uso clínico real se deben ejecutar las pruebas de `tests/validacion_aceptacion.sql`
con datos de ensayo y revisar permisos por rol/sede. `php -l` solo valida sintaxis.
