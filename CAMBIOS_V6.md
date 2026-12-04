# SABIMEDIC JESUS · Versión 8 · Cambios (incluye las versiones 6 y 7)

## Protegido sin cambios
- Pantalla de inicio de sesión y su lógica (bloque de login de `sistema.php`, `assets/css/login.css`).
- `config/`, `bdsabimedicjesus.sql` (22 tablas), `instalar.php`, usuarios, contraseñas y hashes.
- `legacy/`, `docs/`, `tests/`.

## Seguridad y permisos
- Consulta ya no puede abrir Operaciones ni Consumo y ajustes (antes sí podía, aunque no escribiera por la interfaz).
- Consulta puede leer el Historial de entradas (HU10).
- Almacén y Consulta solo ven y operan las sedes asignadas en Existencias, Alertas, Historial, Reporte de consumo, Exportar CSV y en los formularios.
- El menú lateral muestra solo las opciones que el rol puede usar.
- Solo el administrador ve y aprueba ajustes; nadie aprueba su propio ajuste.
- El quirófano de una cirugía debe pertenecer a la sede indicada (validado en el servidor y filtrado en el formulario).
- Conteo físico negativo rechazado.

## Funcionalidad corregida
- Exportar CSV (`exportar.php`) daba error 500; ahora genera el archivo con encabezados siempre.
- En Existencias se eliminó un `{?>` que aparecía como texto en la página.
- Historial y Reporte de consumo conservan el filtro de sede seleccionado.
- Historial y Reporte sin código de formato antiguo (columna `detalle` inexistente).
- Sesiones y accesos: se eliminó el cierre prematuro a los 5 minutos que vaciaba "Conectados ahora". El cierre por inactividad (15 minutos) sigue igual.
- Consumo quirúrgico: la fecha de cirugía se normaliza y se guarda correctamente.

## Diseño
- Hoja de estilos nueva y coherente (`assets/css/app.css`), sin capas de parches.
- Etiquetas en español en formularios y tablas de catálogos (sin nombres técnicos de columnas).
- Catálogos muestran el nombre de la categoría, sede o rol en lugar del número interno.
- Buscador en cada catálogo; encabezados ordenables.
- Estados con texto y color (Normal / Stock bajo / Crítico), no solo color.
- Menú móvil con botón accesible y cabecera ajustada a pantallas pequeñas.
- Impresión limpia de reportes.

## Versión 7
- Iconos dibujados en SVG dentro del sistema. Antes algunos símbolos Unicode aparecían como cuadros vacíos en equipos sin esa fuente.
- Nuevo archivo `datos_ejemplo.sql` con sedes, quirófanos, categorías, productos, proveedores, existencias, recepciones, consumos y un ajuste aprobado. No crea usuarios ni cambia tablas, y puede ejecutarse dos veces sin duplicar datos.
  Importar con: `mysql -u root --default-character-set=utf8mb4 < datos_ejemplo.sql` (en phpMyAdmin no hace falta nada especial).

## Versión 8
- Reportes en PDF (antes CSV): Existencias, Alertas de stock, Historial de entradas y Reporte de consumo. Se generan con FPDF (copia dentro de `includes/fpdf/`). Respetan rol, sedes asignadas y filtros de sede y fechas.
- Botones "Descargar PDF" en Historial de entradas y Reporte de consumo.
- Menú: "Asignación de roles", "Asignación de sedes" y "Permisos por rol" (solo administrador). Antes solo se llegaba escribiendo la dirección a mano.
- Archivo `BLOC_DE_NOTAS_FUNCIONES.txt` con la descripción de todas las funciones.

## Requisitos
- PHP 8.1 o superior con las extensiones `pdo_mysql` y `mbstring` (en Laragon vienen activas normalmente).
- MySQL 8.0.16 o superior.

## Verificación realizada
- Pruebas automáticas de todas las pantallas con los roles Administrador, Almacén y Consulta (ningún error 500 ni de SQL; accesos denegados según rol).
- Operaciones de escritura: recepción, salida, consumo, ajuste con aprobación independiente, autoaprobación rechazada, consumo quirúrgico con quirófano de otra sede rechazado, alta/modificación/baja en catálogos.
- Pruebas hechas en una copia de la base con datos de ensayo, no en la base real.

## Pendiente antes de uso clínico real
- Probar en el equipo de la clínica con la base real (hacer respaldo antes).
- Revisar los casos de `tests/validacion_aceptacion.sql` con datos de ensayo.
