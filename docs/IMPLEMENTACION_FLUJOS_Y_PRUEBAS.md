# Flujos implementados y pruebas

## Flujos vigentes
- **Recepción física**: registra entrada y detalle (producto, cantidad, costo) y
  suma existencias. Rechaza productos inactivos y cantidades no positivas.
- **Salida / consumo**: validan stock con bloqueo de filas, descuentan
  existencias y registran auditoría. No se permiten existencias negativas.
- **Ajustes**: conteo físico registrado como pendiente; solo un usuario distinto
  al solicitante puede aprobarlo y aplicar la diferencia al stock.
- **Consumo quirúrgico**: sede, quirófano, código/fecha de cirugía, responsable
  clínico, producto y cantidad; descuenta stock y guarda detalle.
- **Alertas**: se generan por stock bajo/crítico (ya no por vencimientos).
- **Sesiones**: inicio/cierre registrados; vista de administrador con conectados
  ahora, tiempo transcurrido e historial con duración e IP.

## No incluidos en esta versión
Solicitudes de insumos y de reposición, traslados, devoluciones, kits quirúrgicos,
lotes/vencimientos, transacciones de inventario y movimientos con trazabilidad.

## Pruebas
`tests/validacion_aceptacion.sql` contiene verificaciones de integridad.
Ejecutar después de pruebas de recepción, salida, consumo y ajuste.

Casos a validar con datos ficticios:
- Salida superior al stock (debe fallar).
- Ajuste aprobado por el mismo usuario (debe fallar) y por otro usuario (debe aplicarse).
- Usuario de Consulta intentando modificar (debe ser bloqueado).
- Usuario sin sede asignada operando en otra sede (debe ser bloqueado).
- Cierre de sesión y consulta de la duración en *Sesiones y accesos*.
