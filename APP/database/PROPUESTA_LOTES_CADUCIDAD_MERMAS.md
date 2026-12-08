# Propuesta de base de datos para lotes, caducidad y mermas

## Propósito y estado

Esta propuesta describe cómo extender inventario para controlar existencias por lote, vigencia y sucursal, aplicar la salida FEFO (*First Expired, First Out*, primero en vencer, primero en salir) y registrar mermas con trazabilidad. Es un diseño de análisis, no una migración ejecutable ni una aprobación de reglas fiscales o sanitarias.

Las migraciones de catálogo y abastecimiento de `dev_dani` ya forman parte de la base del proyecto. La implementación incorpora un lote por renglón de entrada, saldo físico por lote, mermas con detalle y reversiones en el kardex. El documento conserva el diseño de referencia para las etapas de reservas, venta y alertas. [Esquema implementado y actualización](README_INVENTARIO.md)

## Esquema relacional

```mermaid
erDiagram
    CATEGORIA ||--o{ PRODUCTO : clasifica
    PRODUCTO ||--|{ PRODUCTO_PRESENTACION : ofrece
    PROVEEDOR ||--o{ ENTRADA_INVENTARIO : suministra
    SUCURSAL ||--o{ ENTRADA_INVENTARIO : recibe
    USUARIO_INTERNO ||--o{ ENTRADA_INVENTARIO : registra
    ENTRADA_INVENTARIO ||--|{ DETALLE_ENTRADA : incluye
    PRODUCTO_PRESENTACION ||--o{ DETALLE_ENTRADA : se_recibe_en
    DETALLE_ENTRADA ||--|{ LOTE_INVENTARIO : origina
    PRODUCTO ||--o{ LOTE_INVENTARIO : identifica
    SUCURSAL ||--o{ LOTE_INVENTARIO : ubica
    LOTE_INVENTARIO ||--o{ MOVIMIENTO_INVENTARIO : registra
    USUARIO_INTERNO ||--o{ MOVIMIENTO_INVENTARIO : realiza
    LOTE_INVENTARIO ||--o{ DETALLE_MERMA : afecta
    MERMA ||--|{ DETALLE_MERMA : contiene
    SUCURSAL ||--o{ MERMA : registra
    USUARIO_INTERNO ||--o{ MERMA : solicita
    USUARIO_INTERNO ||--o{ MERMA : aprueba
    LOTE_INVENTARIO ||--o{ RESERVA_LOTE : reserva
```

Las tablas de auditoría, venta y traslado no se dibujan como módulos completos en esta etapa. Cuando existan ventas, cada renglón deberá referenciar los lotes consumidos y conservar cantidades, presentación y precio históricos.

## Tablas propuestas

| Tabla | Campos y relaciones principales | Propósito y reglas |
|---|---|---|
| `producto` | `id_producto`, `id_categoria`, `nombre`, `requiere_lote`, `requiere_vencimiento`, `activo` | Catálogo. Los requisitos de lote y vencimiento se configuran por producto para permitir mercancías no perecederas. La obligatoriedad se valida al registrar recepción. |
| `producto_presentacion` | `id_presentacion`, `id_producto`, `nombre`, `unidades_por_presentacion` | Presentaciones de compra y venta vinculadas a un producto. La conversión usada al recibir se copia al detalle como dato histórico. |
| `entrada_inventario` | `id_entrada`, `id_proveedor`, `id_sucursal`, `registrado_por`, `fecha_entrada`, `estado`, `numero_documento` | Cabecera de recepción. El usuario y la sucursal siguen la identidad y convenciones reales del proyecto. Una entrada confirmada se anula con reversos y no se elimina. |
| `detalle_entrada` | `id_detalle`, `id_entrada`, `id_presentacion`, `cantidad_paquetes`, `unidades_por_paquete`, `unidades_base`, `costo_paquete`, `subtotal` | Línea recibida. Deriva el producto desde la presentación para impedir desacuerdos. Conserva conversión y costo originales aunque cambie el catálogo. |
| `lote_inventario` | `id_lote`, `id_producto`, `id_sucursal`, `id_detalle_origen`, `codigo_lote`, `fecha_vencimiento`, `recibido`, `disponible`, `reservado`, `costo_unitario`, `estado` | Existencia trazable de un producto en una sucursal, recibida mediante una línea de compra o apertura autorizada. En las compras, un detalle se puede dividir en varios lotes. Un lote no se combina con otro aunque tenga el mismo código comercial si su vencimiento, costo u origen difieren. |
| `movimiento_inventario` | `id_movimiento`, `id_lote`, `tipo`, `cantidad`, `ocurrido_en`, `registrado_por`, `origen_tipo`, `origen_id`, `reversa_de`, `motivo` | Kardex inmutable por lote. Cada recepción, venta, traslado, ajuste o merma registra la variación. La cantidad se almacena positiva y el tipo define si incrementa o reduce. Los reversos apuntan al movimiento original. |
| `merma` | `id_merma`, `id_sucursal`, `numero`, `estado`, `motivo_general`, `solicitado_por`, `aprobado_por`, `fecha_solicitud`, `fecha_confirmacion`, `observacion` | Cabecera de ajuste por pérdida. Estados propuestos: `borrador`, `pendiente`, `confirmada`, `rechazada`, `anulada`. Una merma confirmada conserva su historial. |
| `detalle_merma` | `id_detalle_merma`, `id_merma`, `id_lote`, `cantidad`, `causa`, `costo_unitario_capturado`, `observacion` | Cantidad retirada de cada lote. Causas propuestas: `vencido`, `danado`, `perdido`, `contaminado`, `otro`. El costo se captura al confirmar para calcular el impacto histórico. |
| `reserva_lote` | `id_reserva`, `id_lote`, `origen_tipo`, `origen_id`, `cantidad`, `estado`, `vence_en` | Opcional en la fase inicial. Permite separar disponibilidad física de la cantidad ya comprometida para ventas o pedidos, con liberación al vencer o cancelar la reserva. |
| `alerta_vencimiento` | Consultada desde lotes disponibles o mantenida como notificación generada con clave única por lote y regla | Evita duplicar alertas de un mismo lote y umbral. Se puede calcular al consultar en la primera versión, sin una tabla dedicada, y persistir notificaciones después si se necesita seguimiento. |

`stock_actual` puede mantenerse como saldo agregado por producto y sucursal para lectura rápida, o reemplazarse por una vista calculada desde lotes. Si se mantiene, debe actualizarse dentro de la misma transacción que el lote y el movimiento. Los lotes y movimientos son la fuente de conciliación.

## Índices e integridad a decidir

- Agregar un índice de consulta para lotes activos por `(id_sucursal, id_producto, fecha_vencimiento)`.
- Agregar índices por `(id_lote, ocurrido_en, id_movimiento)` para el kardex y por `(estado, fecha_vencimiento)` para próximos vencimientos.
- En productos con lote obligatorio, exigir código de lote al recibir. Permitir repetir un código de lote entre proveedores u orígenes diferentes, salvo que el negocio establezca un identificador global. Una clave candidata puede incluir producto, sucursal, proveedor/origen y código.
- No imponer `fecha_vencimiento NOT NULL` globalmente. Exigirla para productos perecederos mediante validación de aplicación y, si el motor lo permite con consistencia, restricciones condicionales.
- No permitir existencias negativas. Validar y descontar con bloqueo transaccional del lote. En bases SQLite de prueba, las reglas deben comprobarse también en servicios porque los bloqueos tienen semántica distinta.
- Usar `RESTRICT` para movimientos, lotes, detalles y documentos ya utilizados. No usar borrado en cascada desde compras o mermas confirmadas.
- Usar claves foráneas que garanticen que el lote corresponde al mismo producto y sucursal que la línea de origen, o resolver esas dependencias evitando duplicar identificadores.
- Los importes usan escala monetaria acordada con el país y los costos unitarios almacenan precisión adicional. La conversión a moneda e impuestos se diseña junto al futuro módulo de facturación.
- Resolver unicidad de códigos, proveedores y catálogo según el alcance institucional. Las migraciones base definen sucursales asociadas a institución, así que hay que decidir si catálogo y proveedor también tienen ese alcance.

## Lógica de procesos

### 1. Recepción de productos

1. El usuario autorizado elige sucursal, proveedor, documento y fecha.
2. Selecciona la presentación de compra y registra paquetes, costo y conversión aplicada.
3. Registra uno o más lotes de esa línea, cada uno con cantidad y, cuando el producto lo requiere, código y vencimiento.
4. El sistema comprueba que las cantidades por lote sumen las unidades de la línea, que la presentación pertenezca al producto y que el vencimiento no contradiga la política configurada.
5. Al confirmar, en una transacción bloquea los saldos afectados, crea lotes, genera movimientos `entrada`, actualiza el saldo agregado si se usa y confirma la recepción. Reintentar una solicitud no debe duplicar movimientos.

### 2. Venta o retiro FEFO

1. El servicio determina sucursal, producto, unidad y cantidad solicitada.
2. Busca lotes de esa sucursal y producto con cantidad disponible positiva, lote habilitado y vencimiento nulo solo cuando las reglas del producto permiten no tener vencimiento.
3. Excluye lotes vencidos según la zona horaria de la sucursal. Ordena primero por fecha de vencimiento ascendente y luego por fecha de recepción y clave del lote para resolver empates. Los lotes sin vencimiento permitido quedan después de los que vencen.
4. Distribuye la cantidad solicitada entre lotes empezando por el primero. Si el stock apto no alcanza, bloquea la operación o permite entrega parcial únicamente según una regla explícita.
5. En una transacción bloquea filas, vuelve a validar la disponibilidad y crea un movimiento de salida por cada lote consumido. Registra esos lotes en las líneas de venta para permitir devoluciones y auditoría.

### 3. Alertas de caducidad

1. Para cada sucursal calcula una fecha de evaluación en su zona horaria.
2. Detecta lotes activos con disponibilidad, no vencidos y cuya fecha esté dentro de los horizontes configurados, por ejemplo 30, 15, 7 y 1 día. Los umbrales concretos los decide el negocio.
3. Agrupa avisos por sucursal, respetando los permisos de lectura del receptor. Evita generar repetidamente la misma alerta para el mismo lote y umbral.
4. Al superar el vencimiento, bloquea la salida por venta y ofrece revisar la generación de una merma por vencimiento. La alerta no descuenta existencias automáticamente.

### 4. Registro de merma

1. Un usuario autorizado selecciona sucursal, causa, lote y cantidad disponible para retirar.
2. El sistema muestra producto, fecha de vencimiento, existencia y costo estimado del lote antes de solicitar confirmación.
3. La merma pasa a `pendiente` si la política exige autorización. Deben definirse umbrales de cantidad/costo y los roles habilitados. El solicitante no debe aprobar su propia merma cuando se requiera separación de funciones.
4. Al confirmar, el servicio bloquea el lote, verifica la cantidad actual, descuenta unidades y crea un movimiento `merma` enlazado a la línea de merma. Actualiza `stock_actual` en la misma transacción si existe.
5. Guarda quién solicitó y quién confirmó, fecha, causa, observación y costo capturado. La corrección se representa con un movimiento de reversión y otra merma, según permisos, nunca editando o borrando el movimiento confirmado.

### 5. Conteo y ajuste

1. Registrar el conteo físico por producto y lote en sucursal, con autor y fecha.
2. Comparar lo contado con el saldo del kardex y presentar la diferencia.
3. Solicitar aprobación de diferencias según límites configurables.
4. Al confirmar, registrar `ajuste_entrada` o `ajuste_salida` con motivo y referencia al conteo. No cambiar la cantidad de movimientos existentes.

### 6. Anulación y reversión

- Una entrada ya aplicada al inventario no se borra. La anulación crea movimientos de reversión por cada lote solamente si las unidades siguen disponibles y no se consumieron.
- Si parte de la cantidad ya fue vendida, trasladada o mermada, el sistema impide la anulación total y exige una devolución, ajuste o proceso de regularización autorizado.
- Una merma confirmada no se anula editando sus renglones. Se agrega un movimiento inverso autorizado que apunta al movimiento anterior y deja el documento original visible.
- Guardar una clave de idempotencia por operación para que reintentos de red no dupliquen recepciones, salidas ni mermas.

## Reportes y permisos

| Reporte | Datos esenciales | Acceso sugerido |
|---|---|---|
| Próximos a vencer | Producto, lote, sucursal, vencimiento, disponible y días restantes | Lectura según sucursal asignada; administración puede consultar globalmente. |
| Vencidos en stock | Lotes vencidos y cantidad aún disponible | Supervisión de sucursal y roles de inventario autorizados. |
| Mermas | Fecha, causa, lote, cantidad, costo e identidades de solicitud/aprobación | Lectura de inventario y permisos separados de confirmar/anular. |
| Kardex por lote | Movimientos cronológicos, origen, cantidad y saldo resultante | Permiso de consulta de movimientos, respetando el alcance por sucursal. |
| Valorización de merma | Cantidad retirada por costo histórico del lote | Administración con permiso financiero o de inventario, según roles del proyecto. |

La seguridad debería reutilizar permisos RBAC y el alcance por sucursal ya implementados. Se recomienda distinguir lectura, recepción, movimiento/ajuste, confirmación de merma y aprobación de operación; los códigos finales de capacidad se definen con la matriz del proyecto.

## Decisiones pendientes

1. Qué productos requieren trazabilidad de lote y vencimiento y quién administra esas banderas.
2. Qué significa fecha de vencimiento a efectos de bloqueo, considerando zona horaria y política sanitaria aplicable.
3. Umbrales de alertas, receptores y si deben ser solo avisos en pantalla o notificaciones persistentes.
4. Causas permitidas de merma, evidencia requerida, límites de aprobación y separación de funciones.
5. Tratamiento de venta parcial, devolución, traslado entre sucursales y recepción en varios lotes.
6. Definición de costo promedio y valorización de existencias y mermas.
7. Si `stock_actual` se mantiene como proyección o se calcula desde lotes y movimientos.
8. Claves de alcance institucional, política de duplicados de códigos de lote y unicidad de productos.
9. Convención de identidad del actor en FKs. El sistema actual separa `persona_datos`, `empleado` y `usuario_interno`, por lo que la relación de actor debe referenciar la cuenta interna (`persona` en la estructura heredada) y nombrarse con claridad.
10. Compatibilidad con ventas y facturación futuras y conservación de copias históricas de cantidades, presentaciones, precios y costos.

## Plan para llevar la propuesta a migraciones

1. Validar las decisiones de negocio y contrastar este documento con `README_INVENTARIO.md`.
2. Integrar o portar primero las migraciones de catálogo y abastecimiento de `dev_dani` a la rama de trabajo de inventario.
3. Ajustar la recepción para crear lotes y movimientos atómicamente, retirando campos duplicados que permitan inconsistencias.
4. Añadir la merma con detalle, aprobación, movimientos reversibles e índices por lote/sucursal.
5. Revisar `up` y `down` en MySQL y SQLite. Comprobar integridad referencial, restricciones, datos previos y alcance por rol/sucursal.
6. Implementar servicios transaccionales para recepción, salida FEFO, alerta, merma y reversión con pruebas de concurrencia e idempotencia.

No ejecutar estas tablas hasta resolver las decisiones pendientes y revisar las migraciones con la base real de la rama objetivo.
