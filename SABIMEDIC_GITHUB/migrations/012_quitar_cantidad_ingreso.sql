-- Migracion incremental 012 - SABIMEDIC JESUS (FASE 10c)
-- La cantidad de ingreso ya no se guarda en insumos: solo existe en el registro
-- de ingreso y se refleja en el stock. Evita tener dos cifras diferentes.
USE bdsabimedicjesus;

ALTER TABLE insumos DROP COLUMN cantidad_ingreso;
