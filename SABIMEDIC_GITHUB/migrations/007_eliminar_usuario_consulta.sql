-- Migracion incremental 007 - SABIMEDIC JESUS (FASE 7)
-- Deja solo los 8 usuarios pedidos: elimina la cuenta heredada 'consulta'.
-- Las sesiones se eliminan en cascada (FK ON DELETE CASCADE).
-- Previa: respaldo (backup_fase7_antes_cambios.sql).
USE bdsabimedicjesus;

DELETE FROM intentos_login WHERE usuario_ingresado='consulta';
DELETE FROM usuarios WHERE correo='consulta';
