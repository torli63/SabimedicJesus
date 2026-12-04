# Lectura de migración

## Esquema actual (`bdsabimedicjesus.sql`)
MySQL 8.0.16+. Incluye sedes, quirófanos, usuarios/roles/permisos, catálogo,
inventario por sede, entradas, consumos quirúrgicos, ajustes,
alertas de stock, auditoría y registro de sesiones. También incluye la vista
`vw_existencias_sucursal`.

## Cambios de esta versión
Se eliminaron las tablas y funcionalidades de **lotes, transacciones de
inventario, solicitudes (insumos y reposición), traslados, devoluciones, descartes y kits
quirúrgicos**, junto con las columnas dependientes (`id_lote`, `id_transaccion`)
y las vistas de lotes y movimientos.

Se agregó `sesiones_usuario` para registrar ingresos, salidas y duración de las
sesiones. La vista de administrador está en `sistema.php?m=sesiones`.

## Advertencia
`bdsabimedicjesus.sql` es un script de reconstrucción: elimina y vuelve a crear las
tablas. No lo ejecute sobre una base con datos sin respaldo previo.
En esta instalación se aplicaron los cambios de forma incremental para conservar
los usuarios y el inventario existente; el respaldo quedó en
`C:\laragon\Control_2_done_backup_*`.
