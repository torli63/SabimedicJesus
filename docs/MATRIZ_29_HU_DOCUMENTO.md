# Matriz de las 29 historias de usuario del documento SABIMEDIC JESÚS

Esta matriz sigue las HU1–HU29 del documento de grado entregado. La revisión de sintaxis PHP no reemplaza la prueba funcional con MySQL.

| HU | Funcionalidad del documento | Estado en esta copia corregida |
|---|---|---|
| HU1 | Inicio de sesión | Conservado; se mantiene el formulario y la verificación de hash existente |
| HU2 | Bloqueo por intentos fallidos | Control temporal después de cinco fallos recientes |
| HU3 | Registro de intentos de acceso | Registro exitoso/fallido/bloqueado con fecha e IP; consulta para administrador |
| HU4 | Cierre de sesión | Conservado; cierra el registro de sesión |
| HU5–HU6 | Registro, modificación y estado de usuarios | CRUD existente; solo administrador; hashes no se alteran salvo cambio explícito desde la pantalla |
| HU7–HU8 | Registro y estado de sucursales | CRUD existente; solo administrador |
| HU9 | Consulta de sesiones | Pantalla existente de sesiones, conectados y duración |
| HU10 | Consulta de intentos | Incorporada a Sesiones y accesos |
| HU11–HU13 | Catálogo, código automático, búsqueda e inactivación de insumos | Catálogo existente y trigger de código automático |
| HU14–HU15 | Proveedores | CRUD agregado al menú existente |
| HU16 | Stock mínimo por sucursal | Campo de stock mínimo e inventario por sucursal; requiere validar permisos y datos de sedes en la instalación |
| HU17–HU18 | Existencias y estado del stock | Consulta existente y vista de estados |
| HU19–HU20 | Ingresos y número único | Flujo de ingresos existente; validar con datos de ensayo |
| HU21–HU22 | Salidas y validación de stock | Flujo existente con validación de disponibilidad |
| HU23 | Devoluciones | Campos faltantes añadidos mediante migración aditiva; módulo existente |
| HU24–HU25 | Registro y detalle de ajustes | Registro por almacén y detalle sistema/físico/diferencia |
| HU26–HU27 | Aprobación y rechazo de ajustes | Corregido para jefatura/administración, sin autoaprobación y con motivo de rechazo |
| HU28–HU29 | Consulta y gestión de alertas | Consulta existente; estados En Gestión, Resuelta y Descartada gestionables por jefatura/administración |

## Verificación pendiente
- Ejecutar la migración sobre una copia de la base real.
- Confirmar que los nombres de las sucursales coincidan con las cuentas `jefe_sur`, `jefe_norte` y `jefe_corazon`, o con `usuarios.area`.
- Probar cada HU con cuentas existentes de cada perfil y datos ficticios.
- El resumen del documento también menciona consumos quirúrgicos; deben contrastarse y probarse con el flujo de quirófanos de la instalación real antes de dar por cerrado ese alcance.
