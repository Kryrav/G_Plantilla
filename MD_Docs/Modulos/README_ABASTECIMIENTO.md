# Abastecimiento

Desde **Inventario → Abastecimiento** se registran compras y recepciones en la sucursal activa. Los proveedores, productos y presentaciones se mantienen en **Catálogo de productos**.

## Operación

1. Selecciona la sucursal y verifica su gestión vigente. En **Compras**, registra el proveedor, las presentaciones, las cantidades y el costo pactado por presentación. Guarda la referencia del proveedor si está disponible. La compra registra el compromiso y comienza con saldo pendiente.
2. Abre la compra y elige **Registrar recepción**. Completa la cantidad recibida en cada renglón y separa los lotes cuando una presentación llega en varios. El sistema conserva el costo y el factor de conversión registrados en la compra. Puedes hacer varias recepciones hasta completar las cantidades.
3. Para mercadería sin compra previa, abre **Recepciones de inventario → Recepción directa**. Indica proveedor, presentación, cantidad, costo y datos del lote. Cuando el producto exige vencimiento, la recepción requiere un lote identificado y fecha vigente. Para productos con lote opcional se puede generar un código interno.
4. Consulta el documento y valida las existencias, lotes y kardex en **Catálogo de productos**. Cada recepción produce los movimientos en unidades base. La compra cambia a **Recepción parcial** o **Recibida** según su saldo.
5. Para corregir una recepción, abre su detalle e indica el motivo de anulación. Se conserva el documento y se registra una salida compensatoria por lote. Si hay movimientos posteriores o reservas activas, se requiere revisar el inventario antes de anular. Una compra puede anularse una vez anuladas todas sus recepciones aplicadas.

## Aplicación de la migración

Con un respaldo vigente y desde la carpeta APP, ejecuta:

    php artisan migrate
    php artisan migrate:status
    npm run build

La migración agrega compra y detalle de compra, amplía el esquema de recepción y mantiene las entradas previas. Para recuperar el esquema anterior, restaura un respaldo consistente de aplicación y base de datos. El proceso normal de anulación conserva documentos y movimientos.

Los permisos efectivos provienen de **Seguridad → Roles y permisos**. Lectura consulta documentos, escritura registra compras y recepciones, y eliminación autoriza su anulación. El alcance propio se limita a documentos del usuario dentro de su sucursal activa. La migración amplía el permiso de abastecimiento del administrador global que conserva la configuración inicial de solo lectura. En instalaciones nuevas, el seeder habilita estas operaciones para el administrador. Los demás roles se configuran en la interfaz de seguridad.

Los folios de compra y recepción son independientes por gestión y sucursal. Los formularios de registro usan una clave de idempotencia, y la operación registra responsable, fecha y evento de auditoría. Los importes representan costos de mercadería para inventario. La facturación fiscal y los pagos a proveedores pertenecen a la etapa comercial correspondiente.
