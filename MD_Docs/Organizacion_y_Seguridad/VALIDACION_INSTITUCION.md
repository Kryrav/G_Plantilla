# Validación de la administración institucional

Prioridad 1 de la primera entrega. Rama de desarrollo: dev_ale.

La administración institucional permite consultar y actualizar la identidad de la institución de esta instalación, cargar su logo y administrar sus contactos. La identidad se comparte con las sucursales; el rol y los permisos determinan quién puede modificarla.

## Preparar el entorno

En APP ejecutar las migraciones y compilar los recursos:

```powershell
php artisan migrate --no-interaction
npm.cmd run build
```

La migración complete_institution_profile agrega campos opcionales de identidad y presentación y una versión para detectar ediciones simultáneas. Conserva los registros existentes. La instalación local ya tiene aplicada esta migración.

Abrir [Institución](http://127.0.0.1:8013/institucion) e ingresar con una cuenta administrativa. También se puede entrar desde Organización → Institución. Las instrucciones de acceso están en [guía de Laravel](../Instalacion/README_LARAVEL.md).

## Recorrido de aceptación

| Paso | Qué probar | Resultado esperado |
| --- | --- | --- |
| 1 | Consultar la ficha de la institución | Se ven nombre, código, sigla, datos de contacto, información institucional y logo o iniciales |
| 2 | Abrir Editar institución | Aparece una cabecera tipo perfil con logo, nombre, accesos a Identidad, Contacto y ubicación y Presentación, y una barra de guardado persistente |
| 3 | Cambiar nombre, razón social, contacto y presentación; guardar | Se confirma el guardado y los datos aparecen en la ficha |
| 4 | Recargar la página y abrir el dashboard | Los datos persisten; el nombre y el logo se reflejan en el espacio institucional del menú |
| 5 | Seleccionar un PNG, JPG o WEBP válido | Se ve la previsualización; aún no cambia el logo guardado |
| 6 | Guardar el logo y recargar | El logo se carga desde el servidor y sigue visible |
| 7 | Editar otro dato sin seleccionar un nuevo archivo | Se conserva el logo anterior |
| 8 | Sustituir el logo | Se muestra la imagen nueva; la anterior se retira del almacenamiento después de confirmar el guardado |
| 9 | Marcar Retirar el logo actual y guardar | Aparecen las iniciales como alternativa y se retira el archivo anterior |
| 10 | Cambiar datos y seleccionar un logo, luego Cancelar | No se guardan los cambios ni el archivo seleccionado |
| 11 | Dejar vacío el nombre o ingresar un correo o URL inválidos | Se muestran errores y los datos anteriores permanecen intactos |
| 12 | Intentar cargar SVG, un archivo de texto, una imagen mayor a 2 MB o con dimensiones fuera del rango | El servidor rechaza el archivo sin modificar datos ni dejar archivos guardados |
| 13 | Enviar manualmente una solicitud que cargue y retire el logo a la vez | El servidor rechaza la combinación; la interfaz con JavaScript evita seleccionar ambas acciones |
| 14 | Abrir el formulario en dos pestañas y guardar primero desde una | El formulario antiguo de la otra pestaña no puede sobrescribir el cambio; exige recargar |
| 15 | Ingresar como operador y abrir /institucion o intentar actualizar por URL | Se deniega el acceso con 403 |
| 16 | Consultar con un rol que tenga solo lectura institucional | Puede consultar, pero no editar ni cargar archivos |
| 17 | Abrir Auditoría y filtrar operación institucion.actualizar | Se identifica el actor y se ven los valores anteriores y posteriores, incluida la acción sobre el logo |
| 18 | Crear un contacto institucional válido y otro con correo inválido | Se guarda y audita el válido; el inválido no se crea |
| 19 | Abrir la ficha y el formulario en móvil | Se puede navegar y guardar sin desbordamiento horizontal |

Para el rol de consulta se requiere lectura del módulo Institución, capacidad organization con alcance global y ninguna bandera de edición. El rol Operador de sucursal existente no tiene ese acceso institucional.

La imagen admite hasta 2 MB y entre 32 y 2000 píxeles de ancho y alto. Se vuelve a codificar como imagen raster y se guarda con un nombre generado. Los archivos permanecen en almacenamiento privado y se sirven a usuarios autenticados; no requiere storage:link. Los usuarios de sucursal pueden ver la identidad visual de su espacio sin obtener permiso de edición institucional.

El estado de la institución y la ruta interna del logo no se modifican mediante campos arbitrarios del formulario. La interfaz administra una institución por instalación; la creación de otras instituciones no está habilitada en este incremento.

## Comprobaciones automáticas

Desde APP:

```powershell
php artisan test --compact --filter=InstitucionTest
php artisan test --compact
npm.cmd run build
npm.cmd run test:browser
```

InstitucionTest verifica el guardado, la auditoría, los permisos, la lectura, la normalización del código, el manejo completo del logo y los errores de validación. También comprueba que un fallo de auditoría revierta los datos y retire el archivo nuevo, que un formulario obsoleto no sobrescriba cambios y que repetir los seeders no duplique una institución cuyo código fue editado.

Los archivos se validan por contenido, extensión, tamaño y dimensiones; una imagen disfrazada con extensión php se rechaza. La prueba de recodificación comprueba que se elimine contenido adjunto a una imagen. También se verifica el escape del texto institucional y el rechazo de rutas arbitrarias de archivos.

Las pruebas PHP usan SQLite en memoria y almacenamiento de logos simulado. Las pruebas de navegador usan otra SQLite y un directorio de logos propio de cada ejecución, separados de los datos y archivos de la aplicación local.

## Evidencia de navegador

El recorrido automatizado guarda capturas locales en APP/storage/app/private:

- institucion-validada.png: ficha con datos y logo de prueba guardados.
- institucion-movil.png: formulario y previsualización del logo en móvil.

Las capturas y las imágenes de prueba no se incorporan a Git. El recorrido se ejecuta sobre datos ficticios; la migración no cambia la identidad institucional del sistema local.

## Criterio para cerrar la prioridad

La prioridad se acepta cuando los recorridos de guardado, persistencia, logo, cancelación, permisos y auditoría funcionan y las pruebas indicadas pasan. La revisión manual permite confirmar además que los nombres, textos e identidad visual cumplen lo esperado para la institución real.

## Resultado de la verificación de este incremento

| Comprobación | Resultado |
| --- | --- |
| Suite PHP completa | 43 pruebas satisfactorias, 257 aserciones; incluye 19 casos institucionales |
| Navegador | Ocho recorridos satisfactorios en la suite y un caso adicional satisfactorio de formularios simultáneos |
| Presentación | Capturas de escritorio y móvil revisadas |
| Recursos | Compilación Vite satisfactoria |
| Laravel | Vistas y rutas compiladas correctamente; Composer válido |
| Base local | Migración aditiva aplicada correctamente, sin reinicializar los registros |

La cuenta, los datos y los archivos usados en los recorridos automáticos son de prueba. La aceptación de la identidad visual y del contenido real de la institución se realiza con el recorrido manual anterior.

## Actualización visual del editor institucional

El formulario adopta una presentación inspirada en los editores de perfiles de redes sociales: cabecera decorativa, logo circular con botón Cambiar logo, nombre y eslogan con vista previa, y tarjetas de información. Mantiene los colores del sistema. La cabecera es decorativa; la imagen que se administra sigue siendo el logo institucional.

En escritorio, los accesos a secciones aparecen a la izquierda; en móvil pasan a una fila sobre los campos. El acceso activo sigue la posición de lectura. La barra inferior mantiene disponibles Cancelar y Guardar institución e indica si existen cambios sin guardar. Restaurar los valores iniciales elimina el aviso de cambios pendientes. La vista previa no guarda información automáticamente.

Seleccionar un nuevo logo desmarca su retiro; marcar el retiro limpia el archivo seleccionado y muestra las iniciales. Desmarcarlo restaura la vista del logo guardado. Los errores del servidor, la versión de edición, la confirmación SweetAlert2 de retiro y las comprobaciones de autorización se conservan.

Se verifican 19 pruebas PHP institucionales con 136 aserciones y siete recorridos de navegador: guardado y ciclo del logo, archivo inválido, cancelación y navegación adaptable, acceso denegado, edición simultánea, validación visible y mensajes sin JavaScript. Las comprobaciones de ancho incluyen 320, 390 y 768 píxeles. Se revisan capturas de escritorio y móvil y pasan las compilaciones Vite y Blade. Los datos reales del sistema local no se modifican en estas pruebas.

Las capturas del editor se generan en `APP/storage/app/private/institucion-editor-escritorio.png` e `institucion-editor-movil.png`, fuera de Git. Los estilos están en `APP/resources/css/institution-editor.css` y la interacción en `APP/resources/js/institution-editor.js`. Este cambio no requiere dependencias nuevas ni migraciones.

## Ficha institucional con el mismo estilo del editor

La consulta en `/institucion` utiliza la misma cabecera decorativa, logo circular e identidad visual del editor. Presenta nombre, eslogan, estado institucional y accesos a Información general, Contacto y ubicación y Presentación. Las tarjetas agrupan código, sigla, información legal, contacto, descripción, misión y visión.

Las personas autorizadas pueden abrir el editor completo o ir directamente a una sección desde su tarjeta. Los permisos existentes también controlan el acceso a la administración de contactos. Las cuentas de solo lectura conservan la consulta sin controles de edición. El sitio web y el mapa se abren en otra pestaña únicamente para direcciones HTTP o HTTPS; los textos y los valores sin configurar mantienen su representación segura.

La cabecera compartida está en `APP/resources/views/institucion/cover.blade.php` y los estilos de consulta en `APP/resources/css/institution-profile.css`. No se agregan datos, dependencias ni migraciones.

Validación de la ficha: 19 pruebas PHP institucionales con 140 aserciones y cinco recorridos de navegador satisfactorios. Incluye escape de contenido, enlaces seguros, acceso de solo lectura, restricciones del operador, persistencia y ciclo del logo. Se comprobaron anchos de 320, 390 y 768 píxeles y la navegación a Presentación. Las capturas `institucion-perfil-escritorio.png` e `institucion-perfil-movil.png` se generan en `APP/storage/app/private`, con datos ficticios y fuera de Git. Pasan las compilaciones Vite y Blade, la revisión Pint del archivo de pruebas y git diff --check.
