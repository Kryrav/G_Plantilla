# Documentación y referencias del proyecto

La [propuesta de primera entrega](Organizacion_y_Seguridad/propuesta_base_organizacion_seguridad_laravel.md) define organización institucional, sucursales, parámetros, seguridad RBAC, navegación y auditoría. El código ejecutable está en [APP](../APP). La [guía de Laravel](Instalacion/README_LARAVEL.md) reúne los pasos de instalación y verificación.

La [bitácora de versionado](Proyecto/VERSIONADO.md) detalla los commits iniciales y el uso de main, v1 y dev_ale.

La [guía para aplicar migraciones](Instalacion/README_LARAVEL.md#aplicar-migraciones-en-una-instalación-existente) explica cómo actualizar dev_ale, comprobar la conexión, respaldar la base y verificar los cambios de estructura de una instalación existente.

La [validación de administración institucional](Organizacion_y_Seguridad/VALIDACION_INSTITUCION.md) describe cómo probar la prioridad 1: identidad, contactos, logo, permisos, persistencia y auditoría.

La [guía de notificaciones y confirmaciones](Interfaces/NOTIFICACIONES.md) documenta SweetAlert2, los avisos globales, las confirmaciones de acciones sensibles y la integración con Laravel y Livewire.

La propuesta de **Mi espacio por rol** incluye una [lámina comparativa](../DOCS/diseno-portal-personal/referencia-roles.png) y una [maqueta interactiva](../DOCS/diseno-portal-personal/maqueta.html). Abre el HTML en un navegador y alterna entre Administrador y Operador de sucursal para revisar el menú, los accesos y las secciones del portal con datos ficticios.

El [plan del sitio web y su apariencia](Interfaces/PLAN_SITIO_WEB_APARIENCIA.md) define las paletas de Front Models, la vista previa y publicación institucional, y la portada de respaldo cuando los datos están temporalmente indisponibles.

## Índice por tema

### Proyecto y versionado

- [Contexto del proyecto para asistentes de IA](Proyecto/agent.md)
- [Versionado y ramas de trabajo](Proyecto/VERSIONADO.md)
- [Adopción de EasyPOS en NaraServices](Proyecto/Adopcion_EasyPOS/01_UI_UX_E_ICONOS.md) · [Funcionalidad](Proyecto/Adopcion_EasyPOS/02_FUNCIONALIDAD.md) · [Configuración](Proyecto/Adopcion_EasyPOS/03_CONFIGURACION.md) · [Ventas](Proyecto/Adopcion_EasyPOS/04_VENTAS.md)

### Instalación y mantenimiento de Laravel

- [Instalación, migraciones y pruebas de Laravel](Instalacion/README_LARAVEL.md)

### Organización y seguridad

- [Arquitectura inicial, organización y seguridad RBAC](Organizacion_y_Seguridad/propuesta_base_organizacion_seguridad_laravel.md)
- [Validación de la administración institucional](Organizacion_y_Seguridad/VALIDACION_INSTITUCION.md)

### Base de datos

- [Esquema de inventario, kardex y reglas de integridad](Base_de_Datos/README_INVENTARIO.md)
- [Modelo de lotes, caducidad y mermas](Base_de_Datos/PROPUESTA_LOTES_CADUCIDAD_MERMAS.md)
- [Integración de caja, ventas, pedidos e inventario](Base_de_Datos/README_COMERCIAL.md)
- [Informe de migraciones comerciales de dev_dani](Base_de_Datos/INFORME_MIGRACIONES_DEV_DANI.md)
- [Volcados y restauración de la base local](Base_de_Datos/VOLCADOS_LOCALES.md)
- [Seeder de usuarios y personal](Base_de_Datos/README_PERSONAL_EXISTENTE.md)

### Guías de módulos

- [Uso del catálogo operativo](Modulos/README_CATALOGO.md)
- [Compras y recepciones de inventario](Modulos/README_ABASTECIMIENTO.md)

### Interfaces y apariencia

- [Integración de vistas y estilos de NaraServices](Interfaces/PLAN_INTEGRACION_VISTAS_NARASERVICES.md)
- [Sitio público y configuración de apariencia](Interfaces/PLAN_SITIO_WEB_APARIENCIA.md)
- [Notificaciones y confirmaciones](Interfaces/NOTIFICACIONES.md)

### Modelos de referencia

- [Ejecución del modelo Front Models](Modelos_de_Referencia/FRONT_MODEL.md)
- [Instalación y migraciones del modelo CleanMVC](Modelos_de_Referencia/BASE_DE_DATOS_CLEANMVC.md)
- [Historial de migraciones del modelo CleanMVC](Modelos_de_Referencia/MIGRACIONES_LEGACY_CLEANMVC.md)

## Referencias versionadas

| Ruta | Propósito |
| --- | --- |
| [Esquema original](../DOCS/db/esquema_01_diciembre.sql) | Estructura de las tablas del SQL de diciembre, sin registros ni credenciales |
| [Diagramas de base de datos](../DOCS/db/img_db) | Diagramas originales utilizados en el análisis |
| [Modelo PHP anterior](../DOCS/app_model) | Código del modelo PHP anterior como referencia; no es la aplicación Laravel |
| [Modelo frontend](../DOCS/front_model) | Modelo frontend descomprimido aportado como referencia visual; no forma parte de la compilación de APP |

El archivo DOCS/db/e_01_diciembre y el instalador DOCS/app_model/APP/Database/install.sql se conservan localmente y están excluidos de Git porque incluyen registros de usuarios y hashes de contraseñas. El archivo de reanudación de sesión ses.txt y el ZIP duplicado del modelo frontend también permanecen locales.

La copia de estructura contiene únicamente sentencias CREATE TABLE. No incluye INSERT, procedimientos, triggers, instrucciones DROP ni definidores de cuentas MySQL. Es una referencia de análisis; las migraciones de APP son la fuente del esquema de la aplicación nueva.

Las referencias anteriores no se ejecutan ni se importan automáticamente al instalar la plantilla.
