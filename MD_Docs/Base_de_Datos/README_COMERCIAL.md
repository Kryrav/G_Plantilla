# Integración de caja, ventas, pedidos e inventario

El esquema comercial de Dani se integra con las cuentas internas, la sucursal activa, las gestiones y el kardex de NaraServices. Las seis migraciones de origen conservan sus nombres y se completan con dos migraciones nuevas. Las correcciones también se aplican cuando una instalación ya registró las seis primeras migraciones.

| Área | Comportamiento disponible |
| --- | --- |
| Configuración inicial | `CatalogosComercialesSeeder` agrega los estados de sistema y las formas base de pago por institución. La carga puede repetirse y conserva cambios administrativos. Las dos variantes visuales y los permisos iniciales de consulta de las maquetas se conservan. |
| Turno y caja | El turno se asigna en la sucursal activa. Un usuario operativo abre una caja en una terminal activa de esa sucursal con su asignación del día local. El sistema calcula el efectivo esperado desde los movimientos y pide un motivo si el efectivo declarado difiere. |
| Venta de mostrador | El servidor verifica presentación y precios, calcula los importes con decimales y usa la gestión vigente. Guarda folio, detalle, pagos, caja, salidas FEFO, origen del kardex y auditoría en una transacción. Una venta solo pasa a pagada cuando esos registros concilian. Repetir la misma solicitud devuelve el folio original. |
| Reservas de pedidos internos | Confirmar un pedido existente separa existencias por lote sin alterar el saldo físico. El POS excluye las reservas activas. Al cancelar un pedido sin abonos pendientes o cobrados se liberan sus reservas. El vencimiento se evalúa en hora de sucursal y la asignación FEFO descarta lotes que vencen antes que la reserva. |
| Devoluciones | El esquema exige el pago y el documento de origen, controla el contexto de producto y lote, relaciona la autorización institucional y limita cantidades e importes acumulados. El reintegro de stock tiene un origen único en el kardex. |

## Operación desde el panel

| Módulo | Entrada | Flujo |
| --- | --- | --- |
| Punto de venta | /operacion-comercial#pos | Consulta nombre o escanea el código, comprueba el saldo vendible, elige presentación o unidad base, confirma total y cobra con una caja abierta. La venta guarda el comprobante interno, disponible para reimpresión en Ventas y comprobantes. |
| Pedidos anticipados | /pedidos | Registra el pedido para mostrador o identifica al cliente por CI, indica fecha de recojo y agrega renglones. Confirma la reserva hasta una fecha que cubra ese recojo. Puedes marcarlo listo y cobrar al entregarlo. La entrega consume exactamente sus lotes reservados y genera una venta vinculada. La cancelación de un pedido sin pago libera sus reservas. |
| Caja | /caja | Abre la sesión, registra ingresos o egresos de efectivo con concepto, consulta el saldo esperado y cierra con el efectivo contado. Las diferencias conservan la explicación y se pueden consultar en el historial. |
| Reportes comerciales | /reportes-comerciales | Consulta ventas cobradas, saldo actual, kardex por periodo y sesiones de caja. Las consultas aplican la sucursal activa y el alcance de lectura del módulo de origen. |

La migración de Pedidos y Reportes crea sus capacidades y entradas de navegación. Copia los permisos iniciales de Operación comercial para conservar el acceso de instalaciones existentes. Los cambios posteriores se administran por separado. La entrega de pedidos requiere actualizar Pedidos y permiso de escritura para cobrar en Operación comercial.

Los empaques se venden completos. Los productos pesados o medidos permiten cantidades decimales en su unidad base. El POS protege los reintentos de cobro, y los movimientos manuales de caja conservan su clave para evitar registros duplicados.

El cobro al recoger cubre el total del pedido y se registra en una caja abierta. Para proteger la conciliación, los pedidos con abonos anteriores requieren resolver esos abonos antes de aplicar este flujo. El comprobante es interno. El perfil del proyecto deja la facturación electrónica y las pasarelas automáticas fuera del alcance comercial de esta entrega.

## Aplicar en una instalación existente

1. Crear un respaldo MySQL y comprobar que se restaura en otra base. Registrar la versión de las migraciones y la base de destino antes de aplicar.
2. Desde `APP`, ejecutar `php artisan migrate` para agregar el esquema y sus controles. Si se encuentra una fila incompatible, la migración de integridad indica la tabla para conciliar. Restaurar el respaldo si se necesita revertir una aplicación parcial.
3. Ejecutar `php artisan db:seed --class=CatalogosComercialesSeeder`. En una instalación nueva, `DatabaseSeeder` ya invoca esta carga.
4. Revisar en `php artisan migrate:status` que las migraciones comerciales figuren como `Ran`. Verificar los usuarios, la configuración, los permisos existentes y el saldo de inventario.

## Rutas operativas

Las rutas son internas, usan sesión y CSRF de Laravel, y verifican el rol y la sucursal activa. **Operación comercial** se entrega con permiso de consulta. La apertura, venta y reserva requieren el permiso de escritura `w`. El cierre y la cancelación del pedido requieren `u`. Programar turnos para usuarios requiere `u` de alcance global, más pertenencia del responsable y del cajero a la sucursal. El panel operativo usa estas rutas junto con las entradas de Caja, Pedidos y reportes. Las URLs de reserva y cancelación requieren el permiso independiente de Pedidos.

| Ruta POST | Campos principales | Resultado |
| --- | --- | --- |
| `/operacion-comercial/pos/turnos` | `id_usuario`, `codigo`, `nombre`, `hora_inicio`, `hora_fin`, `fecha` | Identificadores de turno y asignación. |
| `/operacion-comercial/pos/cajas` | `id_turno_asignacion`, `id_terminal`, `monto_inicial` | Caja abierta del responsable en su sucursal. |
| `/operacion-comercial/pos/ventas` | `clave`, `id_sesion`, `id_cliente` opcional, `lineas` y `pagos` | Folio y total de la venta pagada. Cada línea acepta `id_producto`, `id_presentacion` opcional y `cantidad`. Cada pago lleva `id_forma_pago`, `monto` y `recibido` opcional. |
| `/operacion-comercial/pos/cajas/{sesion}/cierre` | `monto_final_declarado` y `motivo` cuando hay diferencia | Cierre con efectivo esperado y diferencia. |
| `/operacion-comercial/pedidos/{pedido}/reserva` | `vence_en` en formato `Y-m-d H:i:s` de la sucursal | Confirma un pedido interno existente y reserva por lote. |
| `/operacion-comercial/pedidos/{pedido}/cancelacion` | Identificador del pedido en la ruta | Cancela y libera reservas cuando el pedido no tiene ventas ni pagos por resolver. |

La clave de venta se conserva al reintentar una solicitud. Una clave ya registrada con datos distintos devuelve conflicto. El saldo se actualiza desde el kardex, y los documentos aplicados no se eliminan. Para tratar una devolución parcial, el reintegro se documenta contra la cantidad vendida del lote y se registra como ajuste de entrada cuando corresponda. El reverso exacto del kardex conserva las reglas vigentes para compensar el movimiento completo.

[Informe previo de Dani](INFORME_MIGRACIONES_DEV_DANI.md) · [Integridad de inventario](README_INVENTARIO.md)
