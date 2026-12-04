-- Migracion incremental 010 - SABIMEDIC JESUS (FASE 10b)
-- El minimo predeterminado pasa a ser cantidad de ingreso (se suma al stock),
-- se agrega vencimiento opcional y se registran los ingresos para reportes.
-- Previa: respaldo (backup_fase10_antes_cambios.sql).
USE bdsabimedicjesus;

ALTER TABLE insumos CHANGE COLUMN stock_minimo_predeterminado cantidad_ingreso INT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE insumos ADD COLUMN fecha_vencimiento DATE NULL AFTER cantidad_ingreso;

CREATE TABLE IF NOT EXISTS ingresos_insumos (
 id_ingreso INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 numero_ingreso VARCHAR(40) NOT NULL UNIQUE,
 fecha_ingreso DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 id_sucursal INT UNSIGNED NOT NULL,
 id_producto INT UNSIGNED NOT NULL,
 cantidad INT UNSIGNED NOT NULL,
 id_proveedor INT UNSIGNED NOT NULL,
 fecha_vencimiento DATE NULL,
 id_usuario_registra INT UNSIGNED NOT NULL,
 observaciones TEXT,
 FOREIGN KEY(id_sucursal) REFERENCES sucursales(id_sucursal) ON DELETE RESTRICT ON UPDATE CASCADE,
 FOREIGN KEY(id_producto) REFERENCES insumos(id_producto) ON DELETE RESTRICT ON UPDATE CASCADE,
 FOREIGN KEY(id_proveedor) REFERENCES proveedores(id_proveedor) ON DELETE RESTRICT ON UPDATE CASCADE,
 FOREIGN KEY(id_usuario_registra) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE CASCADE,
 KEY ix_ingreso_fecha(fecha_ingreso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
