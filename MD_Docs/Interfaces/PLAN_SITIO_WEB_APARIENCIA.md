# Plan de implementación del sitio web y su apariencia

La primera entrega agrega **Sitio web → Apariencia** al panel de Laravel. Una persona autorizada puede elegir el estilo visual y el formato de la página, revisar la combinación en escritorio y móvil y publicar la portada institucional en `/`. Las vistas de catálogo visual y técnico sirven para evaluar el diseño mientras se integra el inventario. El sitio dispone de imágenes y textos locales para responder cuando la base de datos esté fuera de servicio.

## Uso en la instalación actual

Las etapas 1 y 2 están implementadas en `APP`. La migración `2026_12_08_120000_registrar_modulo_sitio_web.php` registra el menú y el permiso inicial de administración. Para actualizar otra instalación, compila los recursos con `npm run build` y aplica las migraciones con `php artisan migrate` desde `APP`. Abre **Sitio web → Apariencia**, elige una paleta y el formato **Portada institucional**, revisa la vista previa y pulsa **Publicar**. El botón **Ver sitio publicado** abre la portada que reciben los visitantes.

El editor incluye el estilo institucional original además de las cinco paletas de la maqueta. Las imágenes y las cinco fuentes, con sus licencias, se sirven desde archivos locales. La opción **Mostrar contacto institucional** publica los datos de contacto de la ficha institucional. El logo se sirve en la portada pública después de publicar la apariencia. Las tarjetas de catálogo disponibles en el editor usan referencias locales.

En **Contenido de portada** puedes editar el título y la descripción y elegir una imagen de la biblioteca. Los campos de texto vacíos toman los valores de la ficha institucional. **Según la paleta** utiliza la imagen asociada al estilo seleccionado. En **Secciones visibles** puedes activar o desactivar Misión y Visión, el contacto y la muestra. Los cambios aparecen en la vista previa mientras editas. **Descartar cambios** restaura la versión publicada y **Publicar** guarda el conjunto de ajustes.

Las etapas 3 y 4 quedan pendientes de conectar los servicios de inventario y de venta con la web. El esquema integrado ya incluye catálogo, abastecimiento, lotes, vencimientos y mermas. [Reglas de inventario](../Base_de_Datos/README_INVENTARIO.md)

## Punto de partida

En `dev_ale`, `/` muestra la portada institucional y Laravel ya tiene datos de institución, logo, permisos, menú y auditoría. Las migraciones de catálogo y abastecimiento de `dev_dani` se integraron al proyecto. [Rutas actuales](../../APP/routes/web.php) · [Configuración de módulos](../../APP/config/plantilla.php) · [Revisión de inventario](../Base_de_Datos/README_INVENTARIO.md)

`front_model` reúne cinco estilos que comparten cabecera, portada, secciones destacadas y catálogo. Las fichas, precios, pedidos y reservas de la maqueta son de referencia. El sitio se construiría con Blade y Vite, tomando de la maqueta los estilos, la estructura y las imágenes seleccionadas. [Modelos y paletas](../../DOCS/front_model/src/data/stores.ts) · [Composición de las plantillas](../../DOCS/front_model/src/App.tsx) · [Imágenes](../../DOCS/front_model/src/assets/images)

## Estilos y formatos

| Estilo | Fondo · superficie · acento | Tipografía de títulos |
| --- | --- | --- |
| Computadoras | `#0D1015` · `#161C24` · `#2563EB` | Outfit |
| Abarrotes | `#F7F9F5` · `#EDF2EA` · `#1B5E3C` | Fraunces |
| Ferretería | `#F3F4F6` · `#FFFFFF` · `#B84B14` | Archivo |
| Hoteles | `#F6F5F2` · `#FFFFFF` · `#1E3A5F` | Playfair Display |
| Academia | `#F5F7FA` · `#FFFFFF` · `#0F6E6E` | Bricolage Grotesque |

Cada estilo define variables CSS para fondo, superficies, texto, botones, bordes y foco. La proporción 60/30/10 de la maqueta sirve de guía para distribuir los colores. Durante la implementación se comprobará el contraste del texto, los enlaces y los controles de cada paleta.

| Formato | Secciones y uso | Primera entrega |
| --- | --- | --- |
| Institucional | Encabezado con logo y nombre, portada, servicios o descripción, contacto público y acceso al sistema. | Vista previa y publicación. |
| Catálogo visual | Portada, destacados, categorías y cuadrícula con tarjetas que priorizan las imágenes. | Vista previa con ejemplos identificados. |
| Catálogo técnico | Portada compacta, búsqueda, filtros y fichas que priorizan especificaciones y presentaciones. | Vista previa con ejemplos identificados. |

La paleta y el formato se eligen de forma independiente. Por ejemplo, el verde de Abarrotes puede combinarse con la portada institucional o con el catálogo técnico. Hoteles y Academia aportan opciones visuales desde la primera entrega. Sus funciones de reservas y matrículas corresponden a módulos futuros si se incorporan al proyecto.

## Configuración y publicación

1. El editor abre **Sitio web → Apariencia** y ve la selección publicada. El permiso de consulta permite abrir el editor y previsualizar. Publicar requiere permiso de edición de alcance institucional.
2. Elige estilo y formato y alterna entre escritorio y móvil. La vista previa renderiza las mismas vistas Blade del sitio con valores temporales. Usa solo identificadores del catálogo permitido y se sirve como una vista privada que no se guarda en caché.
3. **Publicar** valida la combinación y la versión de la configuración. El servicio registra el cambio y su auditoría en una transacción. Si dos personas publican desde la misma versión, la segunda recibe un aviso para recargar antes de sobrescribir.
4. `/` lee la versión publicada para la institución. Los cambios de apariencia se aplican juntos. La portada institucional puede optar por mostrar una sección de referencia claramente identificada. Los formatos completos de catálogo se habilitan para publicar al conectar datos reales.

Usar la tabla `configuracion` y el modelo `Parametro` con `clave = sitio_web.apariencia`, `id_institucion` explícito, `id_sucursal = null` y `tipo_dato = json`. La columna `version` existente controla las actualizaciones. Una instalación sin selección publicada usa la portada institucional con su estilo predeterminado. [Esquema de configuración](../../APP/database/migrations/0001_01_01_000000_create_foundation_tables.php) · [Modelo Parametro](../../APP/app/Models/Parametro.php) · [Servicio de auditoría](../../APP/app/Services/Auditoria.php)

```json
{
  "tema": "abarrotes",
  "formato": "institucional",
  "titulo_portada": null,
  "descripcion_portada": null,
  "imagen_portada": null,
  "mostrar_mision_vision": true,
  "mostrar_muestra_publica": false,
  "mostrar_contacto": false
}
```

La versión inicial de la sección de referencia está desactivada en la web pública. El editor puede activarla de forma explícita en la portada institucional. La etiqueta **Contenido de referencia** acompaña las imágenes y fichas de muestra, que omiten compras, reservas y pedidos. Para la identidad real, usar el nombre, eslogan y logo institucionales, junto con los datos de contacto que se definan como públicos. El logo público se sirve por una ruta que resuelve únicamente ese recurso institucional. [Servicio de logo](../../APP/app/Services/LogoInstitucional.php) · [Logo del panel](../../APP/app/Http/Controllers/InstitucionController.php)

## Comportamiento según el estado de los datos

| Estado | Vista pública | Respuesta |
| --- | --- | --- |
| Portada institucional activa y catálogo pendiente de integración | Portada con identidad institucional. La sección de referencia aparece si fue publicada. | `200` |
| Catálogo real habilitado y con productos | Productos publicados, precios y disponibilidad de la sucursal definida para la web. | `200` |
| Catálogo real habilitado y consulta correcta sin productos | Mismo diseño con el mensaje «Próximamente publicaremos nuestro catálogo». | `200` |
| Base inaccesible o tablas esperadas de un módulo habilitado indisponibles | Portada de respaldo con imagen y textos locales y aviso de indisponibilidad temporal. | `503` para que el navegador, el monitoreo y los buscadores distingan el fallo temporal. |

```mermaid
flowchart TD
    A[Visita al sitio público] --> B{Configuración accesible}
    B -->|No disponible| R[Portada local de respaldo]
    B -->|Disponible o sin selección guardada| C{Catálogo real habilitado}
    C -->|Pendiente| I[Portada institucional con muestra opcional]
    C -->|Habilitado| D[Consultar catálogo publicado]
    D -->|Con productos| P[Catálogo real]
    D -->|Vacío| V[Catálogo vacío]
    D -->|Indisponible| R
```

### Portada de respaldo

- Registrar la entrada pública con middleware que no inicie sesión ni consulte el contexto del panel. La plantilla de respaldo utiliza textos locales, archivos compilados y una imagen incluida en `APP/public/sitio-web/referencia/`. La configuración de referencia se entrega con el código para que esté disponible incluso con una instalación incompleta. [Arranque de Laravel](../../APP/bootstrap/app.php) · [Configuración de sesiones](../../APP/config/session.php)
- Usar un tiempo de espera de conexión acotado y registrar las incidencias de infraestructura en un canal que pueda escribir sin la base. La respuesta temporal muestra un aviso breve y se sirve sin caché. Los fallos inesperados siguen el manejo de errores de Laravel y se investigan a partir del registro.
- Distinguir un módulo pendiente de habilitar de un módulo habilitado con tablas faltantes. La primera condición se resuelve leyendo la configuración del sitio, la segunda indica un problema de instalación o despliegue. Una consulta exitosa que devuelve cero productos representa un catálogo vacío.
- Aprovechar el estilo predeterminado durante la caída. Al recuperar la conexión, la siguiente visita vuelve a leer la selección publicada. Los flujos de carrito y compra, cuando existan, confirman el precio y el saldo en el servidor antes de aceptar la operación.

## Etapas y entregables

| Etapa | Trabajo | Resultado verificable |
| --- | --- | --- |
| 1. Portada y recursos | Crear el layout público y las variables CSS de las cinco paletas. Preparar una portada con el contenido institucional, imágenes propias de referencia y estado de respaldo. | La portada se puede renderizar con las cinco paletas y los recursos de respaldo están incluidos en el despliegue. |
| 2. Editor y publicación | Registrar **Sitio web → Apariencia**, implementar permisos de consulta y publicación, vista previa móvil y de escritorio, guardado institucional y auditoría. | Una persona autorizada publica la portada y el cambio aparece en una visita pública. Los formatos de catálogo se pueden comparar en el editor. |
| 3. Datos de catálogo | Integrar catálogo publicado, fotos, presentaciones, precios y disponibilidad por sucursal cuando las migraciones y servicios de inventario estén disponibles en la rama objetivo. Habilitar la publicación de los formatos de catálogo. | El sitio distingue productos disponibles, catálogo vacío e indisponibilidad temporal. El saldo excluye unidades bloqueadas, vencidas o ya comprometidas según las reglas de inventario acordadas. |
| 4. Compra | Integrar carrito, clientes, pedidos y validaciones de precio y disponibilidad en el servidor cuando existan los módulos de venta. | Los pedidos corresponden a productos reales, precios vigentes y existencias verificadas. |

Las etapas 1 y 2 componen la primera entrega. La elección de sucursal para consultar disponibilidad pública se define en la etapa 3. La web no tomará como sucursal pública la sucursal activa de un empleado. [Propuesta de lotes, caducidad y mermas](../Base_de_Datos/PROPUESTA_LOTES_CADUCIDAD_MERMAS.md)

## Archivos previstos para la primera entrega

| Tipo | Ruta dentro de `APP` | Responsabilidad |
| --- | --- | --- |
| Nuevo | `config/sitio_web.php` | Paletas, formatos válidos, modo de publicación habilitado y contenido de respaldo. |
| Nuevos | `app/Http/Controllers/SitioWebController.php` y `app/Http/Controllers/AparienciaWebController.php` | Resolver la portada pública y, en el panel, el editor, la vista previa y la publicación. |
| Nuevos | `app/Http/Requests/PublicarAparienciaWebRequest.php` y `app/Services/AparienciaWeb.php` | Validar identificadores, gestionar la versión y persistir los cambios con auditoría. |
| Nuevos | `resources/views/layouts/sitio-web.blade.php`, `resources/views/sitio-web/` y `resources/views/panel/apariencia-web.blade.php` | Layout público, formatos, vista de respaldo y pantalla de administración. |
| Nuevos | `resources/css/sitio-web.css`, `resources/js/apariencia-web.js` y `public/sitio-web/` | Estilos, interacción del editor, imágenes de referencia y fuentes con sus licencias. |
| Nueva | `database/migrations/*_registrar_modulo_sitio_web.php` | Registrar módulo, menú y permisos en instalaciones existentes. La apariencia utiliza la tabla `configuracion`. |
| Nuevo | `routes/sitio-web.php` | Definir las rutas públicas de lectura con su grupo de middleware. |
| Modificados | `bootstrap/app.php` y `routes/web.php` | Registrar el grupo de rutas públicas y definir las rutas protegidas de apariencia dentro del panel. |
| Modificado | `config/plantilla.php` | Declarar el módulo para el catálogo y el seeder de instalaciones nuevas. |
| Modificado | `app/Http/Controllers/ParametrosController.php` | Excluir la clave de apariencia de la lista genérica que hoy muestra valores simples. |
| Modificado | `vite.config.js` | Compilar los recursos públicos y cargar el código del editor en su propia vista. |

## Criterios de aceptación de la primera entrega

- Las cinco paletas se pueden comparar en escritorio y móvil. Al cambiar solo la paleta se mantienen las secciones y al cambiar el formato se mantiene la paleta elegida.
- La selección de vista previa se descarta al salir sin publicar. La web pública lee el último valor guardado y las vistas de catálogo de referencia permanecen en el editor.
- Un usuario autorizado puede publicar y el evento queda en auditoría. Una cuenta sin permiso de publicación recibe una denegación aunque envíe la solicitud directamente. Una edición concurrente conserva la última publicación válida.
- Con el catálogo aún sin integrar, la portada carga con su marca. Si se publicó la sección de referencia, cada ficha se identifica como muestra.
- Con el motor de datos detenido, incluso al visitar con una cookie de sesión existente, la entrada pública muestra la portada de respaldo y carga la imagen local. Al recuperar la conexión vuelve a mostrar el diseño publicado.
- El texto, el foco y la navegación por teclado son legibles en cada paleta y el sitio se adapta a pantallas estrechas.
