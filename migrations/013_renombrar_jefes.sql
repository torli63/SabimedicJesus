-- Migracion incremental 013 - SABIMEDIC JESUS (FASE 12)
-- Ya no existen "Sede Central" ni "Sede Norte": son Sucursal Sur y Sucursal Norte.
-- Se actualizan los logins y nombres de los jefes para que coincidan.
USE bdsabimedicjesus;

UPDATE usuarios SET correo='jefe_sur', nombre='Jefe', apellido='Sucursal Sur' WHERE correo='jefe_central';
UPDATE usuarios SET nombre='Jefe', apellido='Sucursal Norte' WHERE correo='jefe_norte' AND apellido='Sede Norte';
