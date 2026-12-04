-- Migracion incremental 015 - SABIMEDIC JESUS (FASE 18)
-- Guarda la cantidad enviada en cada ajuste aprobado y corrige el ajuste 9,
-- cuyo destino era la propia central (descuento y suma se cancelaron).
-- Previa: respaldo (backup_fase18_antes_cambios.sql).
USE bdsabimedicjesus;

ALTER TABLE ajustes_inventario ADD COLUMN cantidad_enviada INT UNSIGNED NULL AFTER fecha_aprobacion;
UPDATE ajustes_inventario SET cantidad_enviada=1 WHERE id_ajuste=8;
UPDATE ajustes_inventario SET cantidad_enviada=19 WHERE id_ajuste=9;
UPDATE ajustes_inventario SET observaciones=CONCAT(COALESCE(observaciones,''),' | Correccion: destino era la central, se desconto sin devolver') WHERE id_ajuste=9;
UPDATE inventario_sucursal SET stock_actual=0 WHERE id_sucursal=1 AND id_producto=1;
