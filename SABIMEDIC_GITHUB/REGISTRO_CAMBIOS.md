# Registro de cambios · PROYECTO_PROF_HIRMA

Convención: al finalizar cada fase/actualización se agrega aquí una entrada y se muestra
un resumen en el chat. Formato: fecha, ámbito (BD / archivos), cambios exactos, respaldo y verificación.

---

## Fase 1 — Cambios en la base de datos · 2026-11-25

**Objetivo:** eliminar tablas sin uso y renombrar `Quirofano` → `Areas` y `Producto` → `Insumos`.

### 1. Base de datos en vivo (`bdsabimedicjesus`, MySQL de Laragon)

| Acción | Tabla | Detalle |
|---|---|---|
| ELIMINAR | `permisos` | 0 filas |
| ELIMINAR | `rol_permiso` | 0 filas (se borró primero por su FK a `permisos`) |
| ELIMINAR | `auditoria_eventos` | 106 filas |
| ELIMINAR | `detalle_entrada` | 4 filas |
| RENOMBRAR | `quirofanos` → `areas` | 2 filas conservadas |
| RENOMBRAR | `productos` → `insumos` | 2 filas conservadas |
| RECREAR | `vw_existencias_sucursal` | Ahora consulta `insumos` en vez de `productos` |

- Solo cambió el **nombre de las tablas**; las columnas siguen siendo `id_quirofano`,
  `nombre_quirofano`, `id_producto`, etc., para no romper las consultas actuales.
- MySQL actualizó automáticamente las FK que apuntaban a las tablas renombradas:
  `ajustes_inventario_detalle`, `alertas_inventario`, `detalle_consumo`,
  `inventario_sucursal`, `consumos_quirurgicos` y la propia `insumos`.
- Se conservaron intactos: `usuarios` (4 filas), `roles`, `usuario_rol`, `sucursales`,
  entradas, consumos, ajustes, sesiones, `movimientos_inventario`, etc.

**Script ejecutado:** `migrations/003_cambios_fase1.sql` (nuevo).

### 2. Archivos modificados

| Archivo | Cambio |
|---|---|
| `migrations/003_cambios_fase1.sql` | NUEVO. `DROP VIEW`, 4 `DROP TABLE`, 2 `RENAME TABLE`, recreación de la vista. |
| `bdsabimedicjesus.sql` | Eliminados los `CREATE TABLE` de `permisos`, `rol_permiso`, `auditoria_eventos` y `detalle_entrada`. `quirofanos` → `areas` y `productos` → `insumos` en definiciones, FK y vista. |
| `datos_ejemplo.sql` | Eliminado el bloque de `INSERT INTO detalle_entrada`. `quirofanos` → `areas` y `productos` → `insumos` en los `INSERT`/`JOIN`. Comentarios actualizados. |
| `tests/validacion_aceptacion.sql` | Eliminada la validación #4 (dependía de `detalle_entrada`); las demás se renumeraron. |
| `backup_fase1_antes_cambios.sql` | NUEVO. Respaldo completo de la BD antes de los cambios (56.839 bytes). |

**No modificados:** `migrations/001_seguridad.sql`, `migrations/002_quitar_unidad_medida.sql`
(históricos) y todo `legacy/` (sistema anterior, no se usa).

### 3. Verificación

- `SHOW TABLES`: 19 tablas + la vista; ya no aparecen las 4 tablas eliminadas.
- `information_schema.KEY_COLUMN_USAGE`: ninguna FK apunta a nombres antiguos.
- `SELECT` sobre la vista: 4 filas, sin errores.
- Prueba en BD temporal (`bdsabimedicjesus_tmp_test`): esquema + datos de ejemplo
  cargaron sin error (19 tablas/vista, 8 insumos, 3 áreas, 11 filas en la vista).
  La BD temporal fue eliminada.

### 4. Pendiente para la siguiente fase

El código PHP todavía referencia los nombres anteriores y puede fallar hasta actualizarse:
`sistema.php`, `operaciones.php`, `flujos_avanzados.php`, `historial.php`, `exportar.php`,
`includes/security.php`, `includes/ui.php` e `instalar.php`.
(En la fase 2 ya se actualizaron `includes/security.php` e `instalar.php`; queda el resto.)

---

## Fase 2 — Usuarios, roles y claves · 2026-11-25

**Objetivo:** crear los perfiles solicitados con sus claves y permisos de acceso.

### 1. Usuarios en la BD en vivo

| Login | Clave | Rol | Sucursales | Origen |
|---|---|---|---|---|
| `admin` | `admin123` | Administrador | Todas (por rol) | Usuario 1, clave cambiada (era `1234`) |
| `almacenero` | `alme123` | Almacen | Sede Norte | Usuario 2 (antes `almacen`), clave cambiada |
| `jefe_central` | `jefe123` | Jefe Sucursal | Sede Central | Nuevo |
| `jefe_norte` | `jefe123` | Jefe Sucursal | Sede Norte | Nuevo |
| `jefe_corazon` | `jefe123` | Jefe Sucursal | Corazón de Jesús | Usuario 4 (antes `Sucursal`, María Galindo), clave cambiada |
| `quirofano` | `Quirofano123` | Personal Quirofano | Las 3 activas | Nuevo |
| `enfermeria` | `Enfermeria123` | Personal Enfermeria | Las 3 activas | Nuevo |
| `emergencia` | `Emergencia123` | Personal Emergencia | Las 3 activas | Nuevo |

- El usuario `consulta` (Lucía Quispe) se conservó sin cambios, con clave `1234`.
- Los jefes quedaron asignados **solo a su sucursal** (`es_sede_principal = 1`). El administrador
  puede crear más jefes desde `sistema.php?m=usuarios` + `?m=usuario_rol` + `?m=usuarios_sucursales`
  cuando cree nuevas sucursales, y es quien entrega usuario y clave a cada jefe.
- Claves almacenadas con `password_hash` (bcrypt), nunca en texto plano.

**Roles nuevos:** `Personal Quirofano`, `Personal Enfermeria`, `Personal Emergencia`.
(Ya existía `Jefe Sucursal`.)

### 2. Archivos modificados

| Archivo | Cambio |
|---|---|
| `migrations/004_usuarios_fase2.php` | NUEVO. Crea roles, usuarios y asignaciones; idempotente. Con `--reset-claves` aplica las claves definidas. |
| `includes/security.php` | Nuevas funciones `is_jefe_sucursal`, `is_quirofano`, `is_enfermeria`, `is_emergencia`. `can_module()` da acceso operativo a esos roles (antes recibían 403). |
| `sistema.php` | `minlength` de la contraseña bajado de 10 a 6 en alta y cambio de clave, para poder crear jefes con `jefe123`. |
| `instalar.php` | Ya no inserta en `permisos`/`rol_permiso` (eliminadas en fase 1); ahora crea los 7 roles base en instalación limpia. |
| `NOTAS.md` y `NOTAS.html` | Tabla de accesos actualizada con los 9 usuarios y sus claves. |
| `backup_fase2_antes_cambios.sql` | NUEVO. Respaldo de la BD antes del cambio de claves. |

### 3. Verificación

- `php -l` sin errores en los 4 archivos PHP modificados/creados.
- `password_verify` correcto para los 8 usuarios solicitados con las claves indicadas.
- `can_module` comprobado para los 9 usuarios: admin ve todo; consulta solo lectura;
  almacenero, jefes y personal clínico ven los módulos operativos; `sesiones`/`usuarios` siguen siendo solo admin.
- La migración se ejecutó con `--reset-claves`; en futuras ejecuciones sin esa bandera se crean
  jefes de sucursales nuevas sin sobrescribir claves ya cambiadas por el admin.

### 4. Pendiente

Sigue pendiente de fases anteriores actualizar las consultas PHP a los nombres de la fase 1:
`operaciones.php`, `flujos_avanzados.php`, `historial.php`, `exportar.php`, los módulos
`quirofanos`/`productos`/`rol_permiso` de `sistema.php` y los enlaces/etiquetas de `includes/ui.php`.
(Resuelto en la fase 3.)

---

## Fase 3 — Limpieza de la página (elementos que ya no se usan) · 2026-11-25

**Objetivo:** quitar de la interfaz todo lo que ya no existe en la BD y usar los nombres nuevos de tablas.

### 1. Elementos eliminados de la web

| Elemento | Dónde | Motivo |
|---|---|---|
| Módulo `rol_permiso` (alta, edición, borrado, ayuda, llave primaria) | `sistema.php` | Tabla eliminada en fase 1 |
| Campos `id_permiso` / `nombre_permiso` y etiqueta "Roles y permisos" → "Roles" | `sistema.php`, `includes/ui.php` | Tabla `permisos` eliminada |
| `audit()`, `auditOp()`, `aud()`, `security_audit()`, `log_login_attempt()`, `log_movimiento()` y todas sus llamadas | `sistema.php`, `operaciones.php`, `flujos_avanzados.php`, `includes/security.php` | Tabla `auditoria_eventos` eliminada |
| Inserción de detalle y campo "costo unitario" en recepciones | `operaciones.php` | Tabla `detalle_entrada` eliminada |
| Columnas Ítems/Unidades, fila desplegable de detalle y "Unidades recibidas" | `historial.php` | Tabla `detalle_entrada` eliminada |
| Joins de detalle y columnas Producto/Cantidad en el PDF de entradas | `exportar.php` | Tabla `detalle_entrada` eliminada |

Las recepciones siguen registrando cabecera (número, sucursal, proveedor, usuario, fecha, observaciones)
y sumando existencias; el PDF de entradas muestra las observaciones en lugar del detalle.

### 2. Nombres actualizados

- `productos` → `insumos` y `quirofanos` → `areas` en todas las consultas y formularios de
  `sistema.php`, `operaciones.php`, `flujos_avanzados.php`, `historial.php`, `reporte_consumo.php` y `exportar.php`.
- Menú: `?m=productos` → `?m=insumos`, `?m=quirofanos` → `?m=areas`.
- `can_module()` de `includes/security.php`: permiso `productos` → `insumos`.
- Textos visibles: "Insumos", "Áreas", "Insumo", "Área".

### 3. Archivos modificados

`sistema.php`, `operaciones.php`, `flujos_avanzados.php`, `historial.php`, `exportar.php`,
`reporte_consumo.php`, `includes/security.php`, `includes/ui.php`.

### 4. Verificación

- `php -l` sin errores en los 9 archivos PHP modificados en esta y fases anteriores.
- Búsqueda de referencias: 0 coincidencias de tablas eliminadas/nombres viejos en el PHP principal
  (solo queda `legacy/`, que es el sistema antiguo no usado, y un comentario en `instalar.php`).
- Prueba HTTP real con login `admin` / `admin123`: 12 páginas respondieron HTTP 200 sin
  mensajes de error (`sistema.php` y sus módulos, operaciones, flujos, historial, reporte y exportar).
- PDF de entradas generado correctamente (2.291 bytes).
- Consultas SQL de historial (4), consumo (1) y existencias (4) devuelven filas.

### 5. Nota

La tabla `movimientos_inventario` permanece en la BD pero ninguna página la utiliza; se conservó
porque el pedido fue limpiar la página, no eliminar esa tabla.

---

## Fase 4 — "Consumo y ajustes" queda solo con ajustes · 2026-11-25

**Objetivo:** quitar el consumo quirúrgico de `flujos_avanzados.php` porque el consumo ya se registra
en `operaciones.php`.

### 1. Cambios

| Elemento | Acción |
|---|---|
| Formulario "Consumo quirúrgico" (área, insumo, cirugía, fecha, responsable) | Eliminado |
| Procesamiento POST `action=consumo` | Eliminado |
| Consulta de `areas` para el selector y su JavaScript de filtrado | Eliminados |
| Enlaces a "Reporte de consumo" dentro de la página | Eliminados |
| Título de la página y del menú | "Consumo y ajustes" → **"Ajustes de inventario"** |
| Textos del panel principal que hablaban de consumo/descartes en esa página | Actualizados |

Queda únicamente **"Ajuste con aprobación independiente"**: crear ajuste por conteo físico,
ver pendientes y aprobar (solo administrador, y nunca el mismo solicitante).

### 2. Archivos modificados

`flujos_avanzados.php`, `includes/ui.php`, `sistema.php`.

### 3. Verificación

- `php -l` sin errores en los 3 archivos.
- Login HTTP con `admin`/`admin123`: `flujos_avanzados.php` responde 200, contiene el formulario
  de ajuste y **no contiene** consumo quirúrgico ni el selector de áreas.
- Menú del panel principal muestra "Ajustes de inventario" y ya no "Consumo y ajustes".

### 4. Nota importante

Las tablas `consumos_quirurgicos` y `detalle_consumo`, y las páginas `reporte_consumo.php` y
`exportar.php?tipo=consumo`, se conservan para consultar los registros históricos, pero ya no se
pueden crear consumos quirúrgicos desde la interfaz. El "Consumo" de `operaciones.php` solo
descuenta stock: no registra cirugía, área ni responsable clínico.

---

## Fase 5 — Eliminación de la recepción física de insumos · 2026-11-25

**Objetivo:** quitar "Recepción física de insumos" de la página y borrar su tabla de la BD.

### 1. Base de datos

| Acción | Tabla | Detalle |
|---|---|---|
| ELIMINAR | `entradas_inventario` | 4 registros eliminados; ya no existe en la BD |

**Script ejecutado:** `migrations/005_eliminar_recepciones.sql` (nuevo).
**Respaldo previo:** `backup_fase5_antes_cambios.sql` (nuevo).

### 2. Página

| Elemento | Acción |
|---|---|
| Tarjeta "Recepción física de insumos" y su formulario | Eliminada de `operaciones.php` |
| Procesamiento POST `action=recepcion` y consulta de proveedores | Eliminados |
| Enlaces a `historial.php` en operaciones y ajustes | Eliminados |
| `historial.php` (historial de entradas) | Archivo eliminado: dependía 100% de `entradas_inventario` |
| Opción "Historial de entradas" del menú | Eliminada de `includes/ui.php` |
| Reporte "entradas" en `sistema.php?m=reportes` y en `exportar.php` | Eliminado (`exportar.php?tipo=entradas` ahora da 400) |
| Estadística "Recepciones registradas" | Eliminada del panel principal |
| Textos que hablaban de recepciones/entradas | Actualizados a salidas y consumos |

`operaciones.php` queda con **Salida de insumos** y **Consumo** (ambas descuentan stock).

### 3. Archivos

| Archivo | Cambio |
|---|---|
| `migrations/005_eliminar_recepciones.sql` | NUEVO. `DROP TABLE entradas_inventario`. |
| `backup_fase5_antes_cambios.sql` | NUEVO. Respaldo previo. |
| `operaciones.php` | Sin recepción ni vínculos al historial. |
| `flujos_avanzados.php` | Sin enlace al historial. |
| `sistema.php` | Sin estadística de recepciones ni reporte de entradas; textos ajustados. |
| `includes/ui.php` | Sin opción de historial en el menú. |
| `exportar.php` | Sin tipo de reporte "entradas". |
| `historial.php` | Eliminado. |
| `bdsabimedicjesus.sql` | Sin `CREATE TABLE entradas_inventario`. |
| `datos_ejemplo.sql` | Sin los 3 `INSERT` de recepciones de ejemplo. |

### 4. Verificación

- `php -l` sin errores en los 7 PHP modificados.
- Búsqueda: 0 referencias a `entradas_inventario`, `historial.php` ni `tipo=entradas` en el PHP principal.
- Login HTTP con `admin`/`admin123`: 7 páginas en HTTP 200 sin errores; `operaciones.php` ya no contiene
  "Recepción" ni enlaces al historial.
- PDFs: existencias (2.341 bytes), alertas (2.209) y consumo (2.199) generados; `tipo=entradas` responde 400.
- Esquema + datos de ejemplo probados en BD temporal: 18 tablas, sin `entradas_inventario`, 8 insumos.
  La BD temporal fue eliminada.

### 5. Nota importante

Ahora **no existe forma de aumentar el stock** desde la interfaz: solo quedan operaciones que descuentan
(Salida y Consumo) y los ajustes con aprobación (que pueden sumar o restar si el administrador aprueba
un conteo físico mayor). El inventario actual se conserva.

---

## Fase 6 — Eliminación de roles, áreas, categorías y código de barras · 2026-11-26

**Objetivo:** quitar siete elementos pedidos y dejar acceso total a cualquier usuario con sesión.

### 1. Base de datos

| Acción | Tabla / columna | Detalle |
|---|---|---|
| ELIMINAR | `usuario_rol` | 10 filas |
| ELIMINAR | `roles` | 7 filas |
| ELIMINAR | `usuarios_sucursales` | 13 filas |
| ELIMINAR | `areas` | 2 filas |
| ELIMINAR | `categorias_producto` | 2 filas |
| ELIMINAR | `consumos_quirurgicos` | 1 fila |
| ELIMINAR | `detalle_consumo` | 1 fila |
| ELIMINAR | columna `codigo_barras` de `insumos` | Índice único incluido |
| ELIMINAR | columna `id_categoria` de `insumos` | Se quitó antes su FK |

**Script ejecutado:** `migrations/006_cambios_fase6.sql` (nuevo).
**Respaldo previo:** `backup_fase6_antes_cambios.sql` (nuevo).
Quedan 12 tablas + 1 vista. Los 9 usuarios y sus claves se conservan; el inventario actual no se tocó.

### 2. Permisos

- `includes/security.php`: ya no consulta `roles`/`usuario_rol`/`usuarios_sucursales`.
- **Todo usuario con sesión tiene acceso total** (`is_admin`, `can_module` y `allowed_sites` devuelven acceso completo; se ven todas las sucursales activas).
- Se eliminaron las verificaciones de rol en `sistema.php`, `operaciones.php` y `flujos_avanzados.php`.
- `instalar.php`: ya no crea roles ni asignaciones; clave inicial del admin `admin123`.

### 3. Página

| Elemento | Acción |
|---|---|
| Menú "Asignación de roles", "Roles", "Asignación de sucursales" | Eliminados |
| Menú "Áreas" y "Categorías" | Eliminados |
| Opción "Reporte de consumo" del menú | Eliminada |
| `reporte_consumo.php` | Archivo eliminado |
| Reporte "consumo" en Reportes PDF y en `exportar.php` | Eliminado (`?tipo=consumo` da 400) |
| Campo "Código de barras" en el CRUD de insumos | Eliminado |
| Iconos/etiquetas de área, categoría y roles | Eliminados |
| Filtros de fecha en Reportes PDF (ya no aplicaban) | Eliminados |

`instalar.php` y `migrations/004_usuarios_fase2.php` (marcado obsoleto) dejaron de usar las tablas eliminadas.

### 4. Archivos

`sistema.php`, `operaciones.php`, `flujos_avanzados.php`, `exportar.php`, `instalar.php`,
`includes/security.php`, `includes/ui.php`, `bdsabimedicjesus.sql`, `datos_ejemplo.sql`,
`tests/validacion_aceptacion.sql`, `NOTAS.md`, `NOTAS.html`, `migrations/006_cambios_fase6.sql`
y `migrations/004_usuarios_fase2.php` (aviso). Eliminados: `reporte_consumo.php`.

### 5. Verificación

- `php -l` sin errores en todo el PHP principal.
- Login HTTP con **admin** y con **quirofano**: 10 páginas cada uno en HTTP 200 sin errores
  (antes el segundo recibía 403 en módulos de administrador).
- Menú sin roles/asignaciones/áreas/categorías/reporte de consumo; CRUD de insumos sin código de barras.
- PDFs de existencias (2.343 bytes) y alertas (2.266) generados; `tipo=consumo` responde 400.
- Esquema + datos de ejemplo en BD temporal: 11 objetos, sin tablas eliminadas, 8 insumos, 11 filas en la vista.
- Respaldo y BD temporal limpiados al terminar.

---

## Fase 7 — Solo los 8 usuarios pedidos · 2026-11-26

**Objetivo:** eliminar la cuenta heredada `consulta`, que no estaba en la lista original de perfiles.

### 1. Base de datos

| Acción | Detalle |
|---|---|
| ELIMINAR usuario `consulta` (id 3, Lucía Quispe) | No tenía ajustes a su nombre |
| ELIMINAR 4 sesiones suyas | Cascada automática por FK |
| ELIMINAR 3 intentos de login con usuario `consulta` | Registros en `intentos_login` (sin FK) |

**Script ejecutado:** `migrations/007_eliminar_usuario_consulta.sql` (nuevo).
**Respaldo previo:** `backup_fase7_antes_cambios.sql` (nuevo).

Usuarios finales (8, todos activos, claves sin cambios): `admin`, `almacenero`, `jefe_corazon`,
`jefe_central`, `jefe_norte`, `quirofano`, `enfermeria`, `emergencia`.

### 2. Archivos

`NOTAS.md` y `NOTAS.html`: eliminada la fila del usuario `consulta`.

### 3. Verificación

- `SELECT COUNT(*)` en `usuarios`: 8 filas; no quedan usuarios fuera de la lista.
- 0 sesiones huérfanas y 0 intentos de login de `consulta`.
- Los 8 hashes bcrypt y sus claves se conservaron sin cambios.

---

## Fase 8 — Operaciones e inventarios (rediseño) · 2026-11-26

**Objetivo:** restringir Operaciones, quitar Consumo, registrar salidas con vista previa imprimible,
categorías con código automático y renombrar sucursales.

### 1. Sucursales

| Antes | Después |
|---|---|
| Sede Central | **Sucursal Sur** |
| Sede Norte | **Sucursal Norte** |
| Corazon de Jesus | **Sucursal Corazón de Jesús** |

Ya no se usa la palabra "Sede". Al no existir una sucursal "principal/Administración", el formulario
de salidas muestra las 3 sucursales activas.

### 2. Insumos

- Nueva columna `categoria` ENUM: **Insumos Descartables** / **Insumos Reutilizables**.
- Código interno **automático y correlativo por categoría**: `DESC-0001`, `DESC-0002`... y
  `REUT-0001`, `REUT-0002`... Se asigna al dar de alta (**trigger `insumos_codigo_automatico`**),
  por lo que aplica en cualquier formulario, y es inmutable (`insumos_codigo_inmutable`).
- Los 2 insumos existentes reclasificados: Hojas de bisturi → `REUT-0001`; Jeringas → `DESC-0001`.
- En el CRUD de insumos (`sistema.php?m=insumos`): selector de categoría y código de solo lectura.

### 3. Salidas

- Nueva tabla **`salidas_inventario`**: número, fecha, sucursal, insumo, cantidad, quién envía,
  destinatario y observaciones.
- Se eliminó el formulario de **Consumo** de `operaciones.php`; solo queda **Salida de insumos**.
- El formulario pide: sucursal, categoría, insumo (filtrado por categoría, con su código), cantidad,
  enviado por (el usuario en sesión, solo lectura), destinatario y observaciones.
- Al registrar: se descuenta el stock, se guarda la salida y aparece una **vista previa** con todos
  los datos (incluidos "Enviado por" y "Destinatario") y un botón **Imprimir**.
- Nueva sección **"Salidas registradas"**: lista cada salida con botón **Imprimir** que abre un
  comprobante en PDF imprimible.
- **Consultas rápidas** ahora son botones con el mismo estilo que "Existencias".

### 4. Acceso

- `operaciones.php` y su opción de menú solo aparecen para los logins **`admin`** y **`almacenero`**;
  los otros 6 usuarios reciben 403.
- Nuevas funciones en `includes/security.php`: `login_usuario()` e `is_operador()`.
- El login guarda `$_SESSION['login']`.

### 5. Archivos y respaldo

- Script: `migrations/008_operaciones_fase8.sql` (nuevo).
- Respaldo: `backup_fase8_antes_cambios.sql` (nuevo).
- Modificados: `operaciones.php`, `sistema.php`, `includes/security.php`, `includes/ui.php`,
  `bdsabimedicjesus.sql`, `datos_ejemplo.sql`.

### 6. Verificación

- `php -l` sin errores en los 4 PHP modificados.
- Trigger probado en BD temporal: altas nuevas generaron `DESC-0008` y `REUT-0002` correctamente;
  11 objetos tras cargar esquema + datos de ejemplo.
- HTTP: admin y almacenero ven Operaciones (200); `quirofano` recibe 403 y no ve el enlace en el menú.
- Salida de prueba registrada: vista previa con destinatario y "Enviado por", botón Imprimir y
  registro en `salidas_inventario`. El registro de prueba y su descuento de stock fueron revertidos.

---

## Fase 9 — Ajustes al formulario de salidas · 2026-11-26

**Objetivo:** quitar el campo duplicado, hacer la vista previa vertical y mover las consultas rápidas.

### 1. Cambios

| Elemento | Antes | Después |
|---|---|---|
| Campo "Destinatario" | Campo de texto en el formulario | **Eliminado** (la sucursal es directamente el destino) |
| Campo "Sucursal" | Etiqueta simple | **"Sucursal destino (donde llegan los insumos)"** |
| Vista previa | Rejilla de varias columnas (`.detail-grid`) | **Lista vertical a todo el ancho** del recuadro |
| "Consultas rápidas" | Tarjeta al final de la página | **Botones arriba**, junto a "Existencias" y "Alertas de stock" (más "Descargar PDF") |
| Comprobantes PDF | Mostraban "Sucursal" y "Destinatario" | Muestran **"Sucursal destino"** una sola vez |

### 2. Base de datos

- Eliminada la columna `destinatario` de `salidas_inventario` (script `migrations/009_ajustes_salidas.sql`;
  respaldo `backup_fase9_antes_cambios.sql`).
- Actualizado `bdsabimedicjesus.sql` para instalaciones nuevas.
- `operaciones.php`: INSERT, SELECT, vista previa, tabla de salidas y JavaScript de impresión ya no usan ese campo.

### 3. Verificación

- `php -l` sin errores.
- HTTP con `admin`: formulario sin "Destinatario", etiqueta "Sucursal destino", botones de consultas
  en la barra superior, sin tarjeta "Consultas rápidas" y estilos de vista previa vertical presentes.
- Salida de prueba registrada correctamente sin el campo eliminado: preview con "Sucursal destino"
  y sin "Destinatario". Registro y descuento de stock revertidos después de la prueba.

---

## Fase 10 — Stock visible en insumos y en salidas · 2026-11-26

**Objetivo:** mostrar el stock que antes solo estaba en "Existencias por sucursal".

### 1. Cambios

| Lugar | Cambio |
|---|---|
| `sistema.php?m=insumos` | Nueva columna **"Stock actual"** con la suma del insumo en todas las sucursales (`inventario_sucursal`). |
| `operaciones.php` (formulario de salidas) | Nuevo aviso **"Stock disponible en la sucursal: N unidades disponibles"**, que se actualiza al elegir sucursal e insumo con JavaScript (datos tomados de `inventario_sucursal`). |

El stock sigue descontándose normalmente al registrar una salida: ahora se puede ver antes de enviar
y en el catálogo después.

### 2. Archivos

`sistema.php` y `operaciones.php`. Sin cambios en la base de datos.

### 3. Verificación

- `php -l` sin errores.
- HTTP con `admin`: catálogo de insumos muestra la columna "Stock actual"; formulario de salidas
  muestra "Stock disponible en la sucursal" y el objeto con los valores (p. ej. `1-1`: 30 unidades).
- Página sin errores PHP.

---

## Fase 10b — Ingresos de insumos, proveedor nuevo y vencimiento · 2026-11-26

**Objetivo:** la cantidad de ingreso suma stock, se registra el ingreso, se puede crear proveedor
desde el formulario, hay vencimiento opcional y todo aparece en Reportes con fecha y hora.

### 1. Base de datos

| Acción | Detalle |
|---|---|
| RENOMBRAR columna | `stock_minimo_predeterminado` → **`cantidad_ingreso`** (ya no es mínimo) |
| AGREGAR columna | `insumos.fecha_vencimiento` DATE NULL (opcional) |
| CREAR tabla | **`ingresos_insumos`**: número, fecha/hora, sucursal, insumo, cantidad, proveedor, vencimiento, usuario, observaciones |
| ELIMINAR columna heredada | `insumos.unidad_medida` (obligatoria sin valor, impedía altas; nunca se aplicó la migración 002) |

Scripts: `migrations/010_ingresos_insumos.sql` y `migrations/011_quitar_unidad_medida.sql`.
Respaldo: `backup_fase10_antes_cambios.sql` y `backup_fase10_b_antes_cambios.sql`.

### 2. Formulario de insumos (`sistema.php?m=insumos`)

- "Mínimo predeterminado" → **"Cantidad de ingreso"**: esa cantidad se **suma al stock** de la sucursal.
- Nuevo campo **"Sucursal donde ingresa"**.
- Selector de **Proveedor** + casilla **"Nuevo proveedor"**: al marcarla aparece el mismo
  formulario de proveedores (nombre, NIT, contacto, teléfono, correo, dirección) y se crea al guardar.
- Casilla **"Tiene fecha de vencimiento"**: al marcarla aparece un calendario; si no, queda sin fecha.
- Al guardar se crean en una sola transacción: insumo + proveedor (si es nuevo) + ingreso + stock.

### 3. Reportes

- `sistema.php?m=reportes`: nueva sección **"Ingresos registrados"** con tabla similar a
  *Existencias por sucursal*, ordenada por **fecha y hora** (muestra número, sucursal, insumo,
  cantidad, proveedor y vencimiento).
- Nuevo PDF **"Reporte de ingresos"** (`exportar.php?tipo=ingresos`) con las mismas columnas
  y resumen de unidades ingresadas.

### 4. Ajustes derivados

- `operaciones.php` y `flujos_avanzados.php`: al crear inventario ya no usan el mínimo: insertan `stock_minimo = 0`.
- `includes/ui.php`: etiquetas "Cantidad de ingreso" y "Fecha de vencimiento".
- Esquema y datos de ejemplo actualizados (sin `unidad_medida`, con `ingresos_insumos`).

### 5. Verificación

- `php -l` sin errores en los 5 PHP modificados.
- HTTP con `admin`: formulario con cantidad de ingreso, proveedor nuevo, vencimiento y stock actual;
  Reportes con la tabla de ingresos y el PDF de ingresos (2.112 bytes); operaciones sin errores.
- Alta de prueba real: se creó insumo `DESC-0002`, proveedor nuevo, ingreso `ING-...` con fecha
  2027-01-15 y **stock 7** en la sucursal. Datos de prueba eliminados después (stock y tablas limpios).
- Esquema + datos de ejemplo en BD temporal: 13 objetos, 8 insumos, códigos `DESC-0001`/`REUT-0001`.
  BD temporal eliminada.

---

## Fase 10c — Una sola cifra de stock y reporte simplificado · 2026-11-26

**Objetivo:** quitar el doble número (Cantidad de ingreso vs Stock actual) y la tabla de ingresos en Reportes.

### 1. Cambios

| Elemento | Antes | Después |
|---|---|---|
| `insumos.cantidad_ingreso` | Columna guardada (mostraba 2, mientras el stock mostraba 20) | **Eliminada**: la cantidad solo vive en `ingresos_insumos` y se refleja en el stock |
| Formulario de insumos | Cantidad de ingreso era columna del catálogo | Sigue como campo del formulario (solo para registrar el ingreso y sumar stock) |
| Catálogo de insumos | Dos columnas de cantidades | **Solo "Stock actual"** |
| `sistema.php?m=reportes` | Tabla "Ingresos registrados" | **Eliminada**; se conserva el PDF "Reporte de ingresos" con fecha y hora |

El selector de **Proveedor** sigue mostrando los proveedores ya registrados (combobox) y la casilla
**"Nuevo proveedor"** permite llenar los datos de uno nuevo.

### 2. Archivos y BD

- Script: `migrations/012_quitar_cantidad_ingreso.sql`; respaldo: `backup_fase10c_antes_cambios.sql`.
- Modificados: `sistema.php`, `includes/ui.php`, `bdsabimedicjesus.sql`, `datos_ejemplo.sql`.

### 3. Verificación

- `php -l` sin errores.
- HTTP con `admin`: catálogo sin columna "Cantidad de ingreso" y con "Stock actual"; formulario con
  cantidad de ingreso, combobox de proveedores registrados y opción de proveedor nuevo; Reportes sin
  la tabla "Ingresos registrados" pero con el PDF "Reporte de ingresos" (2.112 bytes).
- Alta de prueba con cantidad 9: creó ingreso por 9 y dejó **stock 9** (una sola cifra). Datos de prueba eliminados.

---

## Fase 11 — Ingreso centralizado y sin módulo de proveedores · 2026-11-26

**Objetivo:** quitar la elección de sucursal, eliminar el menú de Proveedores y renombrar el campo de cantidad.

### 1. Cambios

| Elemento | Antes | Después |
|---|---|---|
| Campo "Sucursal donde ingresa" | Select en el formulario de insumos | **Eliminado**: todo ingresa a la sucursal principal (primera activa, id 1) automáticamente |
| Módulo/menú "Proveedores" | Opción propia en Catálogos | **Eliminado de la página** (la tabla `proveedores` se conserva porque insumos usa el combobox y los ingresos la referencian) |
| Campo "Cantidad de ingreso" | Etiqueta larga | Renombrado a **"Cantidad"** (sigue registrando el ingreso y sumando stock) |

El combobox de **Proveedor** dentro del formulario de insumos sigue mostrando los proveedores ya
registrados y la casilla **"Nuevo proveedor"** permite crear uno nuevo allí mismo.

### 2. Archivos

Modificados: `sistema.php` e `includes/ui.php`. Sin cambios en la base de datos ni respaldo nuevo.

### 3. Verificación

- `php -l` sin errores.
- HTTP con `admin`: menú sin "Proveedores"; formulario sin "Sucursal donde ingresa", con etiqueta
  "Cantidad" y combobox de proveedores con opciones registradas; sin errores PHP.
- Alta de prueba sin seleccionar sucursal: creó ingreso con `id_sucursal=1`, cantidad 4 y stock 4.
  Registro, insumo y stock de prueba eliminados después.

---

## Fase 12 — Nombres de jefes coherentes con las sucursales · 2026-11-26

**Objetivo:** ya no existe "Sede Central" ni "Sede Norte"; son **Sucursal Sur** y **Sucursal Norte**.

| Antes | Después |
|---|---|
| Login `jefe_central`, nombre "Jefe Sede Central" | Login **`jefe_sur`**, nombre **"Jefe Sucursal Sur"** |
| Nombre "Jefe Sede Norte" (login `jefe_norte`) | Nombre **"Jefe Sucursal Norte"** (login sin cambios) |

`jefe_corazon` (María Galindo) se conserva igual. Claves sin cambios (`jefe123`).

**Archivos:** script `migrations/013_renombrar_jefes.sql`, respaldo `backup_fase12_antes_cambios.sql`,
`NOTAS.md` y `NOTAS.html` actualizados.

**Verificación:** los 3 jefes inician con `jefe123` (password_verify OK); ya no existe el login
`jefe_central`; los 8 usuarios siguen activos.

---

## Fase 13 — Selector de insumos y permisos de escritura · 2026-11-26

**Objetivo:** el campo "Nombre de Insumos" funcione como el de proveedores y solo admin/almacenero
puedan crear, modificar o eliminar registros.

### 1. Formulario de insumos

- Nuevo selector **"Insumo"** con los insumos ya registrados (`DESC-0001 — Gasa estéril...`) y la
  opción **"+ Registrar uno nuevo"**.
- Si se elige un insumo existente: se oculta el campo "Nombre de Insumos", **no se crea un insumo
  nuevo** y la cantidad ingresada se suma al stock de ese insumo (con proveedor y vencimiento).
- Si se elige "+ Registrar uno nuevo": aparece el campo de nombre y se crea el insumo como antes.
- Orden del formulario: **Categoría → Código interno → Insumo** (selector) → Nombre del insumo, que
  permanece oculto hasta elegir "+ Registrar uno nuevo". Se eliminó un selector duplicado.

### 6. Aclaración sobre "Existencias insuficientes" y mejora del formulario

- El error no era de la validación: el insumo con stock 10 (Paracetamol, `DESC-0002`) solo tiene
  existencias en **Sucursal Sur**. Al elegir otra sucursal, el stock es 0 y el sistema bloquea el envío
  para no permitir existencias negativas. Enviando 5 desde Sucursal Sur funciona correctamente.
- `operaciones.php` ahora muestra en las opciones de insumo el **código, nombre y descripción técnica**
  (además del filtro por categoría) y un aviso con la **descripción del insumo seleccionado**.
- El aviso de stock disponible se muestra en rojo y dice "(sin stock en esta sucursal)" cuando la
  sucursal elegida no tiene existencias, para evitar confusiones antes de registrar.

---

## Fase 14 — IDs consecutivos y stock vinculado a salidas · 2026-11-26

### 1. Renumeración de insumos

| Antes | Después |
|---|---|
| 1, 2, **6** (Paracetamol) | 1, 2, **3** (Paracetamol) |

El salto se debía a los registros de prueba de fases anteriores (IDs 3, 4 y 5, ya eliminados).
Se ejecutó `migrations/014_renumerar_insumos.sql` con respaldo `backup_fase14_antes_cambios.sql`.
Las FK son `ON UPDATE CASCADE`, así que se actualizaron solas:

- `ingresos_insumos.id_producto`: 6 → 3 (ingreso de 10 unidades).
- `inventario_sucursal.id_producto`: 6 → 3 (stock 10 en Sucursal Sur).
- `AUTO_INCREMENT` ajustado a 4 (siguiente insumo será el 4).

### 2. Stock vinculado a la salida

Se registró la salida real de **5 Paracetamol desde Sucursal Sur** (`SAL-2026112606030827`).
El sistema descontó el stock de **10 → 5** en `inventario_sucursal`, y el catálogo
(`sistema.php?m=insumos`) muestra ahora:

`3 | Insumos Descartables | DESC-0002 | Paracetamol | 100mg | 2027-11-26 | Activo | 5`

Es decir, la cifra del catálogo ya refleja la salida: no hay dos stocks distintos, el de insumos
es el resultado de los ingresos menos las salidas por sucursal.

### 3. Verificación

- Insumos: 1, 2, 3; `AUTO_INCREMENT=4`.
- Ingreso y stock apuntan al producto 3; salida registrada con 5 unidades.
- Fila del catálogo con Paracetamol y stock 5. Sin errores PHP.

---

## Fase 15 — Salidas desde la central hacia las sucursales · 2026-11-26

**Objetivo:** corregir el sentido del despacho. Admin y almacenero están en la **central** y envían
insumos **a** las sucursales; antes el formulario descontaba el stock de la sucursal elegida
(por eso mostraba 0 y daba "Existencias insuficientes").

| Elemento | Antes | Después |
|---|---|---|
| Origen del stock | Sucursal elegida (destino) | **Central** (primera sucursal activa: Sucursal Sur) |
| Validación de stock | Sobre la sucursal destino | Sobre la **central** |
| Descuento | En la sucursal destino | En la **central** |
| Aviso del formulario | "Stock disponible en la sucursal" | **"Stock disponible en la central (Sucursal Sur)"** |
| Vista previa / PDF | Solo "Sucursal destino" | Agrega **"Desde (central)"** + destino |

La sucursal seleccionada sigue siendo solo el **destino** del envío (constancia de a quién se manda).

**Archivos:** `operaciones.php`. Sin cambios en la BD ni respaldo nuevo.

**Verificación:** `php -l` sin errores; envío de 2 Paracetamol a **Sucursal Norte** (donde el stock
propio es 0) se registró correctamente descontando de la central (5 → 3) y la vista previa mostraba
"Desde (central): Sucursal Sur". Registro de prueba eliminado y stock devuelto a 5.

### 2. Permisos

- `admin` y `almacenero`: ven "Nuevo registro", "Modificar", "Eliminar" y "Eliminar seleccionados".
- Los otros 6 usuarios: ven **solo la tabla de insumos**, sin formulario ni acciones de escritura.
- `require_write_catalog()` ahora valida `is_operador()`, así que cualquier POST de escritura de
  otro usuario devuelve **403** (no solo está oculto en la interfaz).

### 3. Archivos

Modificados: `sistema.php` e `includes/security.php`. Sin cambios en la base ni respaldo nuevo.

### 4. Verificación

- `php -l` sin errores.
- HTTP: admin ve selector, formulario y acciones; `quirofano` ve la tabla pero no formulario,
  Modificar ni Eliminar; su POST de alta responde 403.
- Ingreso a insumo existente (id 1, cantidad 3): no se creó insumo nuevo, se registró `ING-...`
  y el stock pasó de 20 a 23. Datos de prueba revertidos (stock 20, sin ingresos).

### 5. Aclaraciones sobre la tabla de insumos

- Los IDs van **1, 2, 6** porque los registros de prueba de fases anteriores usaron los IDs 3, 4 y 5
  y se eliminaron. MySQL nunca reutiliza un AUTO_INCREMENT ya usado; no se perdió información.
  Se puede renumerar si se desea, con respaldo previo (no se hizo porque el dato es real del usuario).
- El **cuadrado azul al final de la tabla** era un botón oculto que el CSS hacía visible
  (`button[hidden]` se veía por `button{display:inline-flex}`). Se corrigió en `assets/css/app.css`
  con `button[hidden]{display:none!important}` y se subió la versión del CSS a `v=9` para forzar
  la recarga en el navegador.

---

## Fase 16 — Aprobadores de ajustes: solo admin y almacenero · 2026-11-26

**Objetivo:** invertir los papeles en `flujos_avanzados.php`: quien pide no aprueba.

| Usuario | Puede **solicitar** ajuste | Puede **aprobar** |
|---|---|---|
| `admin` | ❌ No | ✅ Sí |
| `almacenero` | ❌ No | ✅ Sí |
| Los otros 6 usuarios | ✅ Sí | ❌ No |

### 1. Cambios

- `require_approval()` en `includes/security.php` ahora valida `is_operador()` (antes cualquier
  usuario con sesión podía aprobar).
- `flujos_avanzados.php`:
  - Admin/almacenero **no ven** el formulario "Solicitar ajuste" y un POST de creación es rechazado.
  - Los otros 6 usuarios **sí ven** el formulario y pueden enviar ajustes.
  - El botón **"Aprobar y aplicar"** aparece solo para admin/almacenero; los solicitantes ven
    "Solo aprueban administración y almacenero".
  - Se mantiene que el aprobador no puede ser el mismo solicitante (los aprobadores no pueden pedir,
    así que siempre será otro usuario).
- Se eliminaron variables obsoletas (`$isAdmin`, `$allowedSites`) que ya no se usaban.

### 2. Archivos

`flujos_avanzados.php` e `includes/security.php`. Sin cambios en la BD ni respaldo nuevo.

### 3. Verificación

- `php -l` sin errores.
- HTTP: `quirofano` ve formulario de solicitud y **no** botón de aprobar; `admin` no ve el
  formulario, ve "Aprobar y aplicar" y su intento de crear ajuste es rechazado.
- POST de aprobación de `quirofano` sobre un ajuste de otro usuario: **403**.
- Ajuste de prueba creado por `quirofano` y eliminado después; ningún stock fue modificado.

### 4. Cómo aprobar los ajustes pendientes existentes

Los 3 pendientes actuales fueron creados por `admin` antes de este cambio, por eso ese usuario ve
"Lo solicitó usted · aprueba almacenero" y no tiene botón de aprobación. Para aceptarlos:

1. Cerrar sesión de `admin`.
2. Entrar como **`almacenero` / `alme123`**.
3. Abrir **Ajustes de inventario** y pulsar **"Aprobar y aplicar"** en cada solicitud.

Al aprobar, el sistema ajusta el stock a la cantidad física y marca el ajuste como Confirmado.
Se corrigió también un texto que mostraba asteriscos literales (`**aprobar**`) y se hizo más claro
el aviso "Lo solicitó usted · aprueba almacenero/administración".

### 5. Aprobación sin importar quién solicitó

Se quitó la regla de "aprobador distinto del solicitante": ahora **admin y almacenero ven el botón
"Aprobar y aplicar" en TODOS los ajustes pendientes**, incluidos los 3 creados por admin. Cualquiera
de los dos puede aceptarlos. Los solicitantes (los otros 6 usuarios) siguen sin ver ese botón.

**Verificación:**admin y almacenero ven 3 botones de aprobación; `quirofano` ve 0 y ve el formulario
de solicitud. Ajuste de prueba creado por `quirofano` y aprobado por `admin`: pasó a Confirmado y
ajustó el stock (1 unidad); se eliminó y el stock se devolvió a 0. `php -l` sin errores.

### 6. Formulario flotante de aprobación

- El botón directo "Aprobar y aplicar" se cambió por **"Ver solicitud"**, que abre un **modal flotante**
  tipo vista previa imprimible (igual estilo que Operaciones e inventario).
- El modal muestra: número, fecha y hora, **quién solicitó**, sucursal, **cuántos insumos** (1 por
  solicitud), categoría, código interno, insumo, existencia en sistema, conteo físico, diferencia y
  motivo/evidencia.
- Botones dentro del modal: **Imprimir** (impresión limpia, sin menú ni tarjetas), **Aprobar y aplicar**
  (POST real) y **Cancelar**. Se cierra también al hacer clic fuera del recuadro.
- Solo visible para admin/almacenero; los solicitantes ven el aviso "Solo aprueban administración
  y almacenero".

**Verificación:** `php -l` sin errores; admin ve 3 botones "Ver solicitud" y el modal con sus campos;
ya no existe el formulario directo de aprobación en la lista. Aprobación desde el modal con ajuste de
prueba: Confirmado y stock ajustado; datos de prueba eliminados.

### 7. Envío desde la central y cantidad editable

| Elemento | Antes | Después |
|---|---|---|
| Origen de los insumos al aprobar | Stock de la sucursal solicitante | **Stock de la central** (Sucursal Sur) |
| Cantidad aplicada | La diferencia calculada automáticamente | **Editable por el aprobador** en el modal (`cantidad_enviar`) |
| Stock de la sucursal | Se recalculaba por diferencia | **Recibe** la cantidad enviada desde la central |
| Observación del ajuste | Solicitante + motivo | Se agrega "Enviadas N unidades desde Sucursal Sur" |

El modal muestra ahora **"Stock en la central"** y el campo **"Cantidad a enviar desde la central"**
(prellenado con la diferencia solicitada, modificable), más el botón **"Aprobar y enviar"**.
Se agregó una función `ensureStock()` local en `flujos_avanzados.php` para crear la fila de inventario
en la sucursal si aún no existe.

**Verificación:** aprobación de prueba con 3 unidades: central 20 → 17, sucursal destino 0 → 3,
ajuste Confirmado con la nota del envío; datos y stocks de prueba revertidos. `php -l` sin errores.

---

## Fase 17 — Stock central en el catálogo y aviso de ajustes ya aprobados · 2026-11-26

**Objetivo:** que el descuento se vea en el catálogo y que un ajuste aprobado no se pueda repetir
sin explicación.

### 1. Cambios

| Elemento | Antes | Después |
|---|---|---|
| Columna del catálogo de insumos | "Stock actual" = suma de **todas** las sucursales (por eso no bajaba al enviar: el total se mantenía) | **"Stock central"** = solo el stock de la sucursal principal (Sucursal Sur) |
| Envío/aprobación | Central baja y destino sube | **Igual**: central baja y destino sube (se ve en *Existencias por sucursal*) |
| Error al aprobar dos veces | "Requiere un ajuste pendiente de aprobación." | **"Este ajuste ya fue aprobado el [fecha]. Recargue la página: solo puede aprobar los que siguen pendientes."** |
| Campo de cantidad del modal | Sin límite visible | `max` = stock disponible en la central |

### 2. Archivos

`sistema.php` y `flujos_avanzados.php`. Sin cambios en la BD ni respaldo nuevo.

### 3. Verificación

- Catálogo: `Hojas de bisturi ... 19`, `Jeringas ... 0`, `Paracetamol ... 0` (antes el total era 50).
- `Existencias por sucursal` sigue mostrando central 19, Norte 1, Corazón de Jesús 30.
- Al intentar aprobar el ajuste 1 (ya Confirmado) aparece el aviso claro con fecha; no hay cambios de stock.
- `php -l` sin errores.

---

## Fase 18 — Corrección del destino central y requerimientos aprobados · 2026-11-26

### 1. Problema corregido

El ajuste 9 tenía como **destino la propia central (Sucursal Sur)**: al descontar de la central y
volver a sumar en el mismo sitio, el stock no bajaba (seguía en 19). Se corrigió:

- `migrations/015_requerimientos_aprobados.sql` (respaldo `backup_fase18_antes_cambios.sql`):
  agrega `ajustes_inventario.cantidad_enviada`, guarda 1 y 19 en los ajustes 8 y 9 y deja el stock
  central de Hojas de bisturi en **0** (19 − 19 enviados).
- Al aprobar, si el destino **es la central**, ya no se devuelve el stock (solo se descuenta).
- El formulario de solicitud ya no permite elegir la central como destino.

### 2. Requerimientos aprobados (vista e impresión)

- Nueva página **`requerimientos_aprobados.php`**: lista **todos** los ajustes Confirmados con
  número, fecha de solicitud y aprobación, solicitante, sucursal, insumo (categoría y código),
  existencia en sistema, conteo físico, **cantidad enviada**, aprobador y observaciones.
- Botón **Imprimir** con impresión limpia (oculta menú y tarjetas).
- Accesible para **todos los usuarios**, incluido admin. Enlace tipo botón agregado en
  *Consultas rápidas* de `flujos_avanzados.php` y en los botones de `operaciones.php`.

### 3. Otros cambios

- La aprobación guarda la cantidad enviada en `cantidad_enviada` (antes solo quedaba en texto).
- Esquema `bdsabimedicjesus.sql` actualizado con la nueva columna.

### 4. Verificación

- Vista de requerimientos: 200 para admin, almacenero y quirofano; 5 filas con detalle y botón Imprimir.
- Flujo completo de prueba: ingreso de 10 a central → ajuste de otra sucursal → aprobación de 2:
  central **10 → 8**, sucursal destino **1 → 3**, ajuste Confirmado con "Enviadas 2 unidades".
  Datos y stocks de prueba revertidos.
- `php -l` sin errores en los 4 PHP modificados.

---

## Fase 19 — Vista previa de requerimientos aprobados · 2026-11-26

### 1. Error corregido

`requerimientos_aprobados.php` mostraba `Notice: Undefined index: nombre_comercial` y la fila salía
como `REUT-0001 — (Insumos Reutilizables)`. La consulta aliasaba el campo como `insumo`, así que se
corrigió a `$r['insumo']`. Ahora muestra `REUT-0001 — Hojas de bisturi (Insumos Reutilizables)`.

### 2. Cambio de presentación

| Antes | Después |
|---|---|
| Tabla de 11 columnas | **Tarjetas de previsualización**, una por requerimiento, igual estilo que la vista previa de Operaciones e inventario |
| Una sola impresión general | Botón **"Imprimir este"** por tarjeta (abre vista limpia en ventana nueva) + **"Imprimir todos"** |

Cada tarjeta muestra de forma vertical: número, fecha de solicitud y aprobación, quién solicitó,
sucursal solicitante, insumo con código y categoría, existencia en sistema, conteo físico,
**cantidad enviada desde la central**, aprobador y motivo/observaciones.

### 3. Aclaración de la aprobación

- En el formulario flotante de aprobación **solo se puede modificar la cantidad** a enviar; los demás
  datos son de solo lectura y llegan tal como los pidió el personal para su sucursal.
- El descuento se hace con la misma operación que en *Salida de insumos*:
  `UPDATE inventario_sucursal SET stock_actual=stock_actual-? WHERE id_sucursal=central ...`
  validando antes que haya existencias suficientes. La sucursal destino recibe esa cantidad.

### 4. Verificación

- `php -l` sin errores.
- HTTP con admin y con quirofano: 200, sin avisos PHP, tarjetas completas con el nombre del insumo
  y botones de impresión. Accesible para todos los usuarios.

### 5. Presentación final tipo "Salidas registradas"

A petición del usuario, la vista se dejó **igual que "Salidas registradas" de Operaciones**: una
tabla con columnas NÚMERO, FECHA, SUCURSAL DESTINO, INSUMO, CANTIDAD, SOLICITADO POR, APROBADO POR
y DETALLE, más un botón **Imprimir** por fila que abre un comprobante imprimible en ventana nueva.
El encabezado de la tarjeta dice **"Aprobaciones aprobadas"**. Se conserva el acceso para todos los
usuarios y la corrección del nombre del insumo.

**Verificación:** tabla con 5 filas y 5 botones Imprimir, sin avisos PHP, para admin, almacenero
y quirofano; `php -l` sin errores.

### 6. Ubicación final: al lado de "Aprobación de ajustes"

A petición del usuario, la tabla **no va en un botón de Consultas rápidas** sino en una **tarjeta
al lado de "Aprobación de ajustes"** dentro de `flujos_avanzados.php`, y habla de **insumos**:

- Nueva tarjeta **"Insumos aprobados"** con la misma tabla (NÚMERO, FECHA, SUCURSAL DESTINO,
  INSUMO, CANTIDAD, SOLICITADO POR, APROBADO POR, DETALLE) y botón **Imprimir** por fila.
- Visible para **todos los usuarios**, incluido admin (no depende de `$puedeAprobar`).
- Se quitó el enlace "Requerimientos aprobados" de Consultas rápidas y de los botones de
  `operaciones.php`. La página suelta `requerimientos_aprobados.php` queda sin enlaces.

**Verificación:** HTTP 200 para admin, almacenero y quirofano; tarjeta presente antes que
Consultas rápidas, con 5 filas y sus botones de impresión; sin errores PHP. `php -l` sin errores.

### 7. Eliminación de "Consultas rápidas"

Se eliminó la tarjeta **"Consultas rápidas"** de `flujos_avanzados.php` (era la única que quedaba
en el proyecto). En la página de Ajustes ahora solo están: la tarjeta de aprobación/solicitud y la
tarjeta **"Insumos aprobados"** al lado. Los accesos a Existencias, Alertas y Exportar siguen
disponibles en los botones superiores de la página.

**Verificación:** `php -l` sin errores; HTTP 200; la página ya no contiene "Consultas rápidas"
y sí contiene "Insumos aprobados".

---

## Fase 20 — Solicitudes desde el catálogo de insumos · 2026-11-26

### 1. Detección de sucursal por login

Nueva función `sucursal_del_usuario()` en `includes/security.php` (sin tabla de asignación):

| Login | Sucursal detectada |
|---|---|
| `jefe_sur`, `quirofano`, `enfermeria`, `emergencia` | Sucursal Sur |
| `jefe_norte` | Sucursal Norte |
| `jefe_corazon` | Sucursal Corazón de Jesús |
| `admin`, `almacenero` | Sucursal Sur (no solicitan) |

### 2. Botón "Solicitar" en insumos

- En `sistema.php?m=insumos` se agregó la columna **"Solicitar"** junto a **"Stock central"**,
  visible solo para los 6 usuarios que piden (no admin/almacenero).
- El botón abre un **formulario flotante** con: sucursal detectada (solo lectura), insumo de la fila,
  cantidad física y motivo; envía a `solicitar_ajuste.php`.
- Nuevo archivo **`solicitar_ajuste.php`**: valida sesión, CSRF y que no sea operador, toma la
  sucursal por login, calcula el stock en sistema y crea el ajuste en `Pendiente_Aprobacion`.
  Muestra el mensaje "Solicitud ... enviada para [sucursal]" al volver al catálogo.

### 3. Ajustes de inventario

- Para los 6 solicitantes: ya no aparece el formulario de solicitud. En su lugar hay una tarjeta
  **"Insumos en espera"** con **solo las solicitudes de esa cuenta** (número, fecha, sucursal,
  insumo, sistema, físico y estado "En espera").
- Para admin/almacenero se mantiene **"Aprobación de ajustes"** con los botones "Ver solicitud".
- La tarjeta **"Insumos aprobados"** sigue al lado y la ven todos.

### 4. Verificación

- `php -l` sin errores en los 4 PHP modificados.
- admin: no ve botón Solicitar ni modal; ve Aprobación de ajustes e Insumos aprobados.
- `quirofano`: ve Solicitar y modal en insumos; ve "Insumos en espera" (no aprobación).
- Solicitud de prueba creada desde el modal: sucursal detectada **Sucursal Sur** (id 1), usuario 7,
  pendiente y visible en su lista. Aprobada con 4 unidades: central 10 → 6. Registro, ingreso y
  stocks de prueba revertidos.

---

## Fase 21 — Insumos aprobados por sucursal y en Reportes · 2026-11-26

### 1. Filtrado por cuenta en "Insumos aprobados"

- Admin y almacenero siguen viendo **todas** las aprobaciones.
- Los jefes de sucursal y el personal ven **solo los insumos aprobados de su sucursal**
  (detectada por login con `sucursal_del_usuario()`). El texto de la tarjeta indica la sucursal.

### 2. Reporte "Insumos aprobados"

- Nueva tarjeta en `sistema.php?m=reportes`, igual a *Existencias por sucursal*:
  **"Insumos aprobados — Insumos aprobados por fecha y hora, sucursal y personal"**, con su botón
  **Descargar PDF**.
- Nuevo tipo en `exportar.php`: `?tipo=aprobados`, con columnas Fecha y hora, Número, Sucursal,
  Código, Insumo, Enviado, Solicitado por y Aprobado por; resumen de aprobaciones y unidades
  enviadas, ordenado por fecha/hora.
- El filtro de sucursal del formulario de reportes y del PDF usa la sucursal detectada para los
  usuarios que no son admin/almacenero (antes `is_admin()` devolvía true para todos y no filtraba).

### 3. Verificación

- `php -l` sin errores en los 3 PHP modificados.
- Aprobados visibles: admin **5**, `jefe_norte` **1**, `quirofano` **2** (según su sucursal).
- Tarjeta de reporte presente para los 3 usuarios; PDF `tipo=aprobados` generado para cada uno
  (2.582 / 2.227 / 2.326 bytes), con datos filtrados.

---

## Fase 22 — Reportes con vista previa, Usuarios solo admin y filtros · 2026-11-26

### 1. Reportes

- Cada tarjeta de `sistema.php?m=reportes` tiene ahora **"Vista previa"** además de "Descargar PDF".
- Nueva página **`reporte_vista.php`**: muestra en una tabla limpia los mismos datos del PDF
  (existencias, alertas, ingresos o aprobados), con botón Imprimir. La vista previa se abre en un
  modal flotante con `iframe` y respeta la sucursal seleccionada.
- Admin y almacenero pueden descargar los 4 reportes de **todas** las sucursales y personales.

### 2. Usuarios solo para admin

- Menú y acceso a `sistema.php?m=usuarios` restringidos a **`admin`** (`es_admin_login()`);
  los demás reciben 403. También se ocultó el acceso rápido "Usuarios" del panel principal.
- Nueva columna `usuarios.area` con Sucursal Sur / Norte / Corazón de Jesús / Personal, visible
  en el catálogo de usuarios.
- La etiqueta del campo `correo` ahora dice **"Usuario"** (antes "Correo electrónico").

### 3. Existencias por sucursal

- Los jefes y el personal ven **solo su sucursal** (detectada por login); admin y almacenero ven todas.
- Nuevos filtros: **categoría** (Insumos Descartables / Reutilizables), **día** y **mes** sobre
  la **fecha de ingreso** (`ingresos_insumos.fecha_ingreso`). Los mismos filtros aplican al PDF.

### 4. Salida de insumo

- Nueva opción **"Salida de insumo"** en CATÁLOGOS CLÍNICOS que apunta al formulario de
  `operaciones.php` (admin/almacenero).
- Para **Insumos Reutilizables** aparece el campo **"Estado del insumo"** con opciones
  **No devuelto / Devuelto**; se guarda en `salidas_inventario.devuelto` (NULL para descartables)
  y se muestra en la vista previa y en el comprobante imprimible.

### 5. Datos y verificación

- Scripts: `migrations/016_area_usuarios_devuelto.sql`; respaldo `backup_fase22_antes_cambios.sql`.
- Esquema actualizado con `area` y `devuelto`.
- `php -l` sin errores en 7 PHP.
- HTTP: admin ve Usuarios y Salida de insumo; `quirofano` no ve Usuarios (403) ni Salida;
  las 4 vistas de reporte responden 200 para ambos; filtros de existencias presentes.
- Salida de prueba con insumo reutilizable marcado "Devuelto": guardada con `devuelto=1` y visible
  en la vista previa. Registro, ingreso y stocks de prueba revertidos.

---

## Fase 23 — Corrección de codificación y salida para todos · 2026-11-26

### 1. Error de escritura corregido

`flujos_avanzados.php` tenía texto doblemente codificado (se veía `AprobaciÃ³n`, `Â·`, `FÃ­sico`).
Se corrigieron las secuencias (`Ã³→ó`, `Ã­→í`, `Â·→·`, `â€”→—`, etc.). El archivo quedó en UTF-8
válido y `php -l` sin errores.

### 2. Salida de insumo para todas las sucursales y personal

| Antes | Después |
|---|---|
| Solo admin/almacenero podían abrir Operaciones | **Todos los usuarios con sesión** pueden usar la Salida de insumo (jefes y los 3 personales) |
| Menú "Salida de insumo" solo para operadores | Visible para **todos** |
| Sucursal se elegía en un combo | **Sucursal detectada por login** (solo lectura): jefe_sur → Sur, jefe_norte → Norte, jefe_corazon → Corazón de Jesús, personal → Sur |
| Campo "Enviado por" | **"Sacado por"** con nombre + perfil: "Jefe de Sucursal Sur", "Personal de Quirófano", "Personal de Enfermería", "Personal de Emergencias", "Administrador (central)", "Almacenero (central)" |
| — | Para **Reutilizables**, estado "No devuelto / Devuelto" (ya implementado) |

El servidor ya no toma la sucursal del formulario: la recalcula con `sucursal_del_usuario()` por
seguridad. La vista previa, la tabla de salidas y el comprobante imprimible muestran "Sacado por"
con el perfil correspondiente.

### 3. Archivos

`operaciones.php`, `includes/security.php` (nueva `descripcion_sacado()`), `includes/ui.php`.
Sin cambios en la BD ni respaldo nuevo.

### 4. Verificación

- `php -l` sin errores y sin texto mojibake en `flujos_avanzados.php`.
- HTTP: `jefe_sur` y `quirofano` abren Operaciones (200), ven la sucursal detectada y "Sacado por"
  con su perfil; ambos ven el menú "Salida de insumo".
- Salida de prueba de `quirofano` **sin enviar el campo sucursal**: registrada con `id_sucursal=1`
  (Sur), `id_usuario_envia=7`, cantidad 2 y `devuelto=1`; vista previa con "Personal de Quirófano".
  Registro, ingreso y stock de prueba revertidos.

---

## Fase 24 — Filtro de Salidas registradas y phpMyAdmin · 2026-11-27

### 1. Salidas registradas por cuenta

| Usuario | Ve en "Salidas registradas" |
|---|---|
| `admin`, `almacenero` | **Todas** las salidas (7 registros actuales) |
| Jefes de sucursal | **Solo las de su sucursal** (detectada por login): `jefe_sur` 4, `jefe_norte` 1 |
| Personal (`quirofano`, `enfermeria`, `emergencia`) | **Solo las que él registró** (`id_usuario_envia` = su ID): `quirofano` 0 actualmente |

El filtro se aplica en la consulta SQL de `operaciones.php`, no solo en la interfaz, y la tarjeta
indica qué conjunto se está mostrando.

### 2. phpMyAdmin reparado

- El directorio `C:\laragon\etc\apps\phpmyadmin` solo tenía `vendor/` (faltaban los archivos),
  por eso `localhost/phpmyadmin` mostraba "Index of /phpmyadmin".
- Se descargó e instaló **phpMyAdmin 5.2.1 all-languages**, se creó `config.inc.php` con acceso
  `root` sin contraseña y se conservó el directorio anterior como `phpmyadmin_roto`.
- Verificado: `http://localhost/phpmyadmin/` responde **200** y carga phpMyAdmin.

### 3. Verificación

- `php -l` sin errores en `operaciones.php`.
- HTTP para 5 cuentas: admin/almacenero 7 filas, `jefe_sur` 4, `jefe_norte` 1, `quirofano` 0;
  aviso correcto en cada caso; sin errores PHP.

---

## Fase 25 — Sucursal donde se adjunta el insumo · 2026-11-27

### 1. Cambios

- El formulario **"Nuevo registro"** de insumos ya es visible para **todos los usuarios**
  (jefes y personal); antes solo admin/almacenero. `require_write_catalog()` permite escribir a
  cualquier usuario con sesión (Usuarios sigue restringido a admin).
- Nuevo campo **Sucursal** en el formulario y en la tabla del catálogo, con selector de las
  sucursales activas. Se guarda en **`insumos.id_sucursal`** (FK a sucursales).
- Si no se elige sucursal, se usa la principal (primera activa) por defecto.
- Los insumos existentes quedaron con `id_sucursal=1` (Sucursal Sur).

### 2. Datos y archivos

- Script: `migrations/017_sucursal_insumo.sql`; respaldo: `backup_fase25_antes_cambios.sql`.
- Esquema `bdsabimedicjesus.sql` actualizado; se regeneraron `bdsabimedicjesus_limpio.sql`
  (8.688 bytes) y `bdsabimedicjesus_final.sql` (47.966 bytes).
- Modificados: `sistema.php`, `includes/security.php`.

### 3. Verificación

- `php -l` sin errores.
- HTTP para admin y `quirofano`: ambos ven "Nuevo registro", el selector de Sucursal y la columna
  Sucursal en la tabla; sin errores PHP.
- Alta de prueba hecha por `quirofano` eligiendo Sucursal Corazón de Jesús: insumo guardado con
  `id_sucursal=4` y código automático `DESC-0003`. Registro, ingreso y stock de prueba eliminados.

---

## Fase 26 — Sucursal automática y formulario flotante · 2026-11-27

### 1. Cambios

- En el formulario de insumos, el campo **Sucursal** ya no es un selector: muestra el valor según
  el login (`Sucursal Sur` / `Sucursal Norte` / `Sucursal Corazón de Jesús`) o **"Personal"** si
  la cuenta es de los 3 personales. El valor se envía en un campo oculto.
- Para personal, `insumos.id_sucursal` queda en **NULL** (no se inventa una sucursal).
- El formulario **"Nuevo registro"** ya no aparece inline: hay un botón **Nuevo registro** que abre
  el formulario en un **modal flotante**, con botones Guardar y Cancelar.

### 2. Archivos

`sistema.php` (sin cambios en la BD ni respaldo nuevo).

### 3. Verificación

- `php -l` sin errores.
- HTTP: admin y jefe_sur ven "Sucursal Sur" (solo lectura); quirofano ve "Personal"; ninguno ve
  un `<select>` de sucursal; el botón y el modal están presentes para los 3.
- Alta de prueba de `quirofano` desde el modal con sucursal "Personal": insumo guardado con
  `id_sucursal=NULL` y código `DESC-0003`. Datos de prueba eliminados.

### 2. Ajustes finales del formulario

- **Admin y almacenero** (central): el "Nuevo registro" vuelve a aparecer **arriba de la tabla**,
  inline, sin modal. Su campo Sucursal muestra **"Sucursal Sur"** (la central).
- Jefes y personal siguen con el botón "Nuevo registro" que abre el **modal flotante**.
- Corregido el texto mojibake (`Â·` → `·`) y el botón Guardar duplicado (ahora uno solo).
- El selector de **Insumo** ahora se filtra por la **Categoría** elegida: solo aparecen los insumos
  de esa categoría (la opción "+ Registrar uno nuevo" siempre queda disponible).

**Verificación:** `php -l` sin errores; admin ve formulario inline, 1 Guardar y sin modal;
`quirofano` ve botón + modal, "Personal", 1 Guardar; `data-categoria` y el filtro JS presentes;
sin texto mojibake.

### 3. Etiqueta de la central

Admin y almacenero son la **sede central/principal**, así que en sus formularios el campo Sucursal
ahora muestra solo **"Central"** (antes "Sucursal Sur"), tanto en insumos como en operaciones.
El ID usado en la BD sigue siendo el de la primera sucursal activa; solo cambia la etiqueta visible.
Los jefes ven su sucursal y el personal ve "Personal". También se cambió el texto
"Stock disponible en la central (Sucursal Central)" y los mensajes de aprobación de ajustes.

**Verificación:** para admin y almacenero → "Central" en ambos formularios; `jefe_sur` → "Sur";
`quirofano` → "Personal"; `php -l` sin errores.

### 4. Personal con tipo específico

En lugar del texto genérico "Personal", el campo muestra el tipo según el login, usando
`descripcion_sacado()`: **Personal de Quirófano**, **Personal de Enfermería** o
**Personal de Emergencias**. Aplica en el formulario de insumos y en el de salidas.

**Verificación:** las 3 cuentas de personal muestran su tipo en ambos formularios; `php -l` sin errores.

### 5. Columna Sucursal de la tabla de insumos

La tabla del catálogo mostraba el nombre guardado en la BD ("Sucursal Sur") aunque el formulario
dijera "Central". Ahora, al renderizar cada fila, si `id_sucursal` es el de la central se muestra
**"Central"**; las demás sucursales conservan su nombre (p. ej. "Sucursal Norte").

**Verificación:** catálogo de admin con filas "Central" y "Sucursal Norte" según corresponda;
`php -l` sin errores.

### 6. Botones de escritura restringidos

- **Modificar / Eliminar / Eliminar seleccionados / casillas de selección** solo aparecen para
  **`admin` y `almacenero`** (39 filas con esos botones en sus cuentas).
- Jefes y personal ven **Solicitar** (39 botones) y **Nuevo registro**, pero no Modificar ni Eliminar.
- Un POST de eliminación hecho por un jefe devuelve **403** (además de estar oculto).
- La insignia **ADMINISTRADOR** en la cabecera ahora aparece solo para `admin` (antes aparecía para todos).

**Verificación:** admin y almacenero → 39 Modificar + 39 Eliminar; jefe_sur y quirofano → 0;
`php -l` sin errores.

---

## Fase 28 — Vencimiento editable al registrar un ingreso · 2026-11-27

### 1. Cambio

Al elegir un **insumo existente** en el formulario de insumos (que es donde se registra el ingreso):

- Si el insumo ya tiene `fecha_vencimiento`, aparece en la opción como `(vence dd/mm/aaaa)` y al
  seleccionarlo se marca "Tiene fecha de vencimiento" y se **rellena la fecha** en el formulario.
- La fecha se puede **modificar** antes de guardar.
- Al guardar, la fecha se registra en el `ingresos_insumos` correspondiente **y se actualiza** en
  `insumos.fecha_vencimiento`, para que el catálogo refleje el cambio.
- Si el insumo no tiene vencimiento, el campo sigue oculto y se deja sin fecha.

### 2. Archivos y verificación

`sistema.php` (sin cambios en BD ni respaldo nuevo). `php -l` sin errores; las opciones muestran
`data-vencimiento` y el texto "(vence …)"; prueba con el insumo 8 cambiando la fecha a 2027-05-15:
se guardó en el ingreso y en el insumo. Registro, stock y fecha de prueba revertidos.

---

## Fase 29 — selector de Área en Usuarios · 2026-11-27

- El campo **Área** del catálogo de usuarios (solo admin) dejó de ser texto libre: ahora es un
  **selector** con **Central**, las **sucursales activas** (Sur, Norte, Corazón de Jesús) y las
  áreas de personal (**Personal de Quirófano / Enfermería / Emergencias**).
- Script: `migrations/019_areas_usuarios.sql`; respaldo `backup_fase29_antes_cambios.sql`.
  Se ajustaron los valores guardados: admin y almacenero → **Central**; jefes → su sucursal;
  personal → su área específica.

**Verificación:** `php -l` sin errores; el formulario de alta muestra las opciones y al editar al
admin aparece **Central** seleccionada.

### 2. Ver contraseña en Usuarios

Los campos **"Contraseña inicial"** (alta) y **"Cambiar contraseña (opcional)"** (edición) ahora
tienen un botón **Mostrar / Ocultar** que cambia el input entre `password` y `text`. La función
`verClave()` se carga en todas las páginas del sistema. El login ya tenía su propio botón.

**Verificación:** `php -l` sin errores; alta y edición muestran 1 botón y la función JS; las demás
páginas cargan la función sin botones.

---

## Fase 30 — Reporte de salidas y filtros unificados · 2026-11-27

### 1. Reporte nuevo

- Tarjeta **"Salidas registradas"** en `sistema.php?m=reportes`, con PDF (`exportar.php?tipo=salidas`)
  y vista previa (`reporte_vista.php?tipo=salidas`).
- Columnas: Fecha y hora, Número, Sucursal, Código, Insumo, Cantidad, **Sacado por**, Estado del
  insumo (No aplica / No devuelto / Devuelto) y Observaciones. Incluye todas las salidas de
  sucursales y personal.

### 2. Filtros

- Día y mes se unificaron en **un solo campo "Fecha (día o mes)"** que acepta `AAAA-MM-DD` o
  `AAAA-MM` (en ingresos).
- Se agregó **"Fecha de salida"** con el mismo formato.
- Se agregaron selectores de **Sucursal** y **Usuario / personal**, además de Categoría.
- Los filtros aplican en *Existencias por sucursal*, en el PDF y en la vista previa; la vista previa
  recibe todos los filtros del formulario.

### 3. Verificación

- `php -l` sin errores en `sistema.php`, `exportar.php` y `reporte_vista.php`.
- Reportes: tarjeta de salidas y los 5 filtros presentes. Vistas y PDFs de existencias y salidas
  (5.524 / 2.877 bytes) generados sin errores.
- Existencias: 42 filas sin filtro, 21 con `fecha=2026-11`, 7 con `fecha=2026-11-27`, 5 con
  `fechasalida=2026-11` y 1 con `suc=2`. Filtros funcionando.

### 4. Calendarios en los filtros

Los campos **Fecha ingreso** y **Fecha de salida** dejaron de ser texto libre: ahora son
calendarios (`<input type="date">`) en **Existencias por sucursal** y en **Reportes**, con los
mismos filtros en ambos lugares. Cada uno tiene una casilla **"Mes"** que cambia el calendario a
`type="month"` para filtrar por mes; al marcarla/desmarcarla se ajusta el valor automáticamente.
La vista previa y el PDF reciben estos filtros igual que antes.

**Verificación:** `php -l` sin errores; ambas páginas muestran 2 calendarios, las casillas Mes y
la función `cambiarFecha()`; sin errores PHP.

### 5. Filtro de vencimiento en Alertas de stock

- El reporte **Alertas de stock** usa los mismos filtros (sucursal, usuario/personal, categoría y
  calendario), pero el campo de fecha se llama **"Fecha de vencimiento"** y filtra sobre
  `insumos.fecha_vencimiento` en vez de ingreso o salida.
- Se agregó la columna **Vencimiento** al PDF y a la vista previa de alertas.
- La descripción de la tarjeta menciona este filtro.

**Verificación:** `php -l` sin errores; Reportes muestra el calendario de vencimiento; vista previa
de alertas con columna Vencimiento; filtros por día/mes aplicados sobre `fecha_vencimiento`.

---

## Fase 31 — Filtros por columna en Alertas y Reportes arriba · 2026-11-27

### 1. Alertas de stock con filtros por columna

- **Stock crítico y bajo**: combobox por columna — Sucursal, Producto, Disponible, Mínimo y Nivel
  (Agotado / Bajo) — más botón **Filtrar** y **Descargar PDF** con exactamente lo filtrado.
- **Historial de alertas**: combobox por columna — Fecha (calendario con opción Mes), Sucursal,
  Producto, Tipo, Estado y Mensaje — más botón **Filtrar**.
- Validación de tipos: IDs solo dígitos, niveles/tipos/estados restringidos contra listas permitidas,
  fechas con formato `AAAA-MM-DD` o `AAAA-MM`.
- **Control de insumos agotados**: se muestra el total de insumos con stock 0 dentro del filtro
  actual y el nivel "Agotado" filtra `stock_actual = 0`.
- `exportar.php?tipo=alertas` acepta `suc`, `prod`, `disp`, `min` y `nivel` para generar el PDF filtrado.

### 2. Reportes arriba en todos los módulos

- Botón **Reportes** en la barra superior: `sistema.php` (todas las secciones), `operaciones.php`,
  `flujos_avanzados.php` y `requerimientos_aprobados.php`.
- Las 5 tarjetas de reportes quedan justo debajo de los filtros (se ajustó el espaciado del formulario).

### 3. Verificación

- `php -l` sin errores en 6 archivos.
- Alertas: 10 combobox, Filtrar, PDF y contador de agotados; sin avisos PHP.
- PDF de alertas: 2.403 bytes sin filtro, 2.329 con `nivel=Agotado`, 2.136 con `nivel=Bajo`
  y con `suc=2`; enlace Reportes presente en las 4 páginas revisadas.
- Se corrigió un aviso `Undefined index` en la validación de `nivel` (variable intermedia).

---

## Fase 32 — Encabezado de PDF, movimiento por sucursal y cierre de sesión · 2026-11-27

### 1. Encabezado de impresión

Todos los PDF (`exportar.php`) y la vista previa (`reporte_vista.php`) ahora muestran:

- Logo SABIMEDIC (`assets/img/logo-home.png`; el `logo.png` era JPEG con extensión PNG y FPDF lo rechazaba).
- **SABIMEDIC JESUS / Nri:01 95747234 / TEL:52-32210 CEL:75573730 / ORURO - BOLIVIA**.
- Línea **"Reportado por: [nombre] · [área]"** según el inicio de sesión (`$_SESSION['area']`,
  con consulta de respaldo a `usuarios.area`).
- Título del reporte y fecha de generación centrados.

### 2. Reportes en PDF

- Se agregó el botón **Filtrar** (antes no existía): recarga `?m=reportes` con los filtros y los
  deja preseleccionados (sucursal, usuario, categoría, fechas).
- Los filtros siguen arriba y las 5 tarjetas justo debajo; las fechas son calendarios con opción Mes.

### 3. Movimiento por sucursal

`operaciones.php` incluye una tarjeta **"Movimiento por sucursal"** con ingresado, utilizado/salido
y stock actual de cada insumo en cada sucursal (movimiento completo por sede).

### 4. Diálogo al cerrar sesión

Al pulsar **Cerrar sesión** aparece un modal: "Cerrar sesión", mensaje con el **nombre y el área**
del usuario, "Cierre automático por inactividad: 15 min" y botones **Cancelar** / **Cerrar sesión**.
Aplica en `sistema.php` y en todas las páginas que usan `ui_header()`.

### 5. Verificación

- `php -l` sin errores en 7 archivos.
- Modal presente con datos del usuario en las 5 páginas revisadas.
- PDF generado con logo (113 KB) y sin errores FPDF; vista previa con el mismo encabezado.
- Botón Filtrar y tarjeta de movimiento presentes; sin avisos PHP.

---

## Fase 33 — Subpágina CU12 y ajustes de encabezado · 2026-11-27

### 1. Subpágina nueva

`caso_uso_cu12_devolucion.html`: caso de uso **CU12 Registrar devolución (HU23)**, actor
**Almacenero**, con maqueta del formulario (N.°, Fecha, Devolución de XXX, Proveedor,
Cantidad devuelta, Observaciones; botones Confirmar devolución / Cancelar), descripción, criterios
de aceptación (solo salidas registradas, no devolver dos veces, el stock aumenta), elaborado por
Desarrollador, responsable SCRUM Master, versión 1.0 y nota "Elaboración propia".
Enlaces agregados en `NOTAS.html` y `NOTAS.md`.

### 2. Encabezado de impresión

- **Nri → NIT** (`NIT:01 95747234`) en el PDF y en la vista previa.
- Más espacio entre el encabezado y el título del reporte (margen superior 52 → 66 mm).

### 3. Reportes en PDF

Se agregó `window.scrollTo(0,0)` al cargar `?m=reportes` para que la sección de filtros y las
tarjetas queden visibles arriba y no aparezca el bloque al final de la página.

### 4. Verificación

- `php -l` sin errores; subpágina y `NOTAS.html` responden 200.
- Vista previa con "NIT:01 95747234" y "Reportado por"; sin "Nri".
- PDF válido con logo (113 KB).

---

## Fase 34 — Módulo Devoluciones (CU12) · 2026-11-27

El caso de uso solo existía como documento; ahora está implementado en el sistema.

- Nueva página **`devoluciones.php`** con **"Registrar devolución"**:
  - Tabla de salidas pendientes con N.°, fecha, sucursal, insumo, cantidad, enviado por y botón **Devolver**
    (cantidad devuelta y observaciones por fila).
  - Tabla de **Devoluciones registradas**.
  - Cumple los criterios: solo salidas ya registradas, una salida no se devuelve dos veces y el stock
    de la sucursal aumenta en la cantidad devuelta.
- Menú lateral: opción **Devoluciones** en FARMACÍA E INSUMOS (solo admin/almacenero) y enlace en
  la barra de Operaciones.
- BD (`migrations/020_devoluciones.sql`, respaldo `backup_fase34_antes_cambios.sql`): columnas
  `devuelta`, `cantidad_devuelta`, `fecha_devolucion`, `id_usuario_devuelve` y
  `observaciones_devolucion` en `salidas_inventario`.

**Verificación:** `php -l` sin errores; menú y página visibles para admin; devolución de prueba
por almacenero: stock 0 → 10, registro guardado; segundo intento rechazado con "ya fue devuelta".
Registro y stock de prueba revertidos.

### 2. Filtros y PDF exclusivo de Devoluciones

- Filtros por columna en `devoluciones.php`: **Sucursal**, **Insumo**, **Área** y **Fecha de devolución**
  (calendario con opción Mes), más botón **Filtrar**.
- Botón adicional **Descargar PDF**, que solo existe en este módulo: genera
  `exportar.php?tipo=devoluciones` con los filtros aplicados.
- Los valores se validan (IDs dígitos, área contra lista de áreas, fecha `AAAA-MM-DD`/`AAAA-MM`).
- Se agregó el tipo `devoluciones` en `exportar.php` y `reporte_vista.php` con columnas:
  Fecha devolución, Número salida, Sucursal, Código, Insumo, Devuelto, Área, Registrado por y
  Observaciones; no se agregó tarjeta en Reportes (el botón es exclusivo del módulo).

**Verificación:** `php -l` sin errores; página con 3 combobox, calendario, Filtrar y Descargar PDF;
PDF de devoluciones generado sin errores.

---

## Fase 35 — Encabezado corporativo en todos los reportes y recibos · 2026-11-27

Se aplicó el diseño de la imagen (logo a la izquierda, **SABIMEDIC JESUS** en azul a la derecha,
datos con viñetas, barra de colores y título centrado con *Generado* / *Reportado por*) a:

- **PDF (`exportar.php`)**: nuevo `Header()` con logo 27 mm, razón social alineada a la derecha,
  `NIT: 01 95747234`, `TEL: 52-32210 · CEL: 75573730`, `ORURO - BOLIVIA`, barra de 4 colores y
  título del reporte centrado en gris oscuro. Aplica a los 6 tipos de reporte.
- **Vista previa (`reporte_vista.php`)**: mismo diseño en HTML imprimible; el título de cada reporte
  (p. ej. *Devoluciones registradas*) aparece centrado con la misma jerarquía.
- **Recibos imprimibles**: nuevo archivo compartido `assets/js/recibo.js` (`reciboCabecera`) usado por
  los comprobantes de `operaciones.php` (salida de insumos), `flujos_avanzados.php` (insumos aprobados)
  y `requerimientos_aprobados.php` (aprobación de ajuste). Cada recibo muestra su propio título con
  el mismo estilo, fecha de generación y *Reportado por: nombre · área* de la sesión.

**Verificación:** `php -l` sin errores en 5 archivos; `node --check` de `recibo.js` correcto;
vista previa capturada en navegador con el diseño aplicado; PDF válido (109 KB) sin errores FPDF;
páginas de recibos con el script compartido y sin avisos PHP.

---

## Fase 27 — Carga de insumos desde julio · 2026-11-27

### 1. Datos generados

Script: `migrations/018_datos_insumos_julio.php` (aleatorio con semilla fija 20260701).
Respaldo previo: `backup_fase27_antes_cambios.sql`.

| Concepto | Antes | Después |
|---|---|---|
| Insumos | 9 | **39** (30 nuevos: 20 Descartables + 10 Reutilizables) |
| Ingresos | 8 | **104** (96 nuevos) |
| Rango de fechas de ingreso | — | **2026-07-03 a 2026-11-27** |
| Insumos con stock | 9 | **39** |

Cada insumo nuevo tiene entre 2 y 4 ingresos con cantidades aleatorias (10–100), proveedor y
usuario aleatorios, y observación "Carga desde julio 2026". Se generaron códigos consecutivos
`DESC-0007...` y `REUT-0004...` y stock en la central. Algunos insumos tienen fecha de vencimiento.

### 2. Verificación

- Catálogo de insumos: 39 filas, sin errores PHP.
- Reporte de ingresos: tarjeta presente y PDF generado (15.189 bytes) con los ingresos de julio
  a noviembre.
- Se regeneraron `bdsabimedicjesus_limpio.sql` y `bdsabimedicjesus_final.sql` (65.998 bytes).
