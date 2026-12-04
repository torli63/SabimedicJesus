-- Migracion incremental 009 - SABIMEDIC JESUS (FASE 9)
-- La sucursal de la salida es directamente el destino de los insumos,
-- por eso se elimina el campo duplicado 'destinatario'.
-- Previa: respaldo (backup_fase9_antes_cambios.sql).
USE bdsabimedicjesus;

ALTER TABLE salidas_inventario DROP COLUMN destinatario;
