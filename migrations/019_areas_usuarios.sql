-- Migracion incremental 019 - SABIMEDIC JESUS (FASE 29)
-- Areas de los usuarios coherentes con central, sucursales y personal.
USE bdsabimedicjesus;

UPDATE usuarios SET area='Central' WHERE correo IN ('admin','almacenero');
UPDATE usuarios SET area='Personal de Quirófano' WHERE correo='quirofano';
UPDATE usuarios SET area='Personal de Enfermería' WHERE correo='enfermeria';
UPDATE usuarios SET area='Personal de Emergencias' WHERE correo='emergencia';
UPDATE usuarios SET area='Sucursal Sur' WHERE correo='jefe_sur';
UPDATE usuarios SET area='Sucursal Norte' WHERE correo='jefe_norte';
UPDATE usuarios SET area='Sucursal Corazón de Jesús' WHERE correo='jefe_corazon';
