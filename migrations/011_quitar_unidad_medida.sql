-- Migracion incremental 011 - SABIMEDIC JESUS (FASE 10b)
-- Quita la columna heredada 'unidad_medida' de insumos, que no se usa
-- y no tiene valor por defecto (impide dar de alta insumos).
USE bdsabimedicjesus;

ALTER TABLE insumos DROP COLUMN unidad_medida;
