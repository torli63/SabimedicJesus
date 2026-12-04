# Ajuste de acceso por sucursal

## Cambio aplicado
- Cualquier usuario autenticado que tenga una sucursal activa asignada en `usuarios.id_sucursal` (o en `usuarios.area` como compatibilidad de instalaciones antiguas) puede acceder a Insumos, Inventario, Operaciones y Reportes.
- El permiso de sucursal no convierte al usuario en administrador ni almacenero.
- `operaciones.php` mantiene el inventario y el historial limitados a la sucursal asignada para usuarios no globales; el responsable se conserva como `$_SESSION['uid']`.
- `exportar.php` limita los reportes de usuarios no globales a las sucursales devueltas por `allowed_sites()`. La comparación global sigue reservada a administración/almacenero.
- Administración y almacenero conservan sus permisos globales.
- En el formulario de ingreso, administración y almacenero pueden elegir la sucursal receptora; el servidor valida que esté activa y autorizada. Los usuarios de sucursal ven su sede en solo lectura y el backend ignora cualquier intento de cambiarla.

## Validación
- Sintaxis PHP verificada con `php -l` en `includes/security.php`, `sistema.php`, `operaciones.php` y `exportar.php`.
- No se ejecutó una prueba funcional con MySQL ni sesiones reales. Antes de producción, probar con una cuenta de cada sucursal y confirmar que no puede consultar ni descontar stock de otra sucursal.

## Consideración de ingresos
- El código existente registra los ingresos de usuarios no globales en su sucursal asignada.
- Los ingresos de administración/almacenero se asignan a la sucursal elegida en el formulario (con validación en servidor); los usuarios de sucursal ingresan exclusivamente a su propia sede.
