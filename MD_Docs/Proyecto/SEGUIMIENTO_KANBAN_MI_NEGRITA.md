# Seguimiento Kanban del Kiosco Mi Negrita

**Corte del 12 de diciembre de 2026** · NaraServices · Laravel 13 · Equipo de tres desarrolladores

El tablero sigue el caso de estudio del Kiosco Mi Negrita en Quillacollo. Incluye usuarios, productos e inventario, ventas fraccionadas, pedidos anticipados, caja, reportes e integración. La portada institucional figura como trabajo complementario. [Documento base del Kiosco Mi Negrita](https://docs.google.com/document/d/1ySITyhI8OYy4Op2QmzHGHDeNvuOv4U2J/edit).

El estado **Completado** representa cierre técnico respaldado por evidencia en Git. La aceptación con la propietaria se registra en QA-02. Las asignaciones futuras y los revisores son propuestas de trabajo. Las fechas de las tareas abiertas se registran cuando se acuerdan.

## Páginas del instrumento de seguimiento

| Página de origen | Página actualizada | Qué se consulta |
| --- | --- | --- |
| Tablero Kanban | [Kanban Mi Negrita](https://docs.google.com/spreadsheets/d/1Bbz-G0Nduipbsp4R-mLHGBbd1uVcslR1pNTWOowqPMM/edit#gid=1818258263) | Tarjetas por estado, filtros y alertas. |
| Gestión de Tareas | [Tareas Mi Negrita](https://docs.google.com/spreadsheets/d/1Bbz-G0Nduipbsp4R-mLHGBbd1uVcslR1pNTWOowqPMM/edit#gid=1310706218) | Registro maestro con tareas, criterios y evidencias. |
| Configuración y Formatos | [Equipo Mi Negrita](https://docs.google.com/spreadsheets/d/1Bbz-G0Nduipbsp4R-mLHGBbd1uVcslR1pNTWOowqPMM/edit#gid=1580429433) | Integrantes, opciones del registro y reglas de trabajo. |
| Flujo por Módulo | [Flujo Mi Negrita](https://docs.google.com/spreadsheets/d/1Bbz-G0Nduipbsp4R-mLHGBbd1uVcslR1pNTWOowqPMM/edit#gid=1990441691) | Avance por iteración, módulo y desarrollador. |

## 1. Tablero Kanban

Cada tarjeta muestra el ID, la tarea, la prioridad y el responsable. La fecha límite y el indicador de bloqueo aparecen cuando se registran. Cambiar el estado en Gestión de Tareas mueve la tarjeta al carril correspondiente.

| Indicador | Valor al corte |
| --- | --- |
| Tareas registradas | 51 |
| En progreso o revisión | 1 |
| Completadas | 25 |
| Bloqueadas registradas | 0 |
| Vencidas registradas | 0 |
| Avance técnico por cantidad de tareas | 49,0 % |

| Carril | Cantidad | IDs de tareas |
| --- | --- | --- |
| Backlog | 22 | `INV-03`, `INV-04`, `INV-05`, `INV-06`, `INV-07`, `SEG-02`, `POS-01`, `POS-02`, `POS-03`, `POS-04`, `PED-02`, `PED-03`, `PED-04`, `CAJ-01`, `CAJ-02`, `CAJ-03`, `CAJ-04`, `REP-01`, `REP-02`, `REP-03`, `QA-02`, `LIB-01` |
| Por Hacer | 3 | `INV-01`, `INV-02`, `QA-01` |
| En Progreso | 0 | — |
| En Revisión | 1 | `NAV-01` |
| Completado | 25 | `ORG-01`, `SEG-01`, `PER-01`, `PER-02`, `PER-03`, `UX-01`, `BD-01`, `UX-02`, `UX-03`, `TSK-001`, `TSK-002`, `TSK-003`, `TSK-004`, `CAT-05`, `CAT-06`, `CAT-07`, `ABA-01`, `ABA-02`, `ABA-03`, `POS-00`, `PED-00`, `PED-01`, `CAJ-00`, `DOC-01`, `WEB-01` |

### Trabajo listo y en revisión

- **Por Hacer.** Daniel tiene INV-01, configuración del mínimo de existencias por producto y sucursal. Elia tiene INV-02, diseño de alertas y conteo físico, y QA-01, criterios de aceptación y casos de prueba.
- **En Revisión.** Ale tiene NAV-01, reorganización de Catálogo Maestro, Compras, Almacén e Inventario. La migración 26, 78 pruebas de Laravel y 2 de navegador respaldan la validación local. Quedan el registro en Git y la revisión del equipo.

### Filtros y alertas

- **Responsable.** La celda B4 acepta Todos, Ale, Elia o Daniel.
- **Módulo.** La celda D4 acepta Todos o el nombre del módulo. Ambos filtros pueden combinarse.
- **Bloqueo.** Registra el motivo en la tarea. El tablero cuenta tareas abiertas visibles con un motivo de bloqueo.
- **Plazo.** Una tarea abierta es próxima si vence dentro de los siguientes tres días y vencida si supera la fecha límite. El estado Sin fecha indica plazo pendiente de acordar.
- **Trabajo en curso.** Se proponen como referencia tres tareas en progreso para el equipo y dos en revisión.

## 2. Gestión de tareas

El registro maestro contempla 150 tareas. Contiene ID, iteración, módulo, tarea, tipo, responsable, revisor sugerido, prioridad, estado, inicio real, fecha límite, cierre técnico, dependencias, motivo de bloqueo, criterio de aceptación, evidencia y plazo. Los campos auxiliares de visibilidad, clave y texto de tarjeta alimentan el tablero.

Las tareas abiertas quedan sin fecha de inicio, vencimiento o bloqueo confirmado en este corte. Las fechas de cierre técnico se verificaron contra los commits enlazados. Los cuatro registros definidos en la plantilla conservan los IDs TSK-001 a TSK-004.

### Iteración 1 · Usuarios y autenticación

Organización, seguridad, roles y personal.

| ID y tarea | Módulo y tipo | Responsable y revisión | Estado y prioridad | Dependencias | Criterio de aceptación | Cierre, evidencia o siguiente paso |
| --- | --- | --- | --- | --- | --- | --- |
| **ORG-01** · Configurar institución, sucursales, gestiones y parámetros | Organización y seguridad · Full stack | Ale | Completado · Alta | — | La cuenta autorizada puede administrar la institución y cambiar de sucursal según su asignación. | 2026-12-07 · [Commit fb5fe62](https://github.com/Kryrav/G_Plantilla/commit/fb5fe62) |
| **SEG-01** · Habilitar acceso, permisos por rol y auditoría | Organización y seguridad · Full stack | Ale | Completado · Crítica | `ORG-01` | El acceso exige sesión, permisos efectivos y contexto válido. Las operaciones administrativas quedan auditadas. | 2026-12-07 · [Commit 4e94ac5](https://github.com/Kryrav/G_Plantilla/commit/4e94ac5) |
| **PER-01** · Separar identidad, cuentas y fichas de empleados | Personal · Backend / BD | Ale | Completado · Alta | `SEG-01` | Un empleado puede existir sin cuenta. El acceso interno referencia la identidad y registra asignaciones de sucursal. | 2026-12-07 · [Commit bfffa4b](https://github.com/Kryrav/G_Plantilla/commit/bfffa4b) |
| **PER-02** · Agregar foto privada y credencial imprimible | Personal · Full stack | Ale | Completado · Media | `PER-01` | El administrador autorizado puede administrar la foto e imprimir la credencial. | 2026-12-07 · [Commit 8860e45](https://github.com/Kryrav/G_Plantilla/commit/8860e45) |
| **PER-03** · Publicar perfil interno y actividad propia | Personal · Frontend | Ale | Completado · Media | `PER-01` | El usuario visualiza su información y actividad. El panel identifica su rol y sucursal activa. | 2026-12-07 · [Commit 21ca70a](https://github.com/Kryrav/G_Plantilla/commit/21ca70a) |
| **UX-01** · Agrupar el menú lateral y habilitar búsqueda | Organización y seguridad · Frontend | Ale | Completado · Media | `SEG-01` | La navegación muestra grupos autorizados y permite encontrar módulos en escritorio y móvil. | 2026-12-08 · [Commit aafb208](https://github.com/Kryrav/G_Plantilla/commit/aafb208) |

### Iteración 2 · Productos e inventarios

Catálogo, compras, recepciones, existencias, ajustes y mermas.

| ID y tarea | Módulo y tipo | Responsable y revisión | Estado y prioridad | Dependencias | Criterio de aceptación | Cierre, evidencia o siguiente paso |
| --- | --- | --- | --- | --- | --- | --- |
| **BD-01** · Integrar esquema de productos, abastecimiento y relaciones de inventario | Inventario operativo · Backend / BD | Daniel | Completado · Alta | `ORG-01` | La base relaciona producto, presentación, proveedor, sucursal, entradas y movimientos. | 2026-12-07 · [Migración de origen y revisión de los cambios de dev_dani.](https://github.com/Kryrav/G_Plantilla/commit/02cc75b) |
| **UX-02** · Diseñar maquetas de Catálogo, Compras y Operación comercial | Catálogo maestro · Diseño | Elia | Completado · Media | `BD-01` | El equipo puede recorrer las vistas de referencia y revisar sus estados visuales. | 2026-12-08 · [Maquetas de la rama Ely incorporadas por PR #6.](https://github.com/Kryrav/G_Plantilla/commit/be1a7a2) |
| **UX-03** · Integrar los temas comerciales en NaraServices | Catálogo maestro · Frontend | Ale | Completado · Media | `UX-02` | El administrador elige, compara y guarda un tema comercial institucional. | 2026-12-10 · [Commit e7a0c73](https://github.com/Kryrav/G_Plantilla/commit/e7a0c73) |
| **TSK-001** · Gestionar productos y ficha técnica | Catálogo maestro · Full stack | Ale | Completado · Alta | `BD-01` | Crear, buscar, editar y desactivar un producto con código, categoría, unidad, precio y control de lote. | 2026-12-12 · [Commit e6f1c6b](https://github.com/Kryrav/G_Plantilla/commit/e6f1c6b) |
| **TSK-002** · Gestionar categorías | Catálogo maestro · Full stack | Ale | Completado · Media | `BD-01` | Crear, editar y desactivar categorías según permisos. Las dependencias activas preservan consistencia. | 2026-12-12 · [Commit e6f1c6b](https://github.com/Kryrav/G_Plantilla/commit/e6f1c6b) |
| **TSK-003** · Gestionar presentaciones y conversiones | Catálogo maestro · Full stack | Ale | Completado · Alta | `TSK-001` | Cada presentación conserva su producto, factor de unidades base y modo de precio. | 2026-12-12 · [Commit e6f1c6b](https://github.com/Kryrav/G_Plantilla/commit/e6f1c6b) |
| **TSK-004** · Gestionar unidades de medida | Catálogo maestro · Full stack | Ale | Completado · Media | `BD-01` | Las unidades mantienen códigos estables y la unidad base se protege cuando hay historial. | 2026-12-12 · [Commit e6f1c6b](https://github.com/Kryrav/G_Plantilla/commit/e6f1c6b) |
| **CAT-05** · Habilitar mantenimiento de proveedores | Catálogo maestro · Full stack | Ale | Completado · Alta | `BD-01` | Registrar y consultar identificación fiscal, contacto y estado de los proveedores. | 2026-12-12 · [Commit e6f1c6b](https://github.com/Kryrav/G_Plantilla/commit/e6f1c6b) |
| **CAT-06** · Consultar existencias, lotes y kardex por sucursal | Inventario operativo · Full stack | Ale | Completado · Alta | `BD-01` | El inventario muestra saldo físico, reservado y vendible y restringe los datos a la sucursal autorizada. | 2026-12-12 · [Commit e6f1c6b](https://github.com/Kryrav/G_Plantilla/commit/e6f1c6b) |
| **CAT-07** · Preparar datos reproducibles de catálogo | Catálogo maestro · Backend / BD | Ale | Completado · Media | `TSK-003`, `CAT-05` | El seeder explícito registra 25 productos, 5 categorías, 5 proveedores y 50 presentaciones de ejemplo. | 2026-12-12 · [Commit 4af5517](https://github.com/Kryrav/G_Plantilla/commit/4af5517) |
| **ABA-01** · Registrar compras con folio, proveedor, renglones y cantidades | Abastecimiento · Full stack | Ale | Completado · Alta | `TSK-003`, `CAT-05` | La compra conserva precio, presentación y cantidad pendiente en su sucursal. El registro de la compra queda auditado. | 2026-12-12 · [Commit eb96e7a](https://github.com/Kryrav/G_Plantilla/commit/eb96e7a) |
| **ABA-02** · Aplicar recepciones directas, parciales y completas | Abastecimiento · Full stack | Ale | Completado · Crítica | `ABA-01`, `CAT-06` | Al confirmar se crean lotes y movimientos, se actualiza stock y se reduce el saldo pendiente de la orden. | 2026-12-12 · [Commit eb96e7a](https://github.com/Kryrav/G_Plantilla/commit/eb96e7a) |
| **ABA-03** · Anular recepciones y compras con trazabilidad | Abastecimiento · Full stack | Ale | Completado · Alta | `ABA-02` | La anulación deja responsable y motivo, genera contramovimientos y protege lotes consumidos o reservados. | 2026-12-12 · [Commit eb96e7a](https://github.com/Kryrav/G_Plantilla/commit/eb96e7a) |
| **NAV-01** · Publicar menú de cuatro áreas y permisos de Almacén | Abastecimiento · Full stack | Ale · Revisa Daniel | En Revisión · Alta | `ABA-03`, `SEG-01` | Validar los accesos de Catálogo Maestro, Compras, Almacén e Inventario. Un usuario de Almacén recibe su compra de sucursal sin ver importes. | Validado localmente con migración 26, 78 pruebas Laravel y 2 de navegador. Cambios locales pendientes de commit y push. |
| **INV-01** · Configurar stock mínimo por producto y sucursal | Inventario operativo · Backend / BD | Daniel · Revisa Ale | Por Hacer · Alta | `CAT-06` | Un rol autorizado configura el mínimo sin cambiar el saldo ni el historial de otras sucursales. | Próxima entrega de Productos e Inventarios. |
| **INV-02** · Diseñar la vista de alertas y conteo físico | Inventario operativo · Diseño | Elia · Revisa Ale | Por Hacer · Alta | `CAT-06` | La maqueta distingue producto, lote, existencia y mínimo. Incluye cantidades contadas, diferencia y motivo. | Usar los flujos y prototipos del caso de estudio. |
| **INV-03** · Mostrar alertas cuando la existencia llega al mínimo | Inventario operativo · Frontend | Elia · Revisa Daniel | Backlog · Alta | `INV-01`, `INV-02` | Un producto entra a la lista al alcanzar o quedar por debajo del mínimo de la sucursal. Validar qué saldo disparará la alerta con la propietaria. | Evidencia al completar la tarea. |
| **INV-04** · Registrar conteos físicos y diferencias por lote | Inventario operativo · Full stack | Ale · Revisa Daniel | Backlog · Alta | `INV-02`, `NAV-01` | El almacenero registra saldo contado, saldo del sistema y diferencia auditable en la sucursal. Un conteo aún abierto no altera stock. | Evidencia al completar la tarea. |
| **INV-05** · Aplicar ajustes aprobados por diferencias de conteo | Inventario operativo · Backend / BD | Daniel · Revisa Ale | Backlog · Crítica | `INV-04` | Un ajuste autorizado mueve el kardex una sola vez, conserva lote y responsable, y protege reservas y saldos. | Evidencia al completar la tarea. |
| **INV-06** · Consultar lotes vencidos y próximos a vencer | Inventario operativo · Frontend | Elia · Revisa Daniel | Backlog · Media | `CAT-06`, `NAV-01` | Filtrar lotes por sucursal y vencimiento, diferenciando vencidos, bloqueados y disponibles. | Evidencia al completar la tarea. |
| **INV-07** · Registrar y confirmar salidas por merma | Inventario operativo · Full stack | Daniel · Revisa Ale | Backlog · Alta | `INV-05`, `INV-06` | Una merma indica lote, cantidad y motivo. La confirmación descuenta una sola vez y registra auditoría. | Evidencia al completar la tarea. |
| **SEG-02** · Validar la matriz de Administrador, Vendedor y Almacenero | Organización y seguridad · QA | Elia · Revisa Ale | Backlog · Alta | `NAV-01` | Las pantallas, URLs y operaciones son consistentes con el rol y sucursal. Probar que Almacén no recibe datos de costos sin permiso. | Evidencia al completar la tarea. |

### Iteración 3 · Ventas y ventas fraccionadas

POS conectado, registro de cobro y comprobante interno.

| ID y tarea | Módulo y tipo | Responsable y revisión | Estado y prioridad | Dependencias | Criterio de aceptación | Cierre, evidencia o siguiente paso |
| --- | --- | --- | --- | --- | --- | --- |
| **POS-00** · Integrar servicio transaccional de ventas y cobro | Punto de venta · Backend / BD | Ale | Completado · Crítica | `BD-01` | El backend registra venta, pago y salida FEFO en una transacción con idempotencia y comprobante interno. | 2026-12-10 · [Integrado a main por PR #7. La pantalla operativa sigue pendiente.](https://github.com/Kryrav/G_Plantilla/commit/919ccc8) |
| **POS-01** · Conectar búsqueda y carrito al catálogo y stock reales | Punto de venta · Frontend | Elia · Revisa Ale | Backlog · Alta | `INV-03`, `INV-05`, `POS-00` | La pantalla muestra los productos vendibles de la sucursal y permite buscar por nombre o código. | Evidencia al completar la tarea. |
| **POS-02** · Validar cantidades fraccionadas por unidad, peso y volumen | Punto de venta · Full stack | Daniel · Revisa Elia | Backlog · Alta | `POS-01`, `TSK-003` | Una venta de cantidad decimal usa su factor y precisión, calcula el importe y descuenta unidades base correctas. | Evidencia al completar la tarea. |
| **POS-03** · Registrar cobro y mostrar comprobante interno | Punto de venta · Full stack | Ale · Revisa Daniel | Backlog · Crítica | `POS-02`, `CAJ-01` | Confirmar pago en caja abierta, actualizar existencias una vez y mostrar folio y comprobante interno. | Evidencia al completar la tarea. |
| **POS-04** · Validar venta de mostrador de inicio a fin | Punto de venta · QA | Elia · Revisa Daniel | Backlog · Alta | `POS-03` | Probar venta normal, fraccionada, stock insuficiente, reintento y conciliación con caja. Referencia CP06, CP07 y CP12. | Evidencia al completar la tarea. |

### Iteración 4 · Pedidos anticipados

Registro, reserva, seguimiento, entrega y cancelación.

| ID y tarea | Módulo y tipo | Responsable y revisión | Estado y prioridad | Dependencias | Criterio de aceptación | Cierre, evidencia o siguiente paso |
| --- | --- | --- | --- | --- | --- | --- |
| **PED-00** · Integrar estados y catálogos de pedidos y pagos | Pedidos anticipados · Backend / BD | Daniel | Completado · Alta | `ORG-01` | Los estados y catálogos de pedidos y pagos se administran y sirven de base para el seguimiento. | 2026-12-09 · [Aporte de dev_dani integrado por PR #7.](https://github.com/Kryrav/G_Plantilla/commit/3372294) |
| **PED-01** · Integrar servicios de reserva y cancelación | Pedidos anticipados · Backend / BD | Ale | Completado · Alta | `PED-00`, `BD-01` | La reserva verifica stock por lote y la cancelación libera cantidades con trazabilidad. | 2026-12-10 · [Commit 919ccc8](https://github.com/Kryrav/G_Plantilla/commit/919ccc8) |
| **PED-02** · Registrar pedidos y datos del cliente cuando corresponda | Pedidos anticipados · Full stack | Ale · Revisa Elia | Backlog · Alta | `PED-01`, `POS-04` | Guardar cliente cuando corresponda, líneas, fecha de solicitud y entrega estimada. Referencia CP08. | Evidencia al completar la tarea. |
| **PED-03** · Gestionar pendientes, entrega y cancelación | Pedidos anticipados · Full stack | Daniel · Revisa Ale | Backlog · Alta | `PED-02` | Validar transiciones de estado, consumir reserva al entregar y liberar en cancelación según las reglas del pedido. | Evidencia al completar la tarea. |
| **PED-04** · Validar cada transición y el efecto sobre el stock | Pedidos anticipados · QA | Elia · Revisa Daniel | Backlog · Alta | `PED-03` | Probar pedido creado, reservado, entregado y cancelado y verificar que otro módulo respete las reservas. | Evidencia al completar la tarea. |

### Iteración 5 · Control de caja

Apertura, ingresos y egresos, arqueo e historial.

| ID y tarea | Módulo y tipo | Responsable y revisión | Estado y prioridad | Dependencias | Criterio de aceptación | Cierre, evidencia o siguiente paso |
| --- | --- | --- | --- | --- | --- | --- |
| **CAJ-00** · Integrar backend de turno, apertura y cierre de caja | Caja y arqueo · Backend / BD | Ale | Completado · Crítica | `ORG-01` | Los servicios vinculan operador, sucursal, turno y terminal y calculan el saldo esperado y la diferencia. | 2026-12-10 · [La apertura básica en pantalla es dependencia del POS.](https://github.com/Kryrav/G_Plantilla/commit/919ccc8) |
| **CAJ-01** · Conectar la apertura de caja al punto de venta | Caja y arqueo · Frontend | Elia · Revisa Ale | Backlog · Crítica | `CAJ-00` | Un vendedor autorizado abre caja con turno, terminal y monto inicial. La caja activa queda disponible para cobrar. Referencia CP09. | Evidencia al completar la tarea. |
| **CAJ-02** · Registrar ingresos y egresos menores con motivo | Caja y arqueo · Full stack | Daniel · Revisa Ale | Backlog · Alta | `CAJ-01` | Cada movimiento identifica la sesión abierta, importe, concepto y responsable y se suma al saldo esperado. | Evidencia al completar la tarea. |
| **CAJ-03** · Conectar arqueo, cierre e historial de diferencias | Caja y arqueo · Full stack | Ale · Revisa Elia | Backlog · Alta | `CAJ-02` | Registrar efectivo contado, comparar saldo, mostrar faltantes o sobrantes y conservar el historial. Referencia CP10. | Evidencia al completar la tarea. |
| **CAJ-04** · Validar el arqueo con cobros y movimientos menores | Caja y arqueo · QA | Elia · Revisa Daniel | Backlog · Alta | `CAJ-03`, `POS-04` | El efectivo esperado es inicial más ingresos menos egresos. La diferencia es contado menos esperado. | Evidencia al completar la tarea. |

### Iteración 6 · Reportes e integración

Consultas, aceptación y preparación del despliegue.

| ID y tarea | Módulo y tipo | Responsable y revisión | Estado y prioridad | Dependencias | Criterio de aceptación | Cierre, evidencia o siguiente paso |
| --- | --- | --- | --- | --- | --- | --- |
| **DOC-01** · Centralizar guías de instalación, módulos y base de datos | Reportes e integración · Documentación | Ale | Completado · Media | — | El índice de MD_Docs conecta las guías de instalación, seguridad, módulos y modelos de referencia. | 2026-12-12 · [Commit 58c1f9a](https://github.com/Kryrav/G_Plantilla/commit/58c1f9a) |
| **REP-01** · Generar reporte de ventas por periodo y sucursal | Reportes e integración · Full stack | Ale · Revisa Elia | Backlog · Alta | `POS-04` | Los totales se reconcilian con las ventas de la sucursal y se filtran por fechas. Referencia CP11. | Evidencia al completar la tarea. |
| **REP-02** · Generar reportes de movimientos y existencias | Reportes e integración · Full stack | Daniel · Revisa Elia | Backlog · Alta | `INV-07` | El reporte consolida entradas, salidas y saldos por producto, sucursal y periodo con trazabilidad. | Evidencia al completar la tarea. |
| **REP-03** · Generar reporte de caja y diferencias | Reportes e integración · Full stack | Daniel · Revisa Ale | Backlog · Alta | `CAJ-04` | La consulta permite verificar aperturas, ingresos, egresos, cierres y diferencias por periodo y operador. | Evidencia al completar la tarea. |
| **QA-01** · Completar criterios de aceptación y casos del proyecto | Reportes e integración · Documentación | Elia · Revisa Daniel | Por Hacer · Alta | — | Cruzar el documento base con el tablero y completar el detalle de RF01–RF14 y CP01–CP12, registrando evidencias. | El documento base menciona los RF de forma general. |
| **QA-02** · Ejecutar regresión y aceptación con el kiosco | Reportes e integración · QA | Elia · Revisa Ale | Backlog · Crítica | `SEG-02`, `PED-04`, `REP-01`, `REP-02`, `REP-03`, `QA-01` | Ejecutar los casos de negocio con la propietaria y documentar resultado, incidencias y aceptación de las operaciones. | Evidencia al completar la tarea. |
| **LIB-01** · Preparar instalación y capacitación operativa | Reportes e integración · Despliegue | Ale · Revisa Daniel | Backlog · Alta | `QA-02` | Validar versiones del entorno destino, respaldo, restauración, permisos iniciales y recorrido de capacitación. | Evidencia al completar la tarea. |

### Trabajo complementario · Apariencia institucional

Portada informativa y configuración de identidad.

| ID y tarea | Módulo y tipo | Responsable y revisión | Estado y prioridad | Dependencias | Criterio de aceptación | Cierre, evidencia o siguiente paso |
| --- | --- | --- | --- | --- | --- | --- |
| **WEB-01** · Publicar portada institucional y selector de apariencia | Apariencia institucional · Frontend | Ale | Completado · Baja | `ORG-01` | La institución dispone de una portada informativa y un editor con vista previa y publicación institucional. | 2026-12-08 · [Commit 9ec8afe](https://github.com/Kryrav/G_Plantilla/commit/9ec8afe) |

## 3. Configuración y formatos

### Equipo

| Desarrollador | Nombre corto | Rama | Responsabilidad de referencia |
| --- | --- | --- | --- |
| Rene Alejandro Vásquez Vare | Ale | `dev_ale` | Integración Laravel, seguridad, catálogo y abastecimiento |
| Elia Flores Bartolome | Elia | `Ely` | Diseño, interfaz, documentación funcional y pruebas de aceptación |
| Daniel Alejandro Mollinedo Ureña | Daniel | `dev_dani` | Modelo de datos, migraciones, integridad y servicios comerciales |

El equipo registra el enlace al commit o PR y las pruebas al cerrar cada tarea. La revisión distingue los incrementos validados localmente de los publicados, como NAV-01. [Rama dev_ale](https://github.com/Kryrav/G_Plantilla/tree/dev_ale) · [Integración comercial PR #7](https://github.com/Kryrav/G_Plantilla/pull/7) · [Versionado del proyecto](VERSIONADO.md).

### Catálogos del registro

| Campo | Valores |
| --- | --- |
| Proyecto | Kiosco Mi Negrita · NaraServices |
| Responsables y revisores | Rene Alejandro Vásquez Vare, Elia Flores Bartolome, Daniel Alejandro Mollinedo Ureña |
| Prioridades | Crítica, Alta, Media, Baja |
| Estados | Backlog, Por Hacer, En Progreso, En Revisión, Completado |
| Tipos | Backend / BD, Frontend, Full stack, Diseño, QA, Documentación, Despliegue |
| Módulos | Organización y seguridad, Personal, Inventario operativo, Catálogo maestro, Abastecimiento, Punto de venta, Pedidos anticipados, Caja y arqueo, Reportes e integración, Apariencia institucional |

### Criterios de paso

| Estado | Cuándo entra | Qué entrega |
| --- | --- | --- |
| Backlog | Se identifica una necesidad o pendiente. | Alcance, dependencias y criterio de aceptación. |
| Por Hacer | El equipo selecciona una tarea que puede iniciar. | Responsable y siguiente paso definidos. |
| En Progreso | El responsable comienza el trabajo. | Cambios, pruebas y evidencias para revisión. |
| En Revisión | El responsable presenta el resultado. | Observaciones atendidas y evidencia de integración o validación. |
| Completado | La tarea tiene cierre técnico respaldado. | Evidencia y fecha de cierre consultables. |

### Alcance del caso

El documento del kiosco excluye facturación electrónica, tienda virtual transaccional, pasarelas de cobro automáticas, operación totalmente offline y migración automatizada de registros históricos en papel. El POS usa un comprobante interno. [Documento base del Kiosco Mi Negrita](https://docs.google.com/document/d/1ySITyhI8OYy4Op2QmzHGHDeNvuOv4U2J/edit).

## 4. Flujo por módulo

Los resúmenes se calculan sobre todas las tareas. El avance técnico se obtiene dividiendo las tareas completadas entre el total de cada grupo.

### Avance por iteración

| Grupo | Backlog | Por Hacer | En Progreso | En Revisión | Completado | Total | Avance técnico |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 · Usuarios y autenticación | 0 | 0 | 0 | 0 | 6 | 6 | 100,0 % |
| 2 · Productos e inventarios | 6 | 2 | 0 | 1 | 13 | 22 | 59,1 % |
| 3 · Ventas y ventas fraccionadas | 4 | 0 | 0 | 0 | 1 | 5 | 20,0 % |
| 4 · Pedidos anticipados | 3 | 0 | 0 | 0 | 2 | 5 | 40,0 % |
| 5 · Control de caja | 4 | 0 | 0 | 0 | 1 | 5 | 20,0 % |
| 6 · Reportes e integración | 5 | 1 | 0 | 0 | 1 | 7 | 14,3 % |
| Complementaria · Apariencia institucional | 0 | 0 | 0 | 0 | 1 | 1 | 100,0 % |

### Avance por módulo

| Grupo | Backlog | Por Hacer | En Progreso | En Revisión | Completado | Total | Avance técnico |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Organización y seguridad | 1 | 0 | 0 | 0 | 3 | 4 | 75,0 % |
| Personal | 0 | 0 | 0 | 0 | 3 | 3 | 100,0 % |
| Inventario operativo | 5 | 2 | 0 | 0 | 2 | 9 | 22,2 % |
| Catálogo maestro | 0 | 0 | 0 | 0 | 8 | 8 | 100,0 % |
| Abastecimiento | 0 | 0 | 0 | 1 | 3 | 4 | 75,0 % |
| Punto de venta | 4 | 0 | 0 | 0 | 1 | 5 | 20,0 % |
| Pedidos anticipados | 3 | 0 | 0 | 0 | 2 | 5 | 40,0 % |
| Caja y arqueo | 4 | 0 | 0 | 0 | 1 | 5 | 20,0 % |
| Reportes e integración | 5 | 1 | 0 | 0 | 1 | 7 | 14,3 % |
| Apariencia institucional | 0 | 0 | 0 | 0 | 1 | 1 | 100,0 % |

### Carga por desarrollador

| Grupo | Backlog | Por Hacer | En Progreso | En Revisión | Completado | Total | Avance técnico |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Rene Alejandro Vásquez Vare | 6 | 0 | 0 | 1 | 22 | 29 | 75,9 % |
| Elia Flores Bartolome | 9 | 2 | 0 | 0 | 1 | 12 | 8,3 % |
| Daniel Alejandro Mollinedo Ureña | 7 | 1 | 0 | 0 | 2 | 10 | 20,0 % |

### Orden de las próximas entregas

1. **Inventario operativo.** Revisar NAV-01, configurar mínimos INV-01 y validar el diseño INV-02. Completar alertas, conteos, ajustes y mermas con INV-03 a INV-07.
2. **POS y ventas fraccionadas.** Reutilizar POS-00 y habilitar la apertura básica CAJ-01 antes del cobro. Completar POS-01 a POS-04.
3. **Pedidos anticipados.** Aprovechar los estados y las reservas con PED-00 y PED-01, y completar registro, entrega, cancelación y verificación en PED-02 a PED-04.
4. **Caja y arqueo.** Desarrollar ingresos y egresos, conectar arqueo y cierre y verificar diferencias en CAJ-02 a CAJ-04.
5. **Reportes e integración.** Completar reportes por periodo, el recorrido de aceptación con la propietaria, la instalación y la capacitación.

### Casos de aceptación del documento base

| Caso | Validación de negocio | Tarea relacionada |
| --- | --- | --- |
| CP01–CP02 | Aceptar credenciales válidas y rechazar contraseñas incorrectas. | SEG-01 |
| CP03 | Dar de alta un producto con sus datos obligatorios. | TSK-001 |
| CP04 | La recepción aumenta las existencias. | ABA-02 |
| CP05 | La salida autorizada reduce el saldo y queda en el kardex. | INV-05, INV-07 |
| CP06–CP07 | Una venta válida actualiza el stock y se bloquea una venta superior al saldo vendible. | POS-04 |
| CP08 | Guardar el pedido anticipado con productos, cantidades, fechas y cliente cuando corresponda. | PED-02 |
| CP09–CP10 | Registrar el monto inicial y calcular saldo y diferencia al cerrar caja. | CAJ-01, CAJ-03 |
| CP11 | El reporte de ventas corresponde al periodo elegido. | REP-01 |
| CP12 | Inventario refleja el efecto de la venta registrada. | POS-04, QA-02 |

## Referencias operativas

- [Guía de catálogo](../Modulos/README_CATALOGO.md) y [guía de compras y recepciones](../Modulos/README_ABASTECIMIENTO.md).
- [Reglas de inventario y kardex](../Base_de_Datos/README_INVENTARIO.md) y [diseño de lotes, caducidad y mermas](../Base_de_Datos/PROPUESTA_LOTES_CADUCIDAD_MERMAS.md).
- [Integración de caja, ventas, pedidos e inventario](../Base_de_Datos/README_COMERCIAL.md).
- [Hoja de seguimiento original](https://docs.google.com/spreadsheets/d/1Bbz-G0Nduipbsp4R-mLHGBbd1uVcslR1pNTWOowqPMM/edit). Las cuatro páginas previas están disponibles como referencia de origen.
