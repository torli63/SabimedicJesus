# SABIMEDIC JESUS – Mejoras de mantenimiento v4

## Alcance y protección
- Se conserva la estructura del proyecto y todos sus módulos originales.
- No se modificó el archivo `bdsabimedicjesus.sql`, ni la definición o los datos de las 22 tablas.
- No se modificaron `sistema.php` en su flujo de autenticación, `config/db.php`, `config/conexion.php`, ni los usuarios, contraseñas o hashes.
- Se conserva la carpeta `legacy` y sus dependencias.

## Cambios realizados
1. Se completó el control de inactividad de sesiones: el límite es de 15 minutos y al expirar se marca el registro de sesión como cerrado.
2. Se actualiza `ultima_actividad` de la sesión actual cuando se accede a los módulos principales.
3. Se implementó el cierre de registros de sesión antiguos usando las columnas existentes `ultima_actividad`, `fecha_inicio`, `fecha_fin` y `activa`.
4. Se extendió el control de inactividad a Historial, Reporte de consumo y Exportación.
5. Se añadieron mejoras visuales responsivas, estados de foco accesibles, tablas desplazables en móvil y respeto por la preferencia de movimiento reducido.
6. El menú móvil informa su estado mediante atributos accesibles y se cierra al elegir una sección.
7. Se actualizó la versión de recursos CSS/JS para evitar que el navegador conserve estilos anteriores en caché.

## Verificaciones
- Ejecutar `php -l` sobre los archivos PHP en un entorno con PHP instalado.
- Probar inicio y cierre de sesión con cuentas existentes.
- Mantener una sesión sin actividad durante 16 minutos y verificar el cierre automático.
- Comprobar que el contador de sesión siga visible y que el administrador pueda consultar sesiones.
- Probar operaciones, ajustes, consumos, historial, reportes y exportaciones con datos de prueba o una copia de la base de datos.

## Instalación
Reemplazar los archivos de la aplicación por los incluidos en este ZIP después de respaldar la carpeta actual. No ejecutar instaladores SQL ni scripts de migración para aplicar esta actualización. Mantener la configuración local existente de conexión.
