# Propuesta para el punto de venta

## Situación actual

La demo de EasyPOS muestra búsqueda por nombre, SKU, código y lote, un carrito al lado del listado, estado de caja y acceso al historial. Sirve como referencia para reducir movimientos del cajero. [Demo EasyPOS](https://easypos-demo.onrender.com/login).

En NaraServices, el carrito de referencia ya puede consultar el catálogo real por código de unidad o presentación. El servidor dispone de servicios para programar turnos, abrir y cerrar caja, calcular y registrar ventas, validar pagos y aplicar salidas al kardex. La interfaz operativa de caja y cobro sigue pendiente de conexión. [Contratos y contexto comercial](../../Base_de_Datos/README_COMERCIAL.md) · [Vista actual](../../../APP/resources/views/panel/operacion-comercial.blade.php).

La entrega prioritaria es una **venta de mostrador completa**, desde la caja abierta hasta el ticket interno y los movimientos de inventario. El precio, la conversión, el saldo vendible y el total se validan en Laravel al confirmar.

## Flujo propuesto

| Paso | Qué ve y hace el usuario | Integración |
| --- | --- | --- |
| **1. Seleccionar contexto y abrir caja** | Ve sucursal, terminal, cajero, turno activo y estado. Ingresa el fondo inicial si corresponde. | Reutilizar turno asignado y servicio de caja. Aplicar los permisos de Operación comercial y la pertenencia a la sucursal. |
| **2. Buscar o escanear** | Escribe parte del nombre o escanea el código. Cada resultado identifica producto, presentación, precio y equivalencia. | Reutilizar `GET /operacion-comercial/pos/codigo` para coincidencias exactas y agregar búsqueda por nombre con resultados acotados. Validar productos y presentaciones activos y consultar stock vendible de la sucursal. |
| **3. Armar el carrito** | Agrega, cambia cantidad o quita renglones. La lata y la caja aparecen por separado. El total refleja el precio vigente de cada opción. | Enviar producto, presentación opcional y cantidad. Reutilizar el precio base, precio fijo o descuento por volumen. Mostrar el costo de inventario únicamente en las consultas autorizadas. |
| **4. Cobrar** | Selecciona un medio activo. Para efectivo ve monto recibido y cambio. Comprueba el importe antes de confirmar. | Usar `POST /operacion-comercial/pos/ventas` con caja, renglones, pagos y clave de operación. Laravel vuelve a calcular los importes, bloquea el stock requerido y aplica la salida al confirmar el pago. |
| **5. Mostrar el ticket e historial** | Recibe el folio interno, fecha, artículos, cantidades e importes. Puede consultar y reimprimir desde el historial cuando tenga acceso. | Leer los datos guardados en la venta, sus renglones y pagos. Una reimpresión usa el folio y los precios originales. |
| **6. Cerrar caja** | Registra efectivo contado, revisa la diferencia y explica el motivo cuando corresponde. | Reutilizar el cierre existente y el efectivo esperado a partir de movimientos. Guardar el cierre con su responsable y hora. |

Para los productos con vencimiento, la asignación elige primero el lote elegible que vence antes. Se descuentan unidades base de lotes de la sucursal activa y se consideran las reservas existentes al determinar el saldo vendible. [Existencias comerciales](../../../APP/app/Services/ExistenciasComerciales.php) · [Kardex e inventario](../../Base_de_Datos/README_INVENTARIO.md).

Si la comunicación se interrumpe al confirmar el cobro, la interfaz conserva la misma clave para reintentar la operación. Si cambian el precio o la disponibilidad desde que se armó el carrito, debe actualizarse el renglón y presentarse el total antes de confirmarlo nuevamente. [Servicio de venta](../../../APP/app/Services/VentaPos.php).

## Ejemplo de una venta mixta

El inventario de **Coca-Cola Original lata 355 ml** se cuenta en latas. La caja tiene 24 unidades base y un precio independiente de Bs 144,00. La lata tiene un precio base de Bs 6,50.

| Renglón | Cantidad vendida | Unidades que salen | Importe |
| --- | ---: | ---: | ---: |
| Caja de 24 | 1 caja | 24 latas | Bs 144,00 |
| Lata individual | 2 latas | 2 latas | Bs 13,00 |
| **Total** | | **26 latas** | **Bs 157,00** |

La venta conserva en cada renglón la descripción, presentación, cantidad, factor y precio aplicado. Un cambio posterior del catálogo se refleja en nuevas ventas y se consulta en el historial de precios cuando esté implementado. [Propuesta de historial de catálogo](02_FUNCIONALIDAD.md#historial-de-precios).

## Entregas

| Etapa | Resultado verificable |
| --- | --- |
| **Caja y mostrador** | Un cajero con turno y terminal autorizada abre caja, agrega unidad y caja por código o búsqueda y registra un cobro real de prueba. |
| **Historial y arqueo** | El cajero consulta y reimprime su ticket interno. El responsable compara movimientos y efectivo al cerrar. |
| **Devoluciones y anulaciones** | Se consulta la venta de origen, se valida la cantidad disponible para devolver y se registran la autorización, el reembolso y el movimiento de reversión correspondiente. |
| **Facturación y comercio en línea** | Adoptar el medio de emisión que corresponda al negocio. El portal usará precios autorizados para su canal y guardará la presentación elegida. Las listas por canal, sucursal o mayorista se definen como ampliación. [SIAT](https://siatinfo.impuestos.gob.bo/index.php/informacion/generalidades-sfvl). |

## Criterios de aceptación del primer piloto

- El cajero puede escanear dos veces el mismo código y distinguir una caja de una unidad en el carrito.
- Dos cajas que intentan vender el último saldo reciben resultados coherentes y el inventario conserva su integridad.
- Reintentar el mismo cobro genera un único folio, pago y conjunto de movimientos.
- Un usuario de solo lectura puede consultar lo autorizado. Los permisos de escritura y cierre se asignan para la sucursal del cajero piloto.
- Los importes del ticket, pago y cierre concilian, y las salidas se pueden seguir en el kardex. La ficha de venta conserva su precio al modificar el catálogo.
- Se valida tanto el flujo de teclado y escáner como la venta táctil usando la interfaz propuesta en [mejoras visuales e iconos](01_UI_UX_E_ICONOS.md).

[Funcionalidad](02_FUNCIONALIDAD.md) · [Configuración](03_CONFIGURACION.md)
