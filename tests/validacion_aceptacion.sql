-- Ejecutar DESPUÉS de instalar bdsabimedicjesus.sql y cargar datos de prueba.
-- Cada consulta debe devolver cero filas/valor cero, salvo las consultas de inventario/alertas.
-- 1. Ningún inventario negativo (además, columna UNSIGNED).
SELECT * FROM inventario_sucursal WHERE stock_actual < 0;
-- 2. Ajustes confirmados deben tener aprobador distinto del responsable.
SELECT * FROM ajustes_inventario WHERE estado='Confirmado' AND (id_usuario_aprueba IS NULL OR id_usuario_aprueba=id_usuario_responsable);
-- 3. Sesiones activas deben tener fecha de inicio.
SELECT * FROM sesiones_usuario WHERE fecha_inicio IS NULL;
