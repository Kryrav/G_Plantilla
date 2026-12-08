# Documentación y referencias del proyecto

La [propuesta de primera entrega](propuesta_base_organizacion_seguridad_laravel.md) define organización institucional, sucursales, parámetros, seguridad RBAC, navegación y auditoría. La aplicación ejecutable se encuentra en [APP](../APP/README.md).

La [bitácora de versionado](VERSIONADO.md) detalla los commits iniciales y el uso de main, v1 y dev_ale.

La [guía para aplicar migraciones](../APP/README.md#aplicar-migraciones-en-una-instalación-existente) explica cómo actualizar dev_ale, comprobar la conexión, respaldar la base y verificar los cambios de estructura de una instalación existente.

La [validación de administración institucional](VALIDACION_INSTITUCION.md) describe cómo probar la prioridad 1: identidad, contactos, logo, permisos, persistencia y auditoría.

La [guía de notificaciones y confirmaciones](NOTIFICACIONES.md) documenta SweetAlert2, los avisos globales, las confirmaciones de acciones sensibles y la integración con Laravel y Livewire.

La propuesta de **Mi espacio por rol** incluye una [lámina comparativa](diseno-portal-personal/referencia-roles.png) y una [maqueta interactiva](diseno-portal-personal/maqueta.html). Abre el HTML en un navegador y alterna entre Administrador y Operador de sucursal para revisar el menú, los accesos y las secciones del portal con datos ficticios.

El [plan del sitio web y su apariencia](PLAN_SITIO_WEB_APARIENCIA.md) define las paletas de Front Models, la vista previa y publicación institucional, y la portada de respaldo cuando los datos están temporalmente indisponibles.

## Referencias versionadas

| Ruta | Propósito |
| --- | --- |
| db/esquema_01_diciembre.sql | Estructura de las tablas del SQL de diciembre, sin registros ni credenciales |
| db/img_db | Diagramas originales utilizados en el análisis |
| app_model | Código del modelo PHP anterior como referencia; no es la aplicación Laravel |
| front_model | Modelo frontend descomprimido aportado como referencia visual; no forma parte de la compilación de APP |

El archivo db/e_01_diciembre y el instalador app_model/APP/Database/install.sql se conservan localmente y están excluidos de Git porque incluyen registros de usuarios y hashes de contraseñas. El archivo de reanudación de sesión ses.txt y el ZIP duplicado del modelo frontend también permanecen locales.

La copia de estructura contiene únicamente sentencias CREATE TABLE. No incluye INSERT, procedimientos, triggers, instrucciones DROP ni definidores de cuentas MySQL. Es una referencia de análisis; las migraciones de APP son la fuente del esquema de la aplicación nueva.

Las referencias anteriores no se ejecutan ni se importan automáticamente al instalar la plantilla.
