-- =====================================================================
-- DATOS DE EJEMPLO · SABIMEDIC JESUS
-- Carga datos de demostración para probar el sistema.
--
-- REQUISITOS: la base bdsabimedicjesus ya debe existir con las tablas de
-- (bdsabimedicjesus.sql) y debe existir el usuario 'admin' (instalar.php).
--
-- SEGURO: solo usa INSERT IGNORE y no borra ni modifica tablas ni usuarios.
-- No crea cuentas nuevas. Puede ejecutarse varias veces sin duplicar datos.
--
-- IMPORTAR (desde consola):
--   mysql -u root --default-character-set=utf8mb4 < datos_ejemplo.sql
-- En phpMyAdmin no hace falta nada especial.
--
-- ATENCIÓN: son datos ficticios. No lo cargue en la base real de la clínica
-- si ya tiene información verdadera; use una copia para la demostración.
-- Para quitarlos, borre los registros cuyo código interno comience con "DESC-" o "REUT-",
-- o cuyo número comience con "AJU-EJ".
-- =====================================================================
SET NAMES utf8mb4;
USE bdsabimedicjesus;

-- Sucursales (ya no se usa la palabra "Sede")
INSERT IGNORE INTO sucursales(nombre,direccion,telefono,estado) VALUES
 ('Sucursal Sur','Av. 6 de Octubre 100, Oruro','2520000','Activa'),
 ('Sucursal Norte','Calle Junín 45, Oruro','2521111','Activa'),
 ('Sucursal Corazón de Jesús','Pasaje, Oruro','2522222','Activa');

-- Insumos: el código interno lo asigna automáticamente el trigger
-- (DESC-0001... para Descartables, REUT-0001... para Reutilizables).
INSERT IGNORE INTO insumos(categoria,codigo_interno,nombre_comercial,descripcion_tecnica,fecha_vencimiento,estado) VALUES
 ('Insumos Descartables','DESC-0001','Gasa estéril 10 × 10 cm','Gasa de algodón estéril, 8 capas',NULL,'Activo'),
 ('Insumos Reutilizables','REUT-0001','Venda elástica 10 cm','Venda de compresión, uso quirúrgico',NULL,'Activo'),
 ('Insumos Descartables','DESC-0002','Sutura de seda 3-0','Hilo de seda estéril con aguja',NULL,'Activo'),
 ('Insumos Descartables','DESC-0003','Sutura de nylon 4-0','Monofilamento no absorbible',NULL,'Activo'),
 ('Insumos Descartables','DESC-0004','Guantes de látex talla M','Guantes estériles, sin polvo',NULL,'Activo'),
 ('Insumos Descartables','DESC-0005','Guantes de nitrilo talla L','Guantes de examen, sin polvo',NULL,'Activo'),
 ('Insumos Descartables','DESC-0006','Mascarilla quirúrgica','Mascarilla de tres capas',NULL,'Activo'),
 ('Insumos Descartables','DESC-0007','Alcohol antiséptico 70%','Solución para desinfección de piel',NULL,'Activo');

-- Proveedores
INSERT IGNORE INTO proveedores(nombre,identificacion_fiscal,contacto,telefono,correo,direccion,estado) VALUES
 ('Distribuidora Médica Andina','1020304050','Ventas','70011122','ventas@dmandina.example','Av. Cochabamba 300, La Paz','Activo'),
 ('Insumos Hospitalarios del Sur','1020304051','Rosa Mamani','70022233','pedidos@ihsur.example','Calle Potosí 12, Oruro','Activo'),
 ('Farmacia Mayorista Oruro','1020304052','Luis Quispe','70033344','contacto@fmoruro.example','Av. Brasil 88, Oruro','Activo');

-- Ingresos de ejemplo (uno sin vencimiento y otro con fecha de vencimiento)
INSERT IGNORE INTO ingresos_insumos(numero_ingreso,fecha_ingreso,id_sucursal,id_producto,cantidad,id_proveedor,fecha_vencimiento,id_usuario_registra,observaciones)
 SELECT 'ING-EJ-001', NOW()-INTERVAL 9 DAY, s.id_sucursal, p.id_producto, 48, pr.id_proveedor, NULL, u.id_usuario, 'Ingreso inicial de gasas'
 FROM sucursales s, insumos p, proveedores pr, usuarios u
 WHERE s.nombre='Sucursal Sur' AND p.codigo_interno='DESC-0001' AND pr.nombre='Distribuidora Médica Andina' AND u.correo='admin';
INSERT IGNORE INTO ingresos_insumos(numero_ingreso,fecha_ingreso,id_sucursal,id_producto,cantidad,id_proveedor,fecha_vencimiento,id_usuario_registra,observaciones)
 SELECT 'ING-EJ-002', NOW()-INTERVAL 2 DAY, s.id_sucursal, p.id_producto, 20, pr.id_proveedor, DATE(NOW()+INTERVAL 180 DAY), u.id_usuario, 'Ingreso con vencimiento'
 FROM sucursales s, insumos p, proveedores pr, usuarios u
 WHERE s.nombre='Sucursal Norte' AND p.codigo_interno='DESC-0004' AND pr.nombre='Farmacia Mayorista Oruro' AND u.correo='admin';

-- Existencias por sucursal (algunas en nivel crítico o bajo para ver alertas)
INSERT IGNORE INTO inventario_sucursal(id_sucursal,id_producto,stock_actual,stock_minimo)
 SELECT s.id_sucursal,p.id_producto,x.stock,0
 FROM (
   SELECT 'Sucursal Sur' sede,'DESC-0001' cod,48 stock UNION ALL
   SELECT 'Sucursal Sur','REUT-0001',30 UNION ALL
   SELECT 'Sucursal Sur','DESC-0002',0 UNION ALL
   SELECT 'Sucursal Sur','DESC-0003',14 UNION ALL
   SELECT 'Sucursal Sur','DESC-0004',22 UNION ALL
   SELECT 'Sucursal Sur','DESC-0005',9 UNION ALL
   SELECT 'Sucursal Sur','DESC-0006',40 UNION ALL
   SELECT 'Sucursal Sur','DESC-0007',3 UNION ALL
   SELECT 'Sucursal Norte','DESC-0001',12 UNION ALL
   SELECT 'Sucursal Norte','DESC-0004',6 UNION ALL
   SELECT 'Sucursal Norte','DESC-0006',25
 ) x
 JOIN sucursales s ON s.nombre=x.sede
 JOIN insumos p ON p.codigo_interno=x.cod;

-- Ajuste ya aprobado (historial)
INSERT IGNORE INTO ajustes_inventario(numero_ajuste,id_sucursal,id_usuario_responsable,id_usuario_aprueba,fecha_ajuste,motivo,estado,fecha_aprobacion,observaciones)
 SELECT 'AJU-EJ-001', s.id_sucursal, u.id_usuario, u.id_usuario, NOW()-INTERVAL 15 DAY, 'Conteo_Fisico','Confirmado',NOW()-INTERVAL 15 DAY,'Diferencia detectada en conteo mensual'
 FROM sucursales s, usuarios u WHERE s.nombre='Sucursal Sur' AND u.correo='admin';
INSERT INTO ajustes_inventario_detalle(id_ajuste,id_producto,cantidad_sistema,cantidad_fisica,motivo_detalle)
 SELECT a.id_ajuste,p.id_producto,50,48,'Gasas dañadas por humedad'
 FROM ajustes_inventario a JOIN insumos p ON p.codigo_interno='DESC-0001' WHERE a.numero_ajuste='AJU-EJ-001'
   AND NOT EXISTS (SELECT 1 FROM ajustes_inventario_detalle d WHERE d.id_ajuste=a.id_ajuste AND d.id_producto=p.id_producto);

SELECT 'Datos de ejemplo cargados.' AS resultado;
