# Propuesta de configuraciones y administración

## Propuesta para el panel

Usar **Configuración** como un punto de entrada a los ajustes existentes de NaraServices. Cada tarjeta lleva al recurso que administra ese dato y comprueba el permiso de su destino. La interfaz muestra la institución y el alcance del valor cuando el usuario puede cambiar de sucursal. [Arquitectura de organización y seguridad](../../Organizacion_y_Seguridad/propuesta_base_organizacion_seguridad_laravel.md) · [Definiciones de parámetros](../../../APP/config/plantilla.php).

La revisión de EasyPOS identificó 17 accesos en Configuración. Los parámetros generales, catálogos y datos técnicos se adaptan según el alcance y los procesos de nuestro proyecto. [Demo EasyPOS](https://easypos-demo.onrender.com/login).

## Opciones revisadas

| Accesos de EasyPOS | Qué se vio | Decisión para NaraServices |
| --- | --- | --- |
| **Mi Empresa** | Nombre, dirección, número, teléfono, correo, sitio web y logo. | Usar la ficha de Institución y sus contactos como fuente de identidad. Mostrar acceso a vista previa de apariencia web para quien tenga ese permiso. |
| **Sucursales** | Alta y consulta por nombre. | Enlazar al módulo actual de Sucursales y a Terminales. Aprovechar el contexto activo para los ajustes locales. |
| **Categorías** | Alta y consulta por nombre. | Enlazar a Categorías del catálogo maestro. Las modificaciones se hacen en su formulario y con sus permisos. |
| **Unidades de Medida** | Nombre, abreviatura, tipo, conversión y decimales para peso, volumen y longitud. | Enlazar a Unidades de medida. Mantener las cantidades de cajas y packs en Presentaciones. Evaluar precisión y tipos de unidad antes de extender el maestro. |
| **Moneda** | Edición del símbolo visible. | Empezar con formato institucional de moneda y símbolo. El formato cambia la presentación del importe. Las transacciones en varias monedas, el tipo de cambio y su historial requerirían un diseño propio. |
| **Impuestos** | Nombre y tasa con alcance por equipo o caja. | Diseñar reglas fiscales cuando se defina la integración de facturación. Las diferencias por sucursal o terminal tendrán un alcance explícito y su vigencia se asociará al documento emitido. |
| **Editar Factura** | Títulos A4, 80 mm y 50 mm, textos de encabezado y pie con opciones de visibilidad. | Adoptar primero una plantilla de ticket interno con vista previa. Vincular el logo y los datos de Institución. Tratar la representación de documentos fiscales junto con su integración. |
| **Descargar Plantilla**, **Importar Productos**, **Generar Barcode**, **Generar Catálogo PDF** | Acciones para gestionar datos del catálogo e imprimir o exportar. | Ubicar la carga masiva, las etiquetas y el PDF en Catálogo maestro con los permisos de los recursos correspondientes. |
| **BD/Red Local** | SQLite en el equipo o MariaDB compartida. Se muestran datos de conexión, prueba, administración del servidor y migración. | Operar con una base central para las cajas que comparten inventario. Mantener la conexión y el despliegue en la configuración del servidor. Usar una configuración de pruebas aislada para validar migraciones. |
| **Restaurar Backup**, **Descargar Backup (SQLite)**, **Descargar Backup (MariaDB)** | Accesos diferenciados por motor. | Documentar respaldo, verificación de restauración y recuperación para el equipo de despliegue. Incluir la base y los archivos privados vinculados, como fotos y logos. [Guía de volcados locales](../../Base_de_Datos/VOLCADOS_LOCALES.md). |
| **Reset de datos**, **Eliminar Tablas** | Acciones de mantenimiento visibles en el menú. | Reservar reinicio y recuperación para entornos de prueba o procedimientos de administración de infraestructura. Los documentos operativos se corrigen mediante sus flujos de anulación. |

Los nombres y campos corresponden a la interfaz de la demo. Las acciones de carga, descarga, restauración, migración y eliminación se evaluaron por sus accesos y textos visibles.

## Alcance de cada ajuste

| Alcance | Datos apropiados | Cómo resolver el valor |
| --- | --- | --- |
| **Institución** | Identidad, formato, tema comercial, reglas comunes y diseño de ticket. | Usar el valor institucional de la sesión. `interfaz.tema_comercial` es un ejemplo existente sin anulación por sucursal. |
| **Sucursal** | Zona horaria, ajustes operativos autorizados y preferencias locales aprobadas. | Aplicar el valor de sucursal cuando el parámetro admite anulación local. Si falta, usar el institucional. |
| **Terminal** | Impresora, ancho del ticket interno y preferencias de captura en caja. | Resolver con la terminal de la caja abierta. Este alcance es una propuesta para el módulo de Terminales. |
| **Infraestructura** | Motor, conexión a base de datos y respaldos. | Administrar mediante configuración de despliegue y procedimientos documentados. |

Para cada parámetro nuevo, definir tipo, valor inicial, ámbito, rango y responsable. Mostrar el valor efectivo y de dónde proviene. Las modificaciones protegidas pasan por el flujo de autorización ya usado en Parámetros, con registro del solicitante, aprobador y fecha. Al incorporar una nueva resolución por institución, verificar las sucursales y terminales a las que el usuario tiene acceso. [Servicio de parámetros](../../../APP/app/Services/Parametros.php).

## Fases verificables

1. **Accesos a ajustes existentes.** Agrupar Institución, Sucursales, Terminales, Parámetros, Apariencia y Seguridad. Verificar que cada rol pueda llegar solo a los destinos permitidos.
2. **Ajustes de operación en caja.** Definir formato de importes y ticket interno. Abrir dos sucursales o terminales de prueba y verificar sus valores efectivos.
3. **Configuración fiscal.** Elegir la modalidad con el responsable del negocio, diseñar parámetros y comprobantes, y validar la integración frente a la documentación del SIN. [Información técnica del SIAT](https://siatinfo.impuestos.gob.bo/index.php/informacion/generalidades-sfvl).
4. **Mantenimiento.** Probar recuperación en una instalación de ensayo con volcado y archivos vinculados. Verificar saldos y documentos recuperados antes de aplicar un cambio en producción.

[Apariencia e iconos](01_UI_UX_E_ICONOS.md) · [Funcionalidad](02_FUNCIONALIDAD.md) · [Ventas](04_VENTAS.md)
