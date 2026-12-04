-- Migracion incremental 003 - SABIMEDIC JESUS (FASE 1)
-- Elimina tablas de seguridad/auditoria y detalle de entrada sin uso.
-- Renombra Quirofanos -> Areas y Productos -> Insumos (solo el nombre de la tabla;
-- las columnas se conservan para no romper las consultas actuales).
-- Antes de ejecutar: hacer un respaldo de la base.
USE bdsabimedicjesus;

-- La vista depende de productos; se recrea al final con el nombre nuevo.
DROP VIEW IF EXISTS vw_existencias_sucursal;

-- 1. Tablas a eliminar (rol_permiso primero: tiene FK hacia permisos).
DROP TABLE IF EXISTS rol_permiso;
DROP TABLE IF EXISTS permisos;
DROP TABLE IF EXISTS auditoria_eventos;
DROP TABLE IF EXISTS detalle_entrada;

-- 2. Cambios de nombre de tablas.
RENAME TABLE quirofanos TO areas;
RENAME TABLE productos TO insumos;

-- 3. Vista recreada sobre la tabla renombrada.
CREATE OR REPLACE VIEW vw_existencias_sucursal AS
 SELECT s.id_sucursal,s.nombre AS sucursal,i.id_producto,i.codigo_interno,i.nombre_comercial AS producto,
 inv.stock_actual,inv.stock_minimo,
 CASE WHEN inv.stock_actual=0 THEN 'SIN STOCK' WHEN inv.stock_actual<=inv.stock_minimo THEN 'STOCK BAJO' ELSE 'NORMAL' END AS estado_stock
 FROM inventario_sucursal inv JOIN sucursales s ON s.id_sucursal=inv.id_sucursal
 JOIN insumos i ON i.id_producto=inv.id_producto;
