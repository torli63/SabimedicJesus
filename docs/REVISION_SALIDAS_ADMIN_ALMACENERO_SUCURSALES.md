# Corrección del módulo Salidas de Insumos

## Comportamiento implementado

- Administrador y almacenero pueden seleccionar una sucursal destino activa en el formulario de salida.
- La salida mantiene como responsable al usuario autenticado (`$_SESSION['uid']`); no se cambia ni suplanta la cuenta que inició sesión.
- Los usuarios no globales no reciben un selector editable: el sistema toma la sucursal de `sucursal_del_usuario()` y la valida en el servidor.
- El historial de usuarios no globales se limita a la sucursal de su sesión, no al nombre del login ni a un parámetro del navegador.
- La salida sigue descontando existencias del almacén/sucursal central configurada como la primera sucursal activa y registra la sucursal destinataria en `salidas_inventario.id_sucursal`.
- El nombre real de la sucursal central se obtiene de la tabla `sucursales`, en lugar de mostrar el texto fijo “Central”.

## Seguridad

- Para administrador y almacenero, el destino enviado se valida con `site_allowed()` y contra sucursales activas.
- Para usuarios de sucursal, el ID destino no se toma del POST: se obtiene de la sesión/asignación del usuario.
- El responsable de la salida se guarda siempre con el ID autenticado en sesión.

## Verificaciones ejecutadas

- `php -l operaciones.php`: correcto.
- Revisión de sintaxis de todos los archivos PHP del proyecto: correcta.
- `node --check assets/js/app.js`: correcto cuando Node.js está disponible.

## Pendiente de prueba funcional

No se ejecutó el flujo contra la base de datos activa del usuario ni con sesiones reales de administrador, almacenero y jefes de sucursal. Debe probarse en una copia de la base de datos antes de producción, verificando stock central, sucursal destino y usuario responsable.
