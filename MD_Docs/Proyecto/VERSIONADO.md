# Versionado inicial y ramas de trabajo

Fecha: 7 de diciembre de 2026. Repositorio: Kryrav/G_Plantilla. La aplicación ejecutable se encuentra en APP.

## Distribución de ramas

| Rama | Propósito | Punto inicial |
| --- | --- | --- |
| main | Versión principal integrada del proyecto | Primera base funcional y documentación de esta entrega |
| v1 | Referencia de la versión inicial del sistema | Mismo commit de main al crear la rama |
| dev_ale | Actualizaciones particulares de Ale | Última versión de main al crear la rama |

Las tres ramas comparten inicialmente el commit que incorpora esta bitácora. El detalle de identificación se consulta con git log o con las referencias remotas. No se genera un commit vacío para crear las ramas: crear una rama conserva el historial y los cambios ya guardados.

v1 conserva la referencia inicial. El trabajo posterior se realiza en dev_ale; su integración en main requiere revisar las diferencias y ejecutar las comprobaciones apropiadas al cambio.

## Commits de la versión inicial

### 702eff7 documentación de arquitectura y referencias

Asunto: docs(arquitectura): delimitar la primera entrega institucional y de seguridad.

Define el alcance de organización institucional, sucursales, parámetros, identidad, seguridad RBAC, navegación y auditoría. Documenta la adaptación de Fortify, Policies y Gates a persona, rol, permisos y rol_capacidad, además de las relaciones, restricciones y criterios de aceptación del esquema nuevo.

Incluye los diagramas y los modelos PHP y frontend aportados como referencias. Añade una copia de las 50 tablas del SQL de diciembre sin registros, procedimientos, triggers ni definidores de cuentas MySQL. El código de referencia no forma parte de la ejecución ni de la compilación de APP.

Añade reglas para conservar localmente el volcado con usuarios y hashes, el instalador legado con datos, los archivos de sesión, las credenciales locales, las dependencias descargadas, las cachés y el ZIP duplicado. Las referencias heredadas mantienen su formato original; las comprobaciones de espacios de este commit se aplican a la documentación y estructura nuevas.

### fb5fe62 aplicación Laravel de la primera entrega

Asunto: feat(app): implementar la base Laravel 13 de organización y seguridad RBAC.

Incorpora APP con Laravel 13, Fortify, Livewire, Tailwind y Vite, y fija las dependencias en los archivos de bloqueo de Composer y npm. Añade instalación local, creación de la base aislada y aprovisionamiento con contraseñas aleatorias y cambio inicial obligatorio.

Implementa institución, contactos, sucursales, terminales y asignaciones. Integra autenticación, recuperación, segundo factor, confirmación de información sensible, permisos CRUD, capacidades, alcances y revocación de sesiones. Incluye parámetros tipados, períodos administrativos, contador técnico, aprobación por otra persona y auditoría filtrada.

Añade la portada, el dashboard adaptable a móvil y las pantallas del menú administrativo. Documenta la instalación, las cuentas locales y el transporte de correo en modo log. La carga de logo y la importación automática del legado quedan como incrementos pendientes; las funcionalidades comerciales pertenecen a entregas posteriores.

### 80f3a64 pruebas y herramientas de verificación

Asunto: test(app): cubrir RBAC, parámetros protegidos y navegación de la primera entrega.

Incorpora 24 pruebas PHP de autenticación, estados, recuperación, segundo factor, confirmación para ver códigos de recuperación, permisos, alcances, asignaciones, revocación, parámetros, aprobaciones, auditoría, menú, roles y contador técnico.

Añade cuatro pruebas Playwright de portada, dashboard, cambio de sucursal, navegación, restricciones del operador, primer acceso y menú móvil. Sus fixtures utilizan SQLite aislada y un servidor temporal en el puerto 8014, sin modificar la base de la aplicación.

Incluye un ejecutor de navegador compatible con Windows y una comprobación sobre MySQL que valida InnoDB, unicidad de parámetros, huella JSON, aprobación e idempotencia. Esta última se limita a la base local g_plantilla_app y revierte sus cambios.

### Documentación de versionado

Asunto: docs(versionado): registrar la versión inicial y el flujo main v1 dev_ale.

Este commit incorpora la presente bitácora y sus enlaces desde la documentación general. Explica el propósito de las ramas, detalla los tres commits anteriores y establece cómo mantener dev_ale actualizada con main. Su hash se obtiene del historial para evitar que el documento dependa de su propio identificador.

## Validación de la base guardada

La implementación se verificó antes de este versionado mediante 24 pruebas PHP y cuatro pruebas de navegador satisfactorias. Se comprobó adicionalmente el control de confirmación para mostrar códigos de recuperación. También pasaron compilación Vite, validación de Composer, requisitos de plataforma, revisión Pint y compilación de vistas y rutas.

La comprobación local de MySQL confirmó 29 tablas InnoDB, la aprobación administrativa, la representación JSON, la idempotencia y la unicidad de parámetros institucionales. Sus modificaciones se revirtieron. La aplicación de prueba respondió HTTP 200.

Los comandos para reproducir las verificaciones y sus requisitos están en [guía de Laravel](../Instalacion/README_LARAVEL.md). Los resultados corresponden a la base inicial, no sustituyen la validación de cambios futuros.

## Actualizar dev_ale con main

Ejecutar desde la raíz del repositorio con los cambios propios guardados:

```powershell
git fetch origin
git switch dev_ale
git merge origin/main
```

Si aparecen conflictos, resolverlos, ejecutar las comprobaciones afectadas y documentar la resolución en el commit de integración. Se conserva el historial compartido, sin reescribir commits publicados.

Para publicar las actualizaciones particulares:

```powershell
git push origin dev_ale
```

## Contenido de los próximos commits

Cada commit debe indicar el cambio concreto en el asunto y explicar en el cuerpo:

1. El problema o necesidad que atiende.
2. Los cambios de comportamiento, datos o configuración.
3. Las verificaciones realizadas y sus límites.
4. La migración o configuración adicional, si el cambio la requiere.

Las contraseñas, tokens, .env, registros de sesión y bases con datos de usuarios se mantienen fuera del historial general del proyecto, salvo respaldos locales solicitados expresamente. Las migraciones y los seeders sin contraseñas fijas son la fuente reproducible de la estructura inicial.

## Respaldo local posterior en dev_ale

Asunto: chore(db): guardar el volcado local de g_plantilla_app en dev_ale.

Por solicitud expresa se incorpora al historial local de dev_ale un volcado de estructura y datos de la base configurada en APP. Incluye 29 tablas y 20 sentencias INSERT. Se documentan su fecha, tamaño, SHA-256, procedimiento de exportación y límites de la comprobación en [Volcados locales](../Base_de_Datos/VOLCADOS_LOCALES.md).

La exportación usa single-transaction y no modifica la base de origen. Este respaldo no se incorpora a main ni a v1 en esta actualización.

## Prioridad 1 administración institucional en dev_ale

Asunto: feat(institucion): completar identidad y logo con validación y auditoría.

Completa la ficha institucional, el formulario de identidad, contacto, ubicación, descripción, misión y visión, y el ciclo de carga, sustitución y retiro del logo. Una migración aditiva preserva los registros existentes y agrega los campos opcionales y la versión del formulario.

La imagen se valida por tipo, extensión, dimensiones y tamaño, se vuelve a codificar y se guarda de forma privada. El guardado y la auditoría se confirman en una transacción; los fallos revierten los datos y retiran el archivo nuevo. Las versiones impiden sobrescribir cambios desde formularios obsoletos. El seeder conserva la institución existente aunque se haya cambiado su código.

Añade 19 casos PHP institucionales y cinco recorridos de navegador, incluidos permisos, cancelación, persistencia, errores y dos pestañas simultáneas. La suite PHP completa pasa con 43 pruebas y 257 aserciones. Ocho recorridos de navegador y el caso adicional de edición simultánea resultaron satisfactorios. Se revisaron las capturas en escritorio y móvil y las compilaciones de recursos, vistas y rutas.

El detalle de aceptación está en [Validación institucional](../Organizacion_y_Seguridad/VALIDACION_INSTITUCION.md). La identidad real se conserva para que el usuario complete su revisión manual. El incremento pertenece a dev_ale.

## Notificaciones globales y confirmaciones en dev_ale

Asunto: feat(ui): integrar SweetAlert2 para avisos y acciones sensibles.

Sustituye los mensajes de éxito por toasts arriba a la derecha e incorpora avisos informativos para solicitudes protegidas y cambios de sucursal. Centraliza el estilo, la cola de mensajes, la deduplicación, el cierre accesible y las confirmaciones de acciones sensibles. Los mensajes se tratan como texto y las validaciones e instrucciones obligatorias permanecen visibles.

Añade confirmaciones para desactivaciones, restricción de usuarios, edición de permisos, revocación de sesiones, cambios de estado de gestiones, aprobación o rechazo, retiro del logo y desactivación del segundo factor. Conserva el botón elegido al enviar, evita envíos repetidos durante la confirmación y mantiene las comprobaciones de permisos, alcance y auditoría del servidor.

Integra errores operativos de Livewire 4 y Axios, y páginas seguras para HTTP 403, 419 y 500. Los errores 422 siguen en los formularios y no se reintentan peticiones fallidas. Corrige la revocación de la sesión propia para cerrar la autenticación e invalidar la sesión antes de redirigir al acceso.

Fija SweetAlert2 11.26.26 en package.json y su lockfile. No modifica el esquema ni requiere migraciones. Para otros entornos se ejecutan npm ci y npm run build. La guía de integración y revisión está en [Notificaciones y confirmaciones](../Interfaces/NOTIFICACIONES.md).

La validación incluye 51 pruebas PHP con 300 aserciones y 17 recorridos de navegador, ocho de ellos dedicados a notificaciones. Las pruebas usan bases SQLite aisladas y cuentas sintéticas. La suite de navegación espera la carga de JavaScript y la redirección del selector de sucursal antes de interactuar, evitando carreras entre navegaciones. También se revisan Pint, compilación Vite, compilación de vistas y capturas en escritorio y móvil.

## Editor institucional tipo perfil en dev_ale

Asunto: feat(institucion): rediseñar el editor como perfil institucional.

Reorganiza el formulario con una cabecera decorativa, logo circular editable y vista previa del nombre y eslogan, inspirados en la edición de perfiles de redes sociales. Se conservan los colores de la plantilla. La navegación por Identidad, Contacto y ubicación y Presentación se muestra a la izquierda en escritorio y sobre los campos en móvil. La barra inferior permanece accesible e indica cambios pendientes.

Separa estilos e interacción del editor en archivos propios. Restaura el estado del aviso al recuperar los valores iniciales y coordina la selección y el retiro del logo para evitar acciones contradictorias. El guardado sigue siendo explícito y conserva las rutas, campos, versión del formulario, errores, permisos y confirmación de retiro existentes. No requiere paquetes adicionales ni cambios de base de datos.

Amplía los recorridos institucionales existentes para comprobar la vista previa, el indicador de cambios, los estados del logo, el seguimiento de secciones y anchos de 320, 390 y 768 píxeles. Validación: 19 pruebas PHP institucionales con 136 aserciones; siete recorridos de navegador afectados; compilaciones Vite y Blade; revisión visual en escritorio y móvil; git diff --check. Las pruebas utilizan bases y archivos aislados. El detalle de revisión está en [Validación institucional](../Organizacion_y_Seguridad/VALIDACION_INSTITUCION.md).

## Ficha institucional tipo perfil en dev_ale

Asunto: feat(institucion): unificar ficha y editor con diseño de perfil.

Actualiza `/institucion` con cabecera compartida, logo circular, nombre, eslogan y estado, navegación hacia la información general, contacto y presentación, y tarjetas para los datos legales, descripción, misión y visión. Añade accesos de edición por sección y conserva su autorización en Laravel y la del acceso a contactos. Los enlaces del sitio web y mapa admiten únicamente HTTP y HTTPS, con apertura en otra pestaña.

Extrae la cabecera decorativa a una vista parcial usada por consulta y edición, y separa los estilos de consulta en institution-profile.css. Conserva los datos, formularios, rutas y reglas del servidor. No requiere paquetes nuevos ni migraciones.

Validación: 19 pruebas PHP institucionales con 140 aserciones, cinco recorridos de navegador, compilaciones Vite y Blade, revisión Pint de las pruebas y git diff --check. Se amplían las verificaciones de enlaces HTTP/HTTPS, escape de texto y protocolos no permitidos, y la revisión de la ficha en 320, 390 y 768 píxeles. Las capturas de escritorio y móvil usan datos ficticios. El detalle está en [Validación institucional](../Organizacion_y_Seguridad/VALIDACION_INSTITUCION.md).

## Listados y formularios de seguridad en dev_ale

Los listados de Usuarios y Roles incorporan búsqueda, filtros y tarjetas con conteos por estado. Usuarios distingue Activo, Pendiente e Inactivo y muestra el rol y la sucursal predeterminada. Roles identifica al Administrador y ofrece acceso directo a la matriz. La edición del rol propio se presenta como consulta.

Los formularios tienen navegación por secciones y una barra de guardado visible al desplazarse. Las terminales se agrupan por sucursal. Si la sucursal predeterminada o una terminal contradicen las asignaciones, el error se muestra en el formulario con los datos ingresados. La contraseña debe volver a ingresarse. En Roles, la matriz se agrupa por áreas y el atajo Solo lectura modifica las acciones de su grupo en el formulario. Los alcances se eligen en su propia sección.

El guardado mantiene las autorizaciones de Laravel, la auditoría, la revocación de sesiones y las confirmaciones existentes. Las pruebas cubren el alta con estado Pendiente, la conservación de asignaciones, la consulta del rol propio y la persistencia de permisos y alcance. Pasaron 51 pruebas PHP con 304 aserciones, seis recorridos de navegador, la compilación de Vite y la compilación de vistas Blade.

## Gestión de personal y separación de cuentas

La tabla anterior `persona` pasa a `usuario_interno` y conserva su clave histórica `id_persona` para mantener las referencias a las cuentas. La nueva `persona` guarda la identidad común. `empleado` vincula una ficha laboral a esa misma identidad. Los cargos de cuentas anteriores se conservan en fichas por confirmar, sin fechas ni códigos ficticios. El correo utilizado para recuperar el acceso sigue en la cuenta.

El módulo Empleados permite alta, búsqueda, edición, consulta de historial, baja y reingreso. Los permisos del panel controlan el acceso a la ficha y la gestión de cuentas. La baja revoca las sesiones, protege la cuenta propia y al administrador activo y registra el evento en la misma transacción. El reingreso permite revisar el acceso por separado.

Las migraciones se ensayaron restaurando el respaldo previo en una copia MySQL aislada y comparando tres cuentas y nueve referencias. La base local se comparó con los datos previos y quedaron registradas sus tres migraciones. El respaldo con datos se conserva en la carpeta privada de trabajo, fuera del historial Git.

Pasaron 53 pruebas PHP con 319 aserciones y 20 recorridos de navegador. Entre los casos nuevos están el alta laboral sin cuenta, la habilitación posterior, la revocación de sesiones, la protección del acceso del administrador y el reingreso con la cuenta inactiva. También pasaron la compilación de Vite y de vistas Blade.

## Foto y credencial del personal

La ficha laboral permite cargar, reemplazar y retirar una foto en almacenamiento privado. La imagen raster se vuelve a codificar y la revisión de foto evita que un formulario antiguo deshaga un cambio posterior. La auditoría registra el tipo de operación. Los reemplazos retiran la imagen anterior después del guardado.

Las fichas activas pueden generar una vista de impresión de 85,6 × 54 mm con la identidad institucional y los datos laborales del empleado. El permiso de impresión se concede inicialmente al Administrador. La validación incluye archivos inválidos, reemplazos, retiro, accesos y un PDF de una sola página generado por Chromium con medidas verificadas. La impresión física usa la escala del diálogo del navegador.

Pasaron 55 pruebas PHP con 357 aserciones, el recorrido de navegador de empleados con impresión, la compilación Vite y Blade, y la revisión Pint. Se aplicó la migración aditiva en MySQL local.

## Portal personal y sucursal activa en dev_ale

`/perfil` abre **Mi espacio** con las secciones Inicio, Información, Mi actividad y Seguridad. Inicio presenta tres accesos priorizados para Administrador y Operador de sucursal según los permisos y la visibilidad del menú. La actividad reciente sale de la auditoría de la propia cuenta. Los usuarios con permiso de aprobación global ven las solicitudes vigentes de otras cuentas. Los demás ven la sucursal activa y sus terminales asignadas.

El menú incluye un acceso directo al perfil. La cabecera del panel presenta el selector Livewire en un recuadro etiquetado **Sucursal activa**, junto al indicador del rol. La selección actualiza el contexto y queda registrada en auditoría. El portal utiliza el esquema y las dependencias de la instalación actual.
