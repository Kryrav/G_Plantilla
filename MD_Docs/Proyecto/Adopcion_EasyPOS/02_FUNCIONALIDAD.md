# Propuesta de adopción funcional

## Punto de partida

NaraServices ya gestiona cada producto con una unidad base y presentaciones que convierten empaques a esa unidad. Productos admite foto, ficha y filtros. El índice común de códigos resuelve una unidad o una presentación. Compras guarda el compromiso con el proveedor. Recepciones registra la entrada, el costo real del lote y el movimiento en el kardex de la sucursal. [Catálogo operativo](../../Modulos/README_CATALOGO.md) · [Abastecimiento](../../Modulos/README_ABASTECIMIENTO.md) · [Inventario](../../Base_de_Datos/README_INVENTARIO.md).

De EasyPOS conviene adoptar la búsqueda en contexto, los accesos rápidos a fichas y lotes, las alertas de inventario y la carga masiva asistida. La demo muestra precios retail y mayorista en la ficha. Ese hallazgo orienta futuras listas de precios. El comportamiento de esos campos al cobrar quedó fuera de la revisión de consulta. [Demo EasyPOS](https://easypos-demo.onrender.com/login).

## Mejoras y orden

| Entrega | Mejora | Aplicación en nuestro sistema | Cómo se acepta |
| --- | --- | --- | --- |
| Primera | Buscador de producto y presentación | Aplicar Tom Select en **Compras**, **Recepción directa** y en la selección de **Producto** al crear una presentación. Buscar por nombre, código de unidad o código de empaque. Mostrar producto, presentación y factor. | Buscar «Coca-Cola 355» devuelve opciones como **Caja de 24 · 24 latas**. La selección conserva el identificador correcto al enviar el formulario. |
| Primera | Lectura del costo y la conversión | En cada renglón mostrar cantidad de empaques, unidades base resultantes, costo por empaque, costo estimado por unidad base y subtotal. Reutilizar el cálculo del servidor como fuente de confirmación. | Dos cajas de 24 a Bs 120,00 dan 48 latas, Bs 5,00 por lata y Bs 240,00 de subtotal. La recepción vinculada usa el costo pactado en la orden. |
| Primera | Ficha conectada a inventario | Añadir accesos a Existencias, Lotes o Kardex para el producto seleccionado, según la sucursal activa y los permisos. Mantener el detalle de lotes en Inventario. | Un usuario con lectura de inventario llega al producto filtrado en su sucursal. La ficha respeta el permiso de costos existente. |
| Segunda | Historial de precios y costos referenciales | Agregar una tabla de historial para cambios de producto y presentación, con consulta desde la ficha. Mantener compras, lotes y ventas como fuentes de sus importes aplicados. | Una edición de precio guarda antes, después, usuario y fecha. Una edición de foto queda en auditoría general. |
| Segunda | Alertas de stock y vencimiento | Mostrar bajo stock y vencimientos próximos usando la sucursal activa, el stock mínimo de su inventario y las fechas de lotes. | La alerta identifica el producto o lote, el saldo y la sucursal. El usuario puede abrir la consulta que explica el indicador. |
| Posterior | Importación asistida del catálogo | Ofrecer plantilla de productos y presentaciones, vista previa, errores por fila y confirmación expresa. Reutilizar las reglas de altas y edición del catálogo. | Una fila inválida se identifica antes de aplicar. Los códigos repetidos se reportan y se respeta la relación entre producto y presentación. |
| Posterior | Etiquetas y catálogo PDF | Generar etiquetas con el código existente de la unidad o presentación. Preparar un catálogo PDF de venta a partir de los productos seleccionados. | La etiqueta impresa coincide con el código que identifica el empaque al escanear. El PDF muestra los precios de venta autorizados. |

El buscador usa el alcance del formulario en que se abre. En Compras devuelve presentaciones disponibles para registrar una orden. Al recibir contra una compra muestra los renglones pendientes de esa orden y su saldo. Las consultas remotas se limitan a una página pequeña de resultados y muestran los campos requeridos para elegir. [Guía de búsqueda remota con Tom Select](https://tom-select.js.org/examples/remote/).

## Historial de precios

La tabla propuesta `historial_precio_catalogo` conserva `id_historial`, `id_producto`, `id_presentacion` opcional, `datos_anteriores`, `datos_nuevos`, `registrado_en`, `id_usuario` y `origen`. La relación compuesta con `producto_presentacion` valida que el empaque pertenezca al producto. Fecha e identificador permiten ordenar eventos ocurridos muy cerca uno del otro.

- En el producto se guardan la unidad base, el costo de compra referencial y el precio de venta.
- En la presentación se guarda el modo, el precio fijo si aplica, el factor, el umbral y el porcentaje de descuento.
- La migración registra los valores que existen en la fecha de instalación. Cada actualización posterior guarda el cambio y el evento en una sola transacción.
- Si aumenta el precio unitario, el historial del producto permite reconstruir el efecto en presentaciones de precio calculado. El precio fijo de una caja cambia cuando se edita su regla.
- La recepción conserva el costo real de cada lote y los documentos de venta conservan el importe aplicado en cada renglón.

## Validación funcional

1. Registrar una lata con unidad base `unidad` y una caja de 24 con su propio código. Comprobar que ambas opciones se identifican al buscarlas y que operan sobre el mismo inventario.
2. Registrar la compra de dos cajas y recibirlas en dos partes. Verificar unidades, costo, pendiente y movimientos después de cada recepción.
3. Consultar el historial con permisos de lectura y comprobar el antes y después de cambiar un precio. Comparar con los importes de una venta anterior.
4. Probar la importación primero con una plantilla corta que incluya una presentación ajena, un código repetido y un importe inválido. Verificar qué se aplicará en la vista previa antes de confirmar.

[Apariencia e iconos](01_UI_UX_E_ICONOS.md) · [Configuración](03_CONFIGURACION.md) · [Ventas](04_VENTAS.md)
