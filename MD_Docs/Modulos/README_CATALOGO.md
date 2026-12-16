# Uso del catálogo operativo

**Catálogo maestro** reúne cuatro accesos independientes en el menú lateral. Cada acceso abre su propio listado y sus formularios. **Compras → Proveedores** concentra el directorio y **Inventario → Existencias, lotes y kardex** reúne las consultas de la sucursal activa. Las búsquedas y filtros consultan la base de datos. El comparador de estilos en Parámetros mantiene la maqueta visual con datos de ejemplo.

| Sección | Qué permite |
| --- | --- |
| Categorías | Crear, editar, activar y desactivar las clasificaciones de productos. |
| Unidades de medida | Administrar nombre, símbolo y estado. El código se conserva porque identifica la unidad base de los productos. |
| Proveedores | Registrar identificación fiscal, datos de contacto y estado. Un producto puede seleccionar un proveedor preferente. |
| Productos | Registrar código de barras, categoría, unidad, costos y precios. Configurar lote y vencimiento y marcar si podría publicarse en el catálogo web. |
| Presentaciones | Definir cuántas unidades base contiene cada presentación. Registrar su código de barras y usar precio calculado, precio propio o descuento por volumen. El umbral de volumen se interpreta como cantidad de presentaciones. |
| Existencias, lotes y kardex | Consultar el saldo físico, la cantidad reservada y el saldo vendible de la sucursal activa. El kardex se filtra por producto, tipo y fechas. |

Los permisos se administran en **Seguridad → Roles y permisos**. La consulta exige lectura. Crear, editar y desactivar usan los permisos de escritura, actualización y desactivación respectivamente, con alcance global para mantener el catálogo compartido. Configura por separado Productos, Categorías, Presentaciones y Unidades de medida. La migración copia los permisos y el alcance del Catálogo original a las secciones nuevas para conservar los accesos ya asignados. El menú muestra cada módulo según el permiso de lectura. Los movimientos y los saldos se consultan en la sucursal activa asignada al usuario.

En **Catálogo maestro → Productos**, el formulario agrupa ficha, unidad y precios, e inventario y publicación. Puedes adjuntar una foto JPG, PNG o WebP de hasta 2 MB y ver su vista previa. Para reemplazarla, selecciona otra imagen y guarda. Para retirarla, marca **Quitar foto actual** y guarda. Las miniaturas del listado requieren permiso de lectura de Productos. Las fotos se almacenan en el disco privado de la aplicación y se conserva la proporción al reducirlas.

En Productos puedes combinar la búsqueda por nombre o código con los filtros de categoría, estado y foto registrada. El nombre de cada producto abre su ficha de consulta. El enlace **Volver a Productos** recupera la misma búsqueda, filtros y página. El permiso de lectura de Productos habilita la consulta del precio de venta. El permiso global de edición habilita el precio de compra y el botón **Editar producto**. El permiso de lectura de Presentaciones habilita su listado en la ficha. Los selectores de categoría y proveedor permiten escribir para buscar coincidencias. Al crear una presentación, el selector de producto admite la misma búsqueda.

En **Historial de precios**, la ficha muestra los valores anteriores y nuevos de la unidad base, precios y reglas de presentación, con su fecha y responsable. El historial de costos referenciales se muestra con permiso global de edición de Productos. Los cambios que solo afectan al costo quedan fuera de la consulta de los lectores. Las presentaciones se consultan según su permiso de lectura.

Si el rol puede consultar Inventario, la ficha muestra saldo físico, reservado y vendible de la sucursal activa. Los accesos a **Existencias**, **Lotes** y **Kardex** abren el producto filtrado. Se indica stock por debajo del mínimo, lotes vencidos con saldo y próximos vencimientos en un horizonte de 30 días.

Los productos conservan el código opcional de la unidad base. Cada presentación puede tener su propio código del fabricante o un código interno. La base de datos aplica unicidad entre ambos módulos. Puedes consultar los códigos en la ficha del producto y buscarlos en Presentaciones. La migración incorpora los códigos de unidad existentes al índice común.

En **Operación comercial → Punto de venta**, escanea o escribe el código y presiona **Enter**. El carrito de referencia añade una unidad o un empaque según el código, con su precio y equivalencia en unidades base. Cada presentación ocupa su propio renglón. La consulta usa la sucursal activa y el permiso de lectura de Operación comercial.

Las desactivaciones conservan los registros. Una categoría, una unidad o un proveedor con productos activos asignados requieren reasignar o desactivar primero esos productos. Un producto con historial conserva su unidad base. Los cambios del catálogo quedan registrados en auditoría.

Para actualizar una instalación existente, toma un respaldo y ejecuta desde `APP`:

```powershell
php artisan migrate
npm.cmd run build
```

Las rutas anteriores de Catálogo conservan su acceso y comprueban el permiso del módulo solicitado. Los formularios de productos ofrecen las categorías y unidades disponibles. El enlace de un producto a sus presentaciones aparece con permiso de lectura en Presentaciones.

La migración de historial de precios captura los valores al momento de instalarla. Los cambios de Productos y Presentaciones se registran desde esa fecha y se guardan en la misma transacción del catálogo.

La migración inicial registra las unidades base existentes y agrega las unidades de uso común. Si encuentra nombres de presentaciones duplicados dentro de un producto, detiene la actualización para que se concilien antes de crear la restricción.

Las recepciones usan la relación entre producto y presentación del esquema de inventario. [Recepciones de mercadería](README_ABASTECIMIENTO.md) · [Reglas del kardex](../Base_de_Datos/README_INVENTARIO.md)
