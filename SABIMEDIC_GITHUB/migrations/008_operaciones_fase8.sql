-- Migracion incremental 008 - SABIMEDIC JESUS (FASE 8)
-- Renombra sucursales, agrega categorias a insumos con codigo automatico
-- y crea la tabla de salidas registradas.
-- Previa: respaldo (backup_fase8_antes_cambios.sql).
USE bdsabimedicjesus;

-- 1. Sucursales: dejar de usar "Sede" y quitar el nombre de principal.
UPDATE sucursales SET nombre='Sucursal Sur' WHERE nombre='Sede Central';
UPDATE sucursales SET nombre='Sucursal Norte' WHERE nombre='Sede Norte';
UPDATE sucursales SET nombre='Sucursal Corazón de Jesús' WHERE nombre='Corazon de Jesus';

-- 2. Insumos: dos categorias y codigo interno correlativo por categoria.
ALTER TABLE insumos ADD COLUMN categoria ENUM('Insumos Descartables','Insumos Reutilizables')
  NOT NULL DEFAULT 'Insumos Descartables' AFTER id_producto;
UPDATE insumos SET categoria='Insumos Reutilizables' WHERE id_producto=1;
UPDATE insumos SET categoria='Insumos Descartables' WHERE id_producto=2;
UPDATE insumos SET codigo_interno='REUT-0001' WHERE id_producto=1;
UPDATE insumos SET codigo_interno='DESC-0001' WHERE id_producto=2;

DROP TRIGGER IF EXISTS insumos_codigo_automatico;
DROP TRIGGER IF EXISTS insumos_codigo_inmutable;
DELIMITER //
CREATE TRIGGER insumos_codigo_automatico BEFORE INSERT ON insumos
FOR EACH ROW
BEGIN
  DECLARE v_n INT DEFAULT 1;
  IF NEW.categoria='Insumos Descartables' THEN
    SELECT COALESCE(MAX(CAST(SUBSTRING(codigo_interno,6) AS UNSIGNED)),0)+1 INTO v_n
      FROM insumos WHERE codigo_interno LIKE 'DESC-%';
    SET NEW.codigo_interno=CONCAT('DESC-',LPAD(v_n,4,'0'));
  ELSE
    SELECT COALESCE(MAX(CAST(SUBSTRING(codigo_interno,6) AS UNSIGNED)),0)+1 INTO v_n
      FROM insumos WHERE codigo_interno LIKE 'REUT-%';
    SET NEW.codigo_interno=CONCAT('REUT-',LPAD(v_n,4,'0'));
  END IF;
END//
CREATE TRIGGER insumos_codigo_inmutable BEFORE UPDATE ON insumos
FOR EACH ROW SET NEW.codigo_interno=OLD.codigo_interno//
DELIMITER ;

-- 3. Salidas registradas (quien envia y quien recibe).
CREATE TABLE IF NOT EXISTS salidas_inventario (
 id_salida INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 numero_salida VARCHAR(40) NOT NULL UNIQUE,
 fecha_salida DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 id_sucursal INT UNSIGNED NOT NULL,
 id_producto INT UNSIGNED NOT NULL,
 cantidad INT UNSIGNED NOT NULL,
 id_usuario_envia INT UNSIGNED NOT NULL,
 destinatario VARCHAR(150) NOT NULL,
 observaciones TEXT,
 FOREIGN KEY(id_sucursal) REFERENCES sucursales(id_sucursal) ON DELETE RESTRICT ON UPDATE CASCADE,
 FOREIGN KEY(id_producto) REFERENCES insumos(id_producto) ON DELETE RESTRICT ON UPDATE CASCADE,
 FOREIGN KEY(id_usuario_envia) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT ON UPDATE CASCADE,
 KEY ix_salida_fecha(fecha_salida)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
