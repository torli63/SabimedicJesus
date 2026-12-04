-- Migracion incremental 017 - SABIMEDIC JESUS (FASE 25)
-- Guarda en cada insumo la sucursal donde queda adjunto.
USE bdsabimedicjesus;

ALTER TABLE insumos ADD COLUMN id_sucursal INT UNSIGNED NULL AFTER categoria;
UPDATE insumos SET id_sucursal=(SELECT id_sucursal FROM sucursales WHERE estado='Activa' ORDER BY id_sucursal LIMIT 1) WHERE id_sucursal IS NULL;
ALTER TABLE insumos ADD CONSTRAINT insumos_ibfk_sucursal FOREIGN KEY(id_sucursal) REFERENCES sucursales(id_sucursal) ON DELETE RESTRICT ON UPDATE CASCADE;
