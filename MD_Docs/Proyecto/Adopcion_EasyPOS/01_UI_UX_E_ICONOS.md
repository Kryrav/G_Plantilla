# Adopción de mejoras visuales e iconos en NaraServices

## Alcance

El panel usa Laravel 13, Blade, Livewire 4, Vite, Tailwind CSS 4 y estilos propios. Los módulos comerciales tienen las variantes **Original** y **NaraServices**. Productos ya incluye tarjetas con datos, miniaturas, filtros, ficha, vistas adaptadas a móvil y ejemplos en el formulario. La mejora consiste en extender los patrones que ya funcionan y darles una iconografía consistente. [Dependencias PHP](../../../APP/composer.json) · [Dependencias frontend](../../../APP/package.json) · [Guía de estilo comercial](../../Interfaces/PLAN_INTEGRACION_VISTAS_NARASERVICES.md).

EasyPOS aporta referencias de interacción como accesos agrupados, indicadores visibles de estado, búsqueda en contexto, foto durante el alta y carrito junto al catálogo. La propuesta usa la paleta, la tipografía y los controles de NaraServices. [Demo revisada el 13 de diciembre de 2026](https://easypos-demo.onrender.com/login).

## Qué adoptar

| Superficie | Mejora en NaraServices | Resultado esperado |
| --- | --- | --- |
| Menú lateral | Añadir un icono coherente por acceso, conservar el nombre del módulo y destacar la sección activa. Mostrar texto al expandir el menú y un nombre accesible al contraerlo. | Identificar Productos, Compras e Inventario sin perder la estructura de permisos. |
| Página de módulo | Colocar junto al título una acción principal como **Nuevo producto**. Usar tarjetas cuando haya un indicador útil o un filtro al que navegar. | Las cuatro tarjetas de Productos siguen abriendo el catálogo completo, activos, inactivos y productos sin foto. |
| Listados | Alinear importes y cantidades, conservar filtros y página al regresar, y mostrar estado con texto y color. Colocar las acciones poco frecuentes bajo un menú etiquetado cuando falte espacio. | La lectura rápida funciona también con nombres largos y desde móvil. |
| Registro y edición | Agrupar campos por tarea, conservar la vista previa de foto y dejar ejemplos al lado de unidad, costo, precio y vencimiento. Mantener los errores junto al campo y asociados al control. | El usuario distingue **Bs 120,00 por caja** en Abastecimiento y **Bs 5,00 por lata** en la ficha. |
| Selectores | Aplicar búsqueda en Producto, Presentación y Proveedor. Usar el selector nativo para Estado, Tipo de precio y otras listas cortas. | El usuario puede escribir parte del nombre o un código y confirmar una opción con el teclado. |
| Punto de venta | En escritorio, colocar búsqueda y resultados junto al carrito. En móvil, permitir alternar entre el catálogo y el carrito manteniendo cantidad de renglones y total visibles. | El cajero identifica la presentación, su precio y el contexto de caja antes de cobrar. |
| Alertas | Usar el aviso breve para confirmaciones, mensajes persistentes en campos inválidos y el diálogo existente para acciones que requieren confirmación. | Cada mensaje aparece donde el usuario puede actuar. [Guía de notificaciones](../../Interfaces/NOTIFICACIONES.md). |

## Bibliotecas compatibles

| Biblioteca | Decisión | Integración |
| --- | --- | --- |
| **Lucide**, paquete `lucide` | Recomendación principal para iconos. Tiene un paquete oficial para JavaScript y permite importar únicamente los iconos usados. | Añadir vía npm en `APP`, compilar con Vite y centralizar el catálogo de iconos. Usar `data-lucide` con un conjunto explícito en `createIcons`. Para contenido recreado por Livewire, inicializar el contenedor afectado al actualizarse. [Guía oficial](https://lucide.dev/guide/lucide/getting-started) · [Licencia](https://lucide.dev/license). |
| **Tabler Icons**, paquete `@tabler/icons` | Alternativa si el equipo prefiere su estilo. | Usar una selección de SVG desde componentes Blade. Elegir una familia principal para que el grosor y el tamaño sean coherentes. [Documentación de SVG](https://docs.tabler.io/icons/static-files/svg). |
| **Tom Select**, paquete `tom-select` | Recomendación para selectores con búsqueda. | Inicializar solo los `<select>` marcados y conservar el valor y la validación del formulario. Usar las opciones cargadas para catálogos acotados y consultas remotas para Productos y Presentaciones cuando el volumen lo justifique. [Configuración](https://tom-select.js.org/docs/) · [Búsqueda remota](https://tom-select.js.org/examples/remote/). |
| **SweetAlert2**, dependencia instalada | Reutilizar los avisos y confirmaciones existentes. | Usar la configuración de `resources/js/notifications.js` y los componentes Blade del panel. [Dependencia instalada](../../../APP/package.json) · [Documentación](https://sweetalert2.github.io/). |

Vite ya carga los puntos de entrada de CSS y JavaScript mediante Blade. Los recursos del panel se empaquetarán con la aplicación para usar el mismo conjunto de estilos en ambas variantes comerciales. [Guía de Vite para Laravel 13](https://laravel.com/php/docs/13.x/vite).

## Iconos propuestos

| Acción o módulo | Icono de Lucide | Etiqueta |
| --- | --- | --- |
| Inicio y resumen | `layout-dashboard` | Inicio |
| Productos, categorías y unidades | `package`, `tags`, `ruler` | Productos, Categorías, Unidades de medida |
| Presentaciones y almacén | `package-open`, `warehouse` | Presentaciones, Recepciones |
| Compras y ventas | `clipboard-list`, `shopping-cart` | Compras, Punto de venta |
| Selección de sucursal | `store` | Sucursal activa |
| Seguridad y ajustes | `shield-check`, `settings` | Roles y permisos, Configuración |
| Buscar, filtrar y escanear | `search`, `list-filter`, `scan-barcode` | Buscar, Filtrar, Escanear código |
| Crear, consultar y editar | `plus`, `eye`, `pencil` | Nuevo, Ver ficha, Editar |
| Historial y fotografías | `history`, `image` | Historial de precios, Foto |
| Guardar y quitar del carrito | `save`, `x` | Guardar, Quitar del carrito |

Usar un tamaño de referencia de **18–20 px** en navegación y **16–18 px** en acciones de tabla. El color responde al tema y al estado del control. El texto visible o el nombre accesible identifica la acción y el icono decorativo se oculta al lector de pantalla. [Catálogo de Lucide](https://lucide.dev/icons) · [Guía de accesibilidad](https://lucide.dev/how-to/accessibility).

## Orden de implementación y validación

1. Aplicar el conjunto inicial de iconos al menú y a las acciones de Productos. Comprobar foco visible, lectura con el menú contraído y que cada enlace conserva su destino y permiso.
2. Integrar el selector de Presentaciones en Compras y el de Producto en Presentaciones. Comprobar búsqueda, navegación con flechas, selección con Enter, cierre con Escape y reinicio de renglones. [Patrón de combobox de W3C](https://www.w3.org/WAI/ARIA/apg/patterns/combobox/).
3. Aplicar los mismos controles al POS operativo cuando esté conectado al servicio de ventas. Verificar escritorio y móvil, ambos temas y los roles autorizados.
4. Compilar con `npm.cmd run build` desde `APP` y ampliar el recorrido de `npm.cmd run test:browser -- comercial.spec.js` para cubrir las vistas intervenidas.

[Propuesta funcional](02_FUNCIONALIDAD.md) · [Configuración](03_CONFIGURACION.md) · [Ventas](04_VENTAS.md)
