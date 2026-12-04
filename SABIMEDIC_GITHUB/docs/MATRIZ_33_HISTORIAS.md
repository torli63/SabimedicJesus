# Matriz de cobertura y aceptación — 33 historias

La lista resume el backlog original. En esta versión simplificada varias historias
quedan **fuera de alcance** (tablas y pantallas eliminadas).

| HU | Área | Estado actual |
|---|---|---|
| 001 | Inicio de sesión | `sistema.php`; hash, usuario activo y registro de sesión |
| 002 | Usuarios | módulo Usuarios |
| 003 | Roles/permisos | módulos Roles, Asignación de roles, Permisos por rol |
| 004 | Sedes | módulo Sedes |
| 005 | Quirófanos | módulo Quirófanos |
| 006 | Operaciones por sede | filtros por sede y `usuarios_sucursales` |
| 007 | Categorías | módulo Categorías |
| 008 | Productos | módulo Productos |
| 009 | Catálogo | listado de Productos |
| 010 | Existencias | `sistema.php?m=inventario` |
| 011 | Lotes/vencimientos | **Fuera de alcance** |
| 012 | Stock mínimo | campo de stock mínimo y alertas |
| 013 | Entrada | `operaciones.php`, recepción física |
| 014 | Validación recepción | producto activo y cantidad positiva |
| 015 | Historial entradas | `entradas_inventario` y `detalle_entrada` |
| 016 | Solicitud de insumos | **Fuera de alcance** |
| 017 | Preparación/despacho | **Fuera de alcance** |
| 018 | Consumo quirúrgico | `flujos_avanzados.php` (sin lote ni transacción) |
| 019 | Solicitud traslado | **Fuera de alcance** |
| 020 | Despacho traslado | **Fuera de alcance** |
| 021 | Recepción traslado | **Fuera de alcance** |
| 022 | Devolución | **Fuera de alcance** |
| 023 | Descartes | **Fuera de alcance** |
| 024 | Ajustes | conteo y aprobación por otro usuario |
| 025 | Kits | **Fuera de alcance** |
| 026 | Preparar/despachar kit | **Fuera de alcance** |
| 027 | Diferencias kit | **Fuera de alcance** |
| 028 | Reporte existencias | `sistema.php?m=inventario` y CSV |
| 029 | Trazabilidad | **Fuera de alcance** (sin transacciones); auditoría disponible |
| 030 | Consumo/indicadores | registros de consumo; validar con datos de ensayo |
| 031 | Stock crítico | generación de alertas activas |
| 032 | Vencimientos | **Fuera de alcance** |
| 033 | Reposición | **Fuera de alcance** |

## Nuevo
- **Sesiones y accesos**: `sistema.php?m=sesiones`, solo administrador; inicio, fin,
  duración e IP de cada ingreso.

## Pruebas obligatorias antes de uso real
Ejecutar `tests/validacion_aceptacion.sql` después de simular cada flujo con datos
ficticios. `php -l` valida sintaxis PHP y las páginas fueron probadas contra MySQL real.
