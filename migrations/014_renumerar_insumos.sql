-- Migracion incremental 014 - SABIMEDIC JESUS (FASE 14)
-- Cierra el salto de IDs 1, 2, 6 dejando 1, 2, 3.
-- Los IDs 3, 4 y 5 fueron usados por registros de prueba ya eliminados.
-- Las FK hacia insumos son ON UPDATE CASCADE, por eso se actualizan solas.
USE bdsabimedicjesus;

UPDATE insumos SET id_producto=3 WHERE id_producto=6;
ALTER TABLE insumos AUTO_INCREMENT=4;
