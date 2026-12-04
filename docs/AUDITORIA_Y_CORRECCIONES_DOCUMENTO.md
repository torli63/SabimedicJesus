# Auditoría y correcciones basadas en el documento SABIMEDIC JESÚS

## Restricciones respetadas
- No se modificaron `assets/css/app.css` ni `assets/css/login.css`.
- No se modificaron las imágenes, el logotipo, los recursos visuales ni la distribución general de la interfaz.
- No se modificó el contenido de `usuarios`, `contrasenia_hash`, ni el instalador que crea las cuentas.
- No se cambió ninguna contraseña ni hash incluido en los respaldos.
- La migración nueva es aditiva: crea la tabla de intentos solo si falta y agrega únicamente columnas faltantes para devoluciones.

## Correcciones realizadas
- Se incorporó el catálogo de proveedores al CRUD existente y al menú actual.
- Se corrigió la autorización por perfil usando los identificadores de cuenta que ya existen (`admin`, `almacenero`, `jefe_*`, `quirofano`, `enfermeria`, `emergencia`).
- Se limitó el acceso a sucursales según el perfil y la sucursal asociada a la cuenta, manteniendo acceso global para administración y almacén.
- Se registran los intentos exitosos, fallidos y bloqueados en `intentos_login`; cinco fallos recientes impiden temporalmente el siguiente acceso durante la ventana de control.
- Se agregó la consulta de intentos de acceso en la pantalla existente de Sesiones y accesos, visible para administración.
- Se completaron los campos que utiliza el módulo de devoluciones (`devuelta`, cantidad, fecha, usuario y observaciones) mediante migración segura.
- Se ajustó el flujo de inventario: almacén registra el ajuste; jefatura o administración aprueba/rechaza; la aprobación actualiza el stock al conteo físico y no permite autoaprobación.
- Se añadió la gestión de alertas con estados En Gestión, Resuelta y Descartada; las alertas terminales no se pueden reabrir.

La matriz de las 29 historias de usuario está en `MATRIZ_29_HU_DOCUMENTO.md`.

## Aplicación de la migración
1. Hacer un respaldo de la base de datos `bdsabimedicjesus` desde phpMyAdmin.
2. Copiar la carpeta del proyecto corregido a la carpeta de Laragon.
3. Iniciar Apache y MySQL.
4. Ejecutar una sola vez `migrations/021_completar_historias_documento.php` desde el navegador o PHP CLI.
5. Iniciar sesión con las cuentas existentes y comprobar los permisos de cada perfil.

## Validación realizada en esta entrega
- Se ejecutó `php -l` sobre los 32 archivos PHP de la aplicación (excluyendo el sistema antiguo `legacy/`): sin errores de sintaxis.
- Se comprobó que los dos archivos CSS de diseño, los recursos gráficos y el SQL base permanecen idénticos al ZIP original.
- No se pudo ejecutar una prueba funcional contra la base MySQL de la clínica porque no se proporcionó un volcado de esa base en ejecución. La validación final debe hacerse primero con una copia de respaldo y datos de prueba.

## Alcance pendiente de prueba funcional
La implementación de reglas por sucursal depende de que los nombres reales de las sucursales coincidan con los nombres configurados en las cuentas `jefe_sur`, `jefe_norte` y `jefe_corazon`, o de que el campo `usuarios.area` contenga el nombre exacto de la sucursal. Verificar esta relación en la base real antes de operar.
