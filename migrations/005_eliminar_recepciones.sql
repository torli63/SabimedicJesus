-- Migracion incremental 005 - SABIMEDIC JESUS (FASE 5)
-- Elimina la recepcion fisica de insumos: se retira de la interfaz y se borra su tabla.
-- Previa: ejecutar un respaldo de la base (backup_fase5_antes_cambios.sql).
USE bdsabimedicjesus;

DROP TABLE IF EXISTS entradas_inventario;
