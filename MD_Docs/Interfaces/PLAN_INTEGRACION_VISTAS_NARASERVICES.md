# Plan de integración de vistas en NaraServices

## Uso en la instalación actual

La primera entrega incorpora las tres vistas de demostración. Desde `APP`, ejecuta `php artisan migrate` para registrar los módulos y `npm run build` para compilar los recursos. En PowerShell se puede usar `npm.cmd run build`. El administrador encuentra Catálogo y Abastecimiento en **Inventario**, y Operación comercial en **Comercial**. Para cambiar el estilo, abre **Configuración → Parámetros**, previsualiza la alternativa y pulsa **Guardar estilo**.

## Primera entrega

Incorporar las tres maquetas comerciales al panel interno de NaraServices como vistas de demostración. El equipo podrá recorrer las pantallas desde el menú, probar sus interacciones y revisar el diseño en escritorio y móvil. Las rutas se conservarán y cada pantalla llevará la etiqueta **Vista previa · Datos de ejemplo** mientras utilice datos de muestra.

La base de Laravel ya tiene roles, sucursales, navegación y esquema de inventario. Las tres pantallas introducidas por el PR #6 sirven HTML con datos de muestra y usan JavaScript para filtros, pestañas y cálculos en el navegador. La entrega visual aprovechará esa base y preparará los puntos de conexión para una segunda etapa. [Rutas actuales](../../APP/routes/web.php) · [Esquema de inventario](../Base_de_Datos/README_INVENTARIO.md)

## Opciones de diseño

La primera entrega ofrecerá dos estilos para **Catálogo de productos**, **Abastecimiento** y **Operación comercial**. Ambos usan las mismas vistas Blade y las mismas interacciones.

| Opción | Diseño y colores |
| --- | --- |
| **Original · Mi Negrita** | Conserva el diseño incorporado en el PR #6. Mantiene el verde `#176B50`, el naranja `#F4A340`, las superficies claras, el aspecto de tarjetas y pestañas, las etiquetas de estado y la tipografía tal como se presentan en la maqueta actual. |
| **Identidad NaraServices** | Adapta las tres pantallas al panel institucional. Usa sus colores base, verde azulado `#137C74` y azul oscuro `#142536`, además de su tipografía, superficies, botones y campos. Los avisos de inventario mantienen señales claras para disponible, bajo y crítico. |

El estilo **Original · Mi Negrita** es el predeterminado. En **Configuración → Parámetros → Estilo de módulos comerciales**, quien cuente con permiso institucional de edición puede abrir la vista previa y activar **Comparar ambos estilos**. La comparación muestra el mismo módulo en ambas paletas y permite elegir el ancho. Las vistas aparecen juntas cuando hay espacio y se apilan en pantallas estrechas. **Guardar estilo** aplica la opción seleccionada para toda la institución. La preferencia se registra en `interfaz.tema_comercial` y en la auditoría existente. La apariencia del sitio público se gestiona desde **Sitio web → Apariencia**.

Las variables de color se aplican dentro de las tres pantallas. En el estilo original, el verde identifica las acciones principales y el naranja resalta avisos de atención. En NaraServices, el verde azulado identifica las acciones y el azul acompaña los estados informativos. Los estados conservan sus etiquetas, con gris para inactividad y rojo para errores o existencias críticas. [Estilos actuales](../../APP/resources/css/modules/commercial-theme.css) · [Configuración de parámetros](../../APP/config/plantilla.php)

## Menú y orden de implementación

| Orden | Ubicación propuesta | Ruta | Alcance visual |
| --- | --- | --- | --- |
| 1 | Inventario → Catálogo de productos | `/catalogo-productos` | Categorías, unidades, proveedores, productos y presentaciones. Consultas de existencias y kardex con filtros de ejemplo. Organizar el detalle para poder mostrar luego saldos por lote y vencimiento. |
| 2 | Inventario → Abastecimiento | `/abastecimiento` | Separar el documento de compra de la recepción física. Mostrar cabecera, renglones, factor de conversión, cantidad en unidad base y detalle de entradas. Incorporar en la recepción los campos de lote y vencimiento requeridos por el producto de ejemplo. |
| 3 | Comercial → Operación comercial | `/operacion-comercial` | Caja, clientes, POS, ventas y pagos, pedidos y reservas, y devoluciones como pestañas. Permitir filtros, consulta de ejemplos y edición local del carrito de prueba. |

Catálogo va primero porque abastecimiento utiliza productos, unidades y presentaciones. Operación comercial reutilizará estos conceptos y, al pasar a datos reales, necesitará disponibilidad por sucursal.

## Etapas de la primera entrega

| Etapa | Trabajo | Criterio de aceptación |
| --- | --- | --- |
| 1. Integrar el panel y los estilos | Mantener `layouts.panel` y sus componentes de marca, barra superior, sucursal activa y acento por rol. Encapsular los estilos de las maquetas dentro de `.mn-module`, definir las dos variantes y agregar el selector institucional con vista previa. Consolidar el control del menú móvil en `sidebar-navigation.js`. | Una instalación sin preferencia muestra el diseño original. Ambas variantes funcionan en escritorio y móvil con la misma navegación. Una pulsación abre o cierra el menú móvil y el foco vuelve al botón al cerrarlo con Escape. |
| 2. Registrar rutas y permisos | Registrar los tres módulos, sus capacidades y las entradas de menú mediante una migración de datos para instalaciones existentes. Replicar la configuración en la carga inicial. Proteger cada ruta con el permiso de lectura del módulo usando el Gate existente. Mantener la búsqueda y agrupación del menú actual. | La navegación muestra los módulos autorizados y destaca la vista activa. Una cuenta autenticada sin permiso recibe `403` al abrir la ruta directamente. |
| 3. Adaptar las tres maquetas | Trabajar en el orden de la tabla. Separar las secciones Blade que necesiten mantenimiento independiente. Organizar los ejemplos para que cada vista pueda recibir datos desde un controlador en la siguiente etapa. Usar una moneda coherente en las muestras de NaraServices y dejar el tratamiento fiscal para la configuración de ventas. | Las pestañas, filtros, detalles y cálculos locales funcionan. Cada pantalla distingue los datos de muestra de la sucursal real del encabezado. Los botones que impliquen guardar, cobrar o aprobar se muestran como acciones de demostración deshabilitadas o con una simulación identificada. |
| 4. Revisar en local | Aplicar la migración de registro de módulos sobre una base de desarrollo, compilar los recursos de Vite y revisar los tres recorridos con las cuentas de prueba. Comparar el comportamiento con el panel existente. | El repositorio incorpora las vistas a una instalación que ya tiene usuarios y permisos. Los ejemplos comerciales permanecen en la interfaz y la revisión cubre acceso directo, navegación y diseño adaptable. |

### Acceso inicial

- Capacidad propia por módulo. Conceder inicialmente `r` de alcance global al rol `administrador` para revisar las tres pantallas. El resto de los roles conserva sus asignaciones actuales hasta que se decida qué consultas o funciones requiere cada uno.
- Mantener los indicadores `w`, `u` y `d` desactivados para esta entrega. Alinear la migración y `DatabaseSeeder` para que una instalación nueva tenga el mismo permiso inicial que una existente. Los registros ya configurados por un administrador se conservan al volver a ejecutar el seeder.
- Cuando se conecten datos, Catálogo podrá separar el catálogo general de las existencias por sucursal. Recepciones, kardex y caja deberán resolver el ámbito en el servidor. Las cuentas con alcance de sucursal consultarán la sucursal activa y asignada. Operaciones sobre otra sucursal requerirán el permiso y contexto correspondientes.

[Configuración de módulos](../../APP/config/plantilla.php) · [Servicio de acceso](../../APP/app/Services/AccesoUsuario.php) · [Navegación del panel](../../APP/app/Services/NavegacionPanel.php) · [Registro previo de un módulo](../../APP/database/migrations/2026_12_08_120000_registrar_modulo_sitio_web.php)

### Archivos previstos

| Área | Archivos |
| --- | --- |
| Vistas | `APP/resources/views/panel/catalogo-productos.blade.php`, `abastecimiento.blade.php` y `operacion-comercial.blade.php`, con parciales Blade si ayudan a separar las pestañas. |
| Estilos e interacción | `APP/resources/css/app.css`, `APP/resources/css/modules/`, `APP/resources/js/app.js`, `APP/resources/js/sidebar-navigation.js` y `APP/resources/js/modules/`. |
| Selector de estilo | `APP/resources/views/panel/parameters.blade.php`, `APP/config/plantilla.php` y el flujo existente de parámetros institucionales. |
| Menú, permisos y rutas | `APP/routes/web.php`, `APP/config/plantilla.php`, `APP/database/seeders/DatabaseSeeder.php` y una migración nueva en `APP/database/migrations/` para registrar los módulos. |

## Aceptación en local

1. El administrador entra por **Inventario** y **Comercial**. Un usuario sin permisos no ve los enlaces y recibe `403` al abrirlos directamente. Una visita sin sesión se dirige al acceso.
2. En los tres módulos se mantiene visible el contexto de sucursal y rol. Todas las pestañas y controles de consulta se pueden usar con teclado. En móvil las tablas se desplazan dentro de su contenedor y los formularios se apilan.
3. Catálogo permite consultar sus cuatro secciones y probar los filtros. Abastecimiento diferencia compra de recepción y permite revisar los campos de lote y vencimiento. Operación comercial permite recorrer las seis pestañas y recalcular el carrito de muestra.
4. Las simulaciones tienen un rótulo visible y sus interacciones de ejemplo no crean productos, entradas, ventas, movimientos ni clientes. Recargar restablece el estado de los ejemplos.
5. Se revisan el dashboard, institución, empleados, seguridad, perfil y apariencia pública después de compilar. El menú, las fichas y los formularios existentes conservan su comportamiento y estilo.
6. El estilo original reproduce la apariencia actual de las tres maquetas. El administrador puede comparar ambas variantes antes de guardar, aplicar NaraServices a los tres módulos y volver al original. La selección se conserva al recargar y queda registrada en auditoría. Una cuenta sin permiso institucional de edición recibe `403` si intenta guardarla directamente.

## Integración de datos posterior

| Entrega | Dependencias y resultado |
| --- | --- |
| Catálogo en consulta y mantenimiento | Consultar categorías, proveedores, productos y presentaciones reales. Incorporar estados vacíos, búsquedas paginadas y permisos de edición cuando existan sus validaciones. Resolver cómo se administran las unidades de medida antes de habilitar su mantenimiento. |
| Recepción e inventario | Conectar primero las entradas físicas con el esquema actual. Registrar cabecera, detalles, lotes y movimientos en una transacción con la cuenta responsable. Diferenciar saldo físico de saldo vendible y habilitar la consulta de vencimientos, mermas y reversiones. Diseñar los documentos de compra de la maqueta por separado y vincularlos a la recepción cuando se apruebe su modelo. |
| Operación comercial | Definir primero los flujos de caja, clientes y ventas. Implementar después pagos, pedidos, reservas y devoluciones con sus permisos, auditoría y reglas de stock. Parametrizar moneda e impuestos y acordar facturación antes de activar operaciones reales. |

[Reglas de inventario y actualización](../Base_de_Datos/README_INVENTARIO.md) · [Propuesta de lotes y mermas](../Base_de_Datos/PROPUESTA_LOTES_CADUCIDAD_MERMAS.md) · [Plan del sitio público](PLAN_SITIO_WEB_APARIENCIA.md)
