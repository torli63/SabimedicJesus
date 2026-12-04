-- Migracion incremental 016 - SABIMEDIC JESUS (FASE 22)
-- Area en usuarios (para el catalogo del admin) y estado de devolucion en salidas.
-- Previa: respaldo (backup_fase22_antes_cambios.sql).
USE bdsabimedicjesus;

ALTER TABLE usuarios ADD COLUMN area VARCHAR(60) NULL AFTER apellido;
UPDATE usuarios SET area='Sucursal Sur' WHERE correo IN ('admin','almacenero','jefe_sur');
UPDATE usuarios SET area='Sucursal Norte' WHERE correo='jefe_norte';
UPDATE usuarios SET area='Sucursal Corazón de Jesús' WHERE correo='jefe_corazon';
UPDATE usuarios SET area='Personal' WHERE correo IN ('quirofano','enfermeria','emergencia');

ALTER TABLE salidas_inventario ADD COLUMN devuelto TINYINT NULL AFTER observaciones;
