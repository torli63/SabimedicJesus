-- Migracion incremental 002 - SABIMEDIC JESUS
-- Quita el campo "Unidad de medida" del catalogo de productos.
-- Primero se recrea la vista (ya no usa la columna) y luego se elimina la columna.
-- NO elimina productos ni existencias.
USE bdsabimedicjesus;

CREATE OR REPLACE VIEW vw_existencias_sucursal AS
 SELECT s.id_sucursal,s.nombre AS sucursal,p.id_producto,p.codigo_interno,p.nombre_comercial AS producto,
 i.stock_actual,i.stock_minimo,
 CASE WHEN i.stock_actual=0 THEN 'SIN STOCK' WHEN i.stock_actual<=i.stock_minimo THEN 'STOCK BAJO' ELSE 'NORMAL' END AS estado_stock
 FROM inventario_sucursal i JOIN sucursales s ON s.id_sucursal=i.id_sucursal
 JOIN productos p ON p.id_producto=i.id_producto;

ALTER TABLE productos DROP COLUMN unidad_medida;
