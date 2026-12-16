# Abastecimiento

Registra órdenes en **Compras → Órdenes de compra** y la entrada física en **Almacén → Recepciones**. Los productos y presentaciones se gestionan en **Catálogo maestro**, y el directorio de proveedores está en **Compras → Proveedores**.

## Operación

1. Selecciona la sucursal y verifica su gestión vigente. En **Compras**, registra el proveedor, las presentaciones, las cantidades y el costo pactado por presentación. Guarda la referencia del proveedor si está disponible. La compra registra el compromiso y comienza con saldo pendiente.
2. En **Almacén → Recepciones**, elige **Recibir compra** y abre un folio pendiente. Desde la orden también puedes elegir **Registrar recepción** si tienes permiso de Almacén. Completa la cantidad recibida en cada renglón y separa los lotes cuando una presentación llega en varios. El sistema conserva el costo y el factor de conversión registrados en la compra. Puedes hacer varias recepciones hasta completar las cantidades.
3. Para mercadería sin compra previa, abre **Almacén → Recepciones → Recepción directa** con permisos de escritura en Compras y Almacén. Indica proveedor, presentación, cantidad, costo y datos del lote. Cuando el producto exige vencimiento, la recepción requiere un lote identificado y fecha vigente. Para productos con lote opcional se puede generar un código interno.
4. Consulta el documento y valida las existencias, lotes y kardex en **Inventario → Existencias, lotes y kardex**. Cada recepción produce los movimientos en unidades base. La compra cambia a **Recepción parcial** o **Recibida** según su saldo.
5. Para corregir una recepción, abre su detalle e indica el motivo de anulación. Se conserva el documento y se registra una salida compensatoria por lote. Si hay movimientos posteriores o reservas activas, se requiere revisar el inventario antes de anular. Una compra puede anularse una vez anuladas todas sus recepciones aplicadas.

## Aplicación de la migración

Con un respaldo vigente y desde la carpeta APP, ejecuta:

    php artisan migrate
    php artisan migrate:status
    npm run build

La migración agrega compra y detalle de compra, amplía el esquema de recepción y mantiene las entradas previas. Para recuperar el esquema anterior, restaura un respaldo consistente de aplicación y base de datos. El proceso normal de anulación conserva documentos y movimientos.

Los permisos efectivos provienen de **Seguridad → Roles y permisos**. Compras y Almacén tienen permisos separados. Lectura consulta documentos, escritura registra operaciones y eliminación autoriza su anulación. El alcance propio se limita a documentos del usuario en la sucursal activa. Los costos se muestran según el permiso de lectura de Compras y su alcance. Si Almacén recibe contra una orden, el sistema utiliza su costo registrado. La migración de navegación conserva los permisos previos de abastecimiento en ambos módulos. Puedes ajustar esa asignación desde Roles y permisos.

Los folios de compra y recepción son independientes por gestión y sucursal. Los formularios de registro usan una clave de idempotencia, y la operación registra responsable, fecha y evento de auditoría. Los importes representan costos de mercadería para inventario. La facturación fiscal y los pagos a proveedores pertenecen a la etapa comercial correspondiente.
