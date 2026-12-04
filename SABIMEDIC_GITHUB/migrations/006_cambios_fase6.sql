-- Migracion incremental 006 - SABIMEDIC JESUS (FASE 6)
-- Elimina areas, categorias, roles, asignaciones y consumos quirurgicos,
-- ademas del codigo de barras de insumos.
-- Previa: respaldo (backup_fase6_antes_cambios.sql).
USE bdsabimedicjesus;

-- 1. Insumos: quitar categoria (con su FK) y codigo de barras.
ALTER TABLE insumos DROP FOREIGN KEY insumos_ibfk_1;
ALTER TABLE insumos DROP COLUMN id_categoria;
ALTER TABLE insumos DROP COLUMN codigo_barras;

-- 2. Consumos quirurgicos y areas (detalle primero por su FK).
DROP TABLE IF EXISTS detalle_consumo;
DROP TABLE IF EXISTS consumos_quirurgicos;
DROP TABLE IF EXISTS areas;

-- 3. Roles, asignacion de roles y asignacion de sucursales.
DROP TABLE IF EXISTS usuario_rol;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS usuarios_sucursales;
DROP TABLE IF EXISTS categorias_producto;
