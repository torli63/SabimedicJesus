-- Migracion incremental 020 - SABIMEDIC JESUS (FASE 34)
-- Registro de devoluciones de salidas: una salida se devuelve una sola vez.
USE bdsabimedicjesus;

ALTER TABLE salidas_inventario ADD COLUMN devuelta TINYINT NOT NULL DEFAULT 0 AFTER devuelto;
ALTER TABLE salidas_inventario ADD COLUMN cantidad_devuelta INT UNSIGNED NULL AFTER devuelta;
ALTER TABLE salidas_inventario ADD COLUMN fecha_devolucion DATETIME NULL AFTER cantidad_devuelta;
ALTER TABLE salidas_inventario ADD COLUMN id_usuario_devuelve INT UNSIGNED NULL AFTER fecha_devolucion;
ALTER TABLE salidas_inventario ADD COLUMN observaciones_devolucion TEXT NULL AFTER id_usuario_devuelve;
ALTER TABLE salidas_inventario ADD CONSTRAINT fk_salida_devuelve FOREIGN KEY(id_usuario_devuelve) REFERENCES usuarios(id_usuario) ON DELETE SET NULL ON UPDATE CASCADE;
