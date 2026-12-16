# Revisión previa de las migraciones de inventario

El esquema de catálogo, abastecimiento e inventario incorpora restricciones para relacionar productos, presentaciones, sucursales y cuentas. También incluye existencias por lote, vencimientos, mermas y un kardex que actualiza los saldos dentro de la misma transacción.

## Migraciones revisadas

- `migrations/2026_12_07_120000_create_inventory_catalog.php`, que crea categorías, productos, presentaciones y stock por sucursal.
- `migrations/2026_12_07_120100_create_supply_management.php`, que crea proveedores, entradas, detalles y movimientos de inventario.
- `migrations/2026_12_08_130000_reforzar_relaciones_de_inventario.php`, que vincula a los responsables con `usuario_interno`, completa el origen del movimiento en instalaciones anteriores y exige coincidencia de producto, presentación y sucursal.
- `migrations/2026_12_08_130100_registrar_lotes_y_mermas.php`, que incorpora lotes, documentos de merma y sus detalles, reconstruye saldos de un historial conciliado y agrega el indicador de publicación web.
- `migrations/2026_12_08_130200_proteger_kardex_y_existencias.php`, que valida las cantidades, impide duplicar recepciones y reversos, y actualiza el saldo de lote y el stock por sucursal al registrar el movimiento.

## Reglas del esquema actual

| Operación | Regla |
|---|---|
| Recepción | El renglón identifica la sucursal de la cabecera y una presentación del mismo producto. Se crea un lote con ese origen por cada renglón. Si una recepción llega en varios lotes, se registra un renglón por lote. |
| Entrada al stock | El lote nuevo empieza en cero. El movimiento `entrada` se registra una vez por renglón y por la cantidad total en unidades base. El código y la fecha de vencimiento son obligatorios cuando el producto lo requiere. |
| Disponibilidad | `stock_actual` muestra el saldo físico agregado. Para obtener el saldo vendible, filtrar lotes con saldo positivo, habilitados y vigentes según la fecha local de la sucursal. El índice de lotes permite ordenarlos por vencimiento para FEFO. |
| Salida | El movimiento identifica el lote, producto, sucursal y cuenta responsable. La salida se valida contra la fecha del movimiento, que debe registrarse en la hora local de la sucursal. Un lote es válido durante su fecha de vencimiento. |
| Merma | El detalle conserva la causa, la cantidad y el costo del lote. Un ajuste de salida vinculado requiere un documento confirmado y se admite una sola vez por detalle. |
| Reversión | El kardex conserva el movimiento original. La reversión debe compensar su cantidad en el mismo lote. Para anular una recepción o merma aplicada, primero se registran las reversiones correspondientes. |

El código de aplicación debe crear el documento, los detalles, los lotes y sus movimientos en una transacción. Las cantidades de lote y stock se corrigen mediante el kardex. Los módulos futuros definirán reservas, políticas de aprobación y la selección automática FEFO en los flujos de venta.

## Actualización de una instalación existente

Aplicar desde `APP` después de restaurar una copia del respaldo y comprobar que se conservan las cuentas, sucursales y parámetros. [Procedimiento del proyecto](../Instalacion/README_LARAVEL.md#aplicar-migraciones-en-una-instalación-existente)

1. Ejecutar `php artisan migrate:status` y confirmar la base de destino.
2. Ejecutar `php artisan migrate`. En una instalación de Dani, las migraciones nuevas se encargan de completar la columna de origen y las relaciones pendientes.
3. Si se detectan movimientos sin origen identificable, saldos negativos o diferencias entre stock y kardex, conciliar el historial con los documentos de respaldo. Una salida sin renglón asociado se puede migrar a una apertura por producto y sucursal cuando ese contexto tiene un historial sin lotes y el saldo cuadra.
4. Confirmar que las migraciones figuran como `Ran`. Validar una recepción, una salida, una merma y sus reversiones en una base de prueba. Para volver al esquema anterior con sus datos, usar el respaldo tomado antes de actualizar.

## Observaciones iniciales del modelo de Dani

| Área | Observación | Qué analizar antes de implementar | Riesgo si no se resuelve |
|---|---|---|---|
| Relación producto–presentación | El detalle de entrada guarda `id_producto` e `id_producto_presentacion`, pero las llaves foráneas no garantizan que esa presentación pertenezca al producto indicado. | Definir una restricción compuesta o derivar el producto desde la presentación. | Registrar una compra donde producto y presentación no coincidan. |
| Conversión de unidades | La presentación tiene unidades por empaque y el detalle vuelve a guardar `unidades_por_paquete`. | Precisar si se conserva una copia histórica de la conversión al momento de comprar y cómo se validan cantidades y redondeos. | Diferencias entre unidades recibidas y unidades ingresadas al stock. |
| Anulación de entradas | La entrada puede marcarse como anulada, pero no se define cómo revertir sus movimientos y el saldo. | Establecer el flujo de anulación, su autorización, el movimiento de reversión y la conservación de los detalles y movimientos originales. | Stock y kardex inconsistentes tras anular una entrada. |
| Borrado de registros | Los detalles se eliminan en cascada al borrar la entrada. | Determinar qué registros serán permanentes y restringir el borrado cuando exista impacto en el inventario. | Pérdida de historial de compras y trazabilidad. |
| Saldo y kardex | `stock_actual` y `movimiento_inventario` son tablas independientes. | Definir cómo se actualizarán juntos en una transacción y cómo se evitarán saldos negativos o movimientos duplicados. | El saldo disponible puede diferir del historial de movimientos. |
| Referencia del movimiento | El movimiento tiene una referencia textual opcional, sin vínculo directo y verificable a la entrada o su detalle. | Definir claves foráneas o referencias que permitan identificar el origen y las reversiones de cada movimiento. | Dificultad para rastrear, conciliar o revertir movimientos. |
| Costos y precios | `producto.precio_compra` convive con el costo guardado en cada detalle de entrada. | Decidir si el producto guarda último costo, costo promedio u otro valor, y preservar el costo histórico de cada compra. | Reportes de costos ambiguos o históricos inexactos. |
| Proveedor preferente | El producto apunta a un proveedor preferente y la FK se agrega en una migración posterior. | Confirmar que la relación opcional sea necesaria para la primera fase y probar el orden de migración y su reversión. | Fallos al migrar o revertir parcialmente el esquema. |
| Presentaciones en ventas | La propuesta agrega presentaciones, pero aún no define cómo se conservarán en futuras líneas de venta. | Acordar cómo una venta guardará presentación, cantidad, precio y conversión vigentes al momento de la transacción. | Ventas históricas alteradas por cambios posteriores en el catálogo. |
| Lotes y vencimientos | El detalle de entrada incluye lote y vencimiento, pero el saldo actual se agrupa solo por producto y sucursal. | Decidir si se controlará inventario por lote y vencimiento desde el inicio. | Imposibilidad de conocer o descontar existencias por lote. |
| Precios por presentación | Las presentaciones admiten precio, modo, umbral y descuento, pero faltan reglas funcionales precisas. | Documentar cálculo de precio automático, independiente y por volumen, incluidos límites y redondeos. | Precios incorrectos o distintos entre módulos. |
| Unidades y decimales | Cantidades y conversiones usan hasta tres decimales, mientras que costos unitarios usan seis. | Validar unidades del catálogo, cantidades fraccionarias admitidas y precisión de las operaciones. | Errores acumulados de redondeo. |
| Importes | Los límites de precisión son distintos entre cantidades, costos y totales. | Calcular máximos esperados para compra, subtotal y total, y fijar reglas de cálculo. | Desbordamiento o diferencias entre subtotales y totales. |
| Restricciones `CHECK` | Las validaciones de precio, descuento y stock se agregan solo en MySQL. | Acordar los motores soportados y complementar con validación de aplicación y pruebas compatibles. | Comportamientos distintos entre desarrollo, pruebas y producción. |
| Migración y reversión | La segunda migración altera la tabla `producto` creada por la primera. | Probar migración limpia, rollback por pasos y recuperación desde una base que ya tenga datos. | Fallos al desplegar o dejar el esquema a medio revertir. |
| Nombres e índices | Se mezclan nombres específicos como `id_categoria` con una presentación cuyo PK es `id`. También hay índices y valores únicos globales. | Aplicar las convenciones del proyecto y decidir si nombres, códigos de barras y categorías serán globales o por institución. | Consultas y mantenimiento menos consistentes o restricciones demasiado amplias. |
| Soft deletes y unicidad | Categorías, productos y proveedores tienen borrado lógico junto a campos únicos. | Definir si un nombre, código o RUC podrá reutilizarse tras un borrado lógico. | Registros nuevos bloqueados o duplicados lógicos. |
| Rol de `id_persona` | Entradas y movimientos se relacionan con `persona`. | Confirmar que el identificador representa la cuenta interna responsable según el modelo actual y nombrar la relación con claridad. | Confundir persona, cliente, empleado y usuario interno en auditoría. |
| Sucursal y alcance | El stock, las entradas y los movimientos se relacionan con sucursales. | Definir cómo se validará que el usuario tenga acceso a la sucursal indicada en cada operación. | Operaciones fuera del alcance permitido al usuario. |
| Integridad y concurrencia | La estructura no define cómo atender dos operaciones simultáneas sobre el mismo producto y sucursal. | Diseñar transacciones, bloqueos o actualización atómica de existencias. | Sobrescrituras de saldo o existencias incorrectas bajo concurrencia. |
| Documentos de compra | El número de documento es opcional y no se define su unicidad ni su tipo. | Establecer tipos de comprobante, duplicados permitidos y reglas de validación. | Compras duplicadas o documentos difíciles de localizar. |
| Proveedor | El RUC es obligatorio y único, y se guarda razón social y contacto. | Confirmar formato del identificador fiscal, proveedores sin RUC y posible alcance institucional de la unicidad. | Rechazar proveedores válidos o imponer unicidad incorrecta. |
| Catálogo inicial | No se describen unidades base, familias, impuestos ni clasificación fiscal del producto. | Acordar los datos mínimos del producto para inventario y futura facturación. | Tener que alterar el catálogo al iniciar ventas o facturación. |
| Alcance de la primera entrega | Las migraciones incluyen inventario y abastecimiento, pero no definen ventas ni facturación. | Separar el alcance inicial del modelo futuro y conservar compatibilidad con documentos de venta. | Acoplar compras e inventario de forma que complique ventas posteriores. |
| Pruebas de aceptación | El modelo inicial no incluía pruebas de los flujos de compra y stock. | Mantener las pruebas de recepción, merma y reversión al integrar las pantallas y servicios. | Introducir errores en los flujos operativos aunque el esquema migre correctamente. |

## Puntos para las siguientes etapas

1. Acordar reglas del inventario, las presentaciones, las unidades, los lotes y el cálculo de costos.
2. Definir los flujos de recepción, aplicación al stock, ajustes y anulación conservando su trazabilidad.
3. Confirmar las relaciones con cuentas internas, sucursales, permisos y auditoría del sistema.
4. Verificar el alcance institucional de códigos, nombres y proveedores, junto con las convenciones de claves e índices.
5. Probar próximas actualizaciones y la restauración del respaldo en una base aislada con el mismo motor del entorno de destino.
6. Ampliar los casos de aceptación al incorporar los flujos de venta, reserva y devolución.
