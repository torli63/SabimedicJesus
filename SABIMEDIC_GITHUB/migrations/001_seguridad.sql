-- Migracion incremental 001 - SABIMEDIC JESUS
-- NO modifica usuarios, contrasenas ni hashes. NO elimina datos.
USE bdsabimedicjesus;

CREATE TABLE IF NOT EXISTS intentos_login (
  id_intento BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_ingresado VARCHAR(150) NULL,
  direccion_ip VARCHAR(45) NULL,
  fecha_intento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resultado ENUM('Exitoso','Fallido','Bloqueado') NOT NULL DEFAULT 'Fallido',
  motivo VARCHAR(150) NULL,
  KEY ix_intentos_usuario (usuario_ingresado),
  KEY ix_intentos_fecha (fecha_intento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS movimientos_inventario (
  id_movimiento BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo_movimiento VARCHAR(40) NOT NULL,
  id_producto INT UNSIGNED NOT NULL,
  id_sucursal INT UNSIGNED NOT NULL,
  cantidad INT NOT NULL,
  stock_anterior INT NULL,
  stock_posterior INT NULL,
  id_usuario INT UNSIGNED NULL,
  fecha_movimiento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  motivo VARCHAR(255) NULL,
  referencia VARCHAR(100) NULL,
  operacion VARCHAR(80) NULL,
  KEY ix_mov_producto (id_producto),
  KEY ix_mov_sede (id_sucursal),
  KEY ix_mov_fecha (fecha_movimiento),
  KEY ix_mov_tipo (tipo_movimiento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE sesiones_usuario ADD COLUMN ultima_actividad DATETIME NULL AFTER fecha_inicio;
UPDATE sesiones_usuario SET ultima_actividad = fecha_inicio WHERE ultima_actividad IS NULL;
CREATE INDEX ix_sesion_actividad ON sesiones_usuario(ultima_actividad);
ALTER TABLE ajustes_inventario ADD COLUMN fecha_aplicacion DATETIME NULL;
ALTER TABLE ajustes_inventario ADD COLUMN id_usuario_aplica INT UNSIGNED NULL;
