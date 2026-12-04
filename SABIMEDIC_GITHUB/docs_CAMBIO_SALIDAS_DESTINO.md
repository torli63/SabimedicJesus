# Cambio: selección de sucursal destinataria en Salidas de Insumos

- Administrador y almacenero pueden seleccionar cualquiera de las sucursales activas distintas de la sucursal de origen.
- La sucursal de origen no aparece como destino y el backend también rechaza una solicitud manipulada que intente seleccionarla.
- La salida continúa descontándose del inventario de la sucursal de origen configurada por el sistema.
- El usuario responsable se obtiene de la sesión autenticada y no se cambia al seleccionar otra sucursal.
- Los usuarios de sucursal mantienen visible, en modo solo lectura, la sucursal asignada a su cuenta; no pueden cambiarla desde el formulario.
- No se modificó el esquema SQL ni se alteraron usuarios o contraseñas.

Validación realizada: `php -l operaciones.php` sin errores. La operación debe probarse también en la instalación conectada a la base de datos activa.
