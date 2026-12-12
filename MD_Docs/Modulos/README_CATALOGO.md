# Uso del catálogo operativo

**Inventario → Catálogo de productos** administra productos, categorías, unidades de medida, proveedores y presentaciones. Las búsquedas y filtros consultan la base de datos. El comparador de estilos en Parámetros mantiene la maqueta visual con datos de ejemplo.

| Sección | Qué permite |
| --- | --- |
| Categorías y unidades | Crear, editar, activar y desactivar registros. El código de cada unidad permanece estable porque identifica la unidad base almacenada en los productos. |
| Proveedores | Registrar identificación fiscal, datos de contacto y estado. Un producto puede seleccionar un proveedor preferente. |
| Productos | Registrar código de barras, categoría, unidad, costos y precios. Configurar lote y vencimiento y marcar si podría publicarse en el catálogo web. |
| Presentaciones | Definir cuántas unidades base contiene cada presentación. Usar precio calculado, precio propio o descuento por volumen. El umbral de volumen se interpreta como cantidad de presentaciones. |
| Existencias, lotes y kardex | Consultar el saldo físico, la cantidad reservada y el saldo vendible de la sucursal activa. El kardex se filtra por producto, tipo y fechas. |

Los permisos se administran en **Seguridad → Roles y permisos**. La consulta exige lectura. Crear, editar y desactivar usan los permisos de escritura, actualización y desactivación respectivamente, con alcance global para mantener el catálogo compartido. La actualización habilita mantenimiento en el rol administrador cuando mantiene los permisos originales de solo lectura. Los movimientos y los saldos se consultan en la sucursal activa asignada al usuario.

Las desactivaciones conservan los registros. Una categoría, una unidad o un proveedor con productos activos asignados requieren reasignar o desactivar primero esos productos. Un producto con historial conserva su unidad base. Los cambios del catálogo quedan registrados en auditoría.

Para actualizar una instalación existente, toma un respaldo y ejecuta desde `APP`:

```powershell
php artisan migrate
npm.cmd run build
```

La migración registra las unidades base existentes y agrega las unidades de uso común. Si encuentra nombres de presentaciones duplicados dentro de un producto, detiene la actualización para que se concilien antes de crear la restricción.

La recepción seguirá usando la relación entre producto y presentación del esquema de inventario. Su formulario operativo se implementa en la siguiente entrega. [Reglas del kardex](../Base_de_Datos/README_INVENTARIO.md)
