# NaraServices plantilla organizacional

Aplicación local de prueba de la primera entrega: organización institucional, sucursales, parámetros, acceso RBAC, navegación y auditoría. Consulta la [propuesta de primera entrega](../Organizacion_y_Seguridad/propuesta_base_organizacion_seguridad_laravel.md).

## Acceso en este equipo

Abrir [la web de prueba](http://127.0.0.1:8013) y pulsar **Ingresar al sistema**.

| Cuenta local | Uso | Credenciales temporales |
| --- | --- | --- |
| admin | Administrador de organización y seguridad | storage/app/private/acceso-admin.txt |
| revisor | Segunda persona para aprobar parámetros protegidos | storage/app/private/acceso-revisor.txt |
| operador | Acceso limitado a Sucursal Norte; edición de parámetros permitidos de esa sucursal | storage/app/private/acceso-operador.txt |

Las contraseñas se generan aleatoriamente; el primer acceso obliga a cambiarlas. Los archivos son privados, están excluidos de Git y deben retirarse después de utilizarlos. Las cuentas son del entorno local de prueba y los seeders no incluyen contraseñas fijas.

La base configurada es **g_plantilla_app**. Contiene una institución y dos sucursales de ejemplo. El SQL de diciembre no se ejecutó ni se importaron sus datos o credenciales.

Si el servidor no está ejecutándose, abrir PowerShell en APP:

```powershell
php artisan serve --host=127.0.0.1 --port=8013 --no-reload
```

Los recursos ya están compilados. Para desarrollar con recarga de estilos y JavaScript, detener el servidor anterior y ejecutar:

```powershell
composer run dev
```

## Dependencias y herramientas

| Herramienta | Versión instalada o requisito | Uso |
| --- | --- | --- |
| PHP | 8.3.14 en este equipo; requisito >= 8.3 | Ejecución |
| Laravel | 13.45.0 | Framework y autorización nativa |
| Laravel Fortify | 1.44.0 | Acceso, recuperación y segundo factor |
| Livewire | 4.4.11 | Selector reactivo de sucursal |
| MySQL | 9.1.0, InnoDB | Datos, relaciones y transacciones |
| Node.js y npm | 22.20.0 y 11.19.0 en este equipo | Herramientas de frontend |
| Vite y Tailwind CSS | Versiones fijadas en package-lock.json | Compilación y estilos |
| Laravel Pint | Dependencia de desarrollo | Formato PHP |
| PHPUnit | Dependencia de desarrollo | Pruebas de reglas y acceso |
| Playwright | Dependencia de desarrollo | Pruebas de escritorio y móvil en Chrome |

Composer y npm tienen sus archivos de bloqueo. Para replicar la instalación se usa composer install y npm ci; no se requieren paquetes de permisos adicionales. La aplicación usa usuario_interno, rol, permisos y rol_capacidad como fuentes del acceso. La tabla persona almacena la ficha personal.

## Instalación en otra copia

Requiere PHP con PDO MySQL y SQLite, mbstring, openssl, curl, fileinfo, DOM/XML, ctype, filter, session, tokenizer y zip; Composer 2, Node.js compatible con Vite y un servidor MySQL activo. SQLite se usa en pruebas aisladas.

Desde APP:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Configurar DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME y DB_PASSWORD en .env según el equipo. La cuenta de base requiere permiso para crear la base o esta debe existir previamente. No utilizar el nombre de una base de otro proyecto.

```powershell
php artisan app:instalar
npm.cmd ci
npm.cmd run build
php artisan app:usuario-inicial admin
php artisan app:usuario-inicial revisor
php artisan app:usuario-inicial operador --rol=operador-sucursal --sucursal=NORTE
php artisan serve --host=127.0.0.1 --port=8013 --no-reload
```

app:instalar se limita al entorno local, crea la base si hace falta, genera APP_KEY solo si está vacía y ejecuta migraciones y seeders sin borrar registros. Repetir app:usuario-inicial con un usuario existente se rechaza para evitar sobrescribir cuentas.

En Apache/WampServer configurar el DocumentRoot del sitio en **APP/public**. La carpeta de la aplicación, .env, DOCS y storage/app/private deben permanecer fuera del contenido servido. No se modificaron la configuración global de WampServer ni la versión de PHP del equipo.

## Aplicar migraciones en una instalación existente

Actualizar el código desde Git trae los archivos de migración. Laravel aplica los cambios a la base configurada para esa instalación al ejecutar `php artisan migrate` desde `APP`.

1. Desde la raíz del repositorio, revisar `git status --short --branch`. Guardar los cambios locales si los hay y actualizar la rama:

   ```powershell
   git switch dev_ale
   git pull --ff-only origin dev_ale
   Set-Location APP
   ```

2. Revisar `DB_HOST`, `DB_PORT` y `DB_DATABASE` en `.env`. Si se cambió esa configuración y Laravel la tenía en caché, ejecutar `php artisan config:clear`. Confirmar la conexión efectiva y revisar las migraciones pendientes:

   ```powershell
   php artisan db:show
   php artisan migrate:status
   ```

3. Antes de aplicar el cambio, crear un respaldo de la base de destino y comprobar que se puede restaurar en una base separada. Conservar la `APP_KEY` y los archivos privados, incluidos los logos y las fotos de empleados. Si la instalación está en uso, programar una ventana sin escrituras desde antes del respaldo hasta completar la verificación.

4. Aplicar las migraciones pendientes y comprobar que figuren como `Ran`:

   ```powershell
   php artisan migrate
   php artisan migrate:status
   ```

   Laravel ejecuta las pendientes en orden y registra las aplicadas. En producción, confirmar la ejecución cuando el comando lo solicite.

5. Iniciar sesión con una cuenta existente. Comprobar que conserva su rol y sucursales, abrir **Organización → Empleados** y revisar la ficha y la opción **Ver credencial** de un empleado activo con una cuenta administrativa.

Para las migraciones de inventario, revisar las [reglas de existencias, mermas y kardex](../Base_de_Datos/README_INVENTARIO.md#actualización-de-una-instalación-existente). Las bases con historial se validan antes de asignar lotes a movimientos anteriores.

Si falla una migración de Personal, revisar el error y el estado del esquema antes de volver a ejecutarla. Para regresar al esquema anterior, restaurar el respaldo de la base junto con los archivos privados respaldados y recuperar la versión de código que corresponde a esa copia. Revisar las operaciones registradas después del respaldo antes de restaurar. `migrate:fresh` y `migrate:refresh` reconstruyen tablas y pueden eliminar datos de una instalación existente.

## Recorrido para probar

1. Ingresar como admin y cambiar la contraseña temporal. Ver el dashboard, las sucursales, el perfil de acceso y los últimos eventos.
2. Cambiar de sucursal en la cabecera. Administrar institución, contactos, sucursales y terminales desde Organización. La ficha institucional permite editar identidad, contacto, descripción, misión y visión, y cargar, sustituir o retirar el logo.
3. Crear otro usuario y asignarle rol, sucursales, sucursal predeterminada y terminales. Debe cambiar su contraseña inicial.
4. Crear un rol con su matriz CRUD y sus capacidades. Ambos se exigen para obtener acceso. La edición del propio rol se bloquea y el núcleo del Administrador se preserva.
5. Ingresar como operador. Solo debe ver Sucursal Norte y sus opciones permitidas. Abrir /usuarios directamente debe devolver 403.
6. Actualizar un parámetro permitido por sucursal; el valor institucional sigue siendo el predeterminado. Los valores false y 0 no se interpretan como ausencia.
7. Solicitar un cambio de seguridad.sesion_minutos con motivo. Ingresar como revisor desde otro perfil de navegador, cambiar su contraseña y aprobar en Autorizaciones. El solicitante no puede autoaprobar y una ejecución repetida no aplica el cambio dos veces.
8. Consultar la auditoría por fecha, usuario, sucursal, operación o referencia. Revisar la navegación y modificar orden, grupo o visibilidad; ocultar un enlace no modifica los permisos.
9. Habilitar segundo factor desde Mi perfil y seguridad. Confirmar la contraseña, escanear el QR, verificar el código y guardar los códigos de recuperación.

Los cambios de rol, permisos o asignaciones revocan el acceso de sesiones anteriores. Crear una sucursal asigna al administrador creador y también renueva su acceso, por lo que puede requerir volver a iniciar sesión.

## Correo y recuperación

El entorno utiliza **MAIL_MAILER=log**. Los mensajes de recuperación se escriben en storage/logs/laravel.log y no se envían por SMTP. Para recibir correos reales configurar el transporte y sus credenciales en .env y usar direcciones reales en los usuarios. Los enlaces registrados contienen tokens de recuperación y deben tratarse como privados.

Los usuarios existentes pueden recuperar su contraseña desde el acceso. Si se pierde toda cuenta administrativa, la persona que administra el servidor puede aprovisionar otra con app:usuario-inicial usando un nombre nuevo y retirar la cuenta anterior desde Usuarios una vez recuperado el acceso.

## Gestión de empleados

En **Organización → Empleados** se puede buscar o registrar una identidad y completar su ficha laboral. Desde la ficha, **Habilitar acceso** abre el formulario de Usuarios con la identidad seleccionada. Para una cuenta anterior, **Registrar como empleado** reutiliza sus datos personales. El permiso de Empleados se asigna al Administrador en la migración y puede configurarse en Roles.

La baja cambia el estado laboral, desactiva la cuenta vinculada, revoca sus sesiones y registra el evento en una transacción. El reingreso activa la ficha laboral. Si corresponde, un administrador debe habilitar el acceso desde Usuarios. La sucursal laboral se administra en Empleados y las sucursales de acceso en Usuarios.

Desde la ficha se puede guardar, reemplazar o retirar una foto JPG, PNG o WEBP de hasta 2 MB. Las fotos se almacenan en `storage/app/private/empleados/fotos` y se sirven a través de la autorización de Empleados. Incluye esta carpeta y la base de datos en el respaldo de la instalación.

Para una ficha activa, **Ver credencial → Imprimir credencial** abre el diseño con el logo institucional, la foto o iniciales, el nombre, cargo, código y sucursal. El diseño imprime una tarjeta de 85,6 × 54 mm al 100 % de escala. En el diálogo de impresión desactivar encabezados y pies. El Administrador recibe el permiso de impresión al migrar. Se puede delegar la capacidad **Imprimir credenciales del personal** con alcance global a roles que ya tengan lectura de Empleados.

Para actualizar una instalación existente, seguir el [procedimiento de migración](#aplicar-migraciones-en-una-instalación-existente).

## Mi espacio

El enlace **Mi perfil** del menú y el avatar de la cabecera abren **Mi espacio** (`/perfil`). La portada usa el acento del rol activo y muestra la foto del empleado o sus iniciales. En **Inicio**, Administrador prioriza Empleados, Usuarios y Roles. Operador de sucursal prioriza Sucursales, Terminales y Parámetros. Los accesos rápidos usan los permisos y la visibilidad del menú vigente. El resumen muestra las autorizaciones pendientes de revisión cuando el usuario tiene ese permiso, o la sucursal activa con sus terminales asignadas.

**Información** contiene los datos personales, la ficha laboral y las asignaciones de acceso. **Mi actividad** muestra acciones de la cuenta autenticada con fecha y hora. Los valores internos de auditoría permanecen en el módulo administrativo. **Seguridad** permite cambiar la contraseña y administrar el segundo factor. En el primer acceso, el perfil pide renovar la contraseña antes de mostrar los datos personales y la actividad.

La cabecera muestra **Sucursal activa** junto al rol. El selector lista las sucursales autorizadas de la cuenta. Al elegir otra, el panel actualiza el contexto, registra el cambio en auditoría y abre el resumen general.

## Menú lateral

El menú usa grupos desplegables y abre el grupo del módulo actual. **Buscar módulos** encuentra enlaces por título o grupo y reconoce palabras con o sin tilde. Pulsa **Esc** para limpiar la búsqueda y recuperar los grupos que tenías abiertos. En móvil, con la búsqueda vacía, **Esc** cierra el menú y devuelve el foco a su botón de apertura.

El menú sigue el orden, los grupos y la visibilidad definidos en **Seguridad → Navegación**. Los enlaces que se ubiquen en la raíz se muestran en **Accesos directos**. La lista del panel y los resultados de búsqueda están limitados a los módulos habilitados que cada cuenta puede consultar.

## Verificación

```powershell
composer check-platform-reqs
composer validate --no-check-publish
php artisan test --compact
npm.cmd run build
npm.cmd run test:browser
php tools/verificar-mysql.php
```

Las pruebas PHP usan SQLite en memoria y no borran la base local. Las pruebas de navegador crean una SQLite aislada en storage/app/private y un servidor temporal en el puerto 8014; requieren Chrome instalado. Para usar Edge definir E2E_BROWSER=msedge en el entorno de PowerShell. Las capturas de portada, dashboard y móvil se guardan en esa carpeta privada.

La comprobación MySQL verifica InnoDB, un parámetro protegido, su huella JSON, la idempotencia y la unicidad de parámetros institucionales. Exige las cuentas locales admin y revisor, se limita a g_plantilla_app y revierte sus cambios mediante una transacción.

## Estructura y límites de esta base inicial

- config/plantilla.php: catálogo de módulos, capacidades funcionales y parámetros admitidos.
- config/recursos.php: campos y reglas de las pantallas de organización.
- app/Services/AccesoUsuario.php y app/Policies: validación de permisos y alcance.
- app/Http/Middleware/ValidarContexto.php: estado, versiones de acceso, sucursal y caducidad de sesión.
- app/Services/Auditoria.php: eventos administrativos con filtrado de secretos.
- database/migrations y database/seeders: esquema nuevo y catálogos.
- resources/views: portada, autenticación, dashboard y pantallas administrativas.

Módulos muestra el catálogo registrado en código; Navegación configura su presentación. Registrar funcionalidades ejecutables nuevas requiere desarrollo. La importación automática del legado y las exportaciones de auditoría quedan para los siguientes incrementos de esta entrega. El contador implementado es técnico y no emite documentos comerciales.

La administración institucional y la carga de logo se validan según la [guía de prioridad 1](../Organizacion_y_Seguridad/VALIDACION_INSTITUCION.md). El logo admite PNG, JPG o WEBP de hasta 2 MB, entre 32 y 2000 píxeles por lado. Se almacena de forma privada y no requiere crear enlaces de almacenamiento público. Las ediciones simultáneas se detectan para evitar sobrescribir cambios recientes.

El editor institucional presenta una cabecera tipo perfil, vista previa de nombre, eslogan y logo, accesos a las secciones de información y una barra de guardado persistente con indicador de cambios pendientes. El diseño se adapta a escritorio, tablet y móvil. Las vistas previas se aplican al sistema al guardar.

La ficha de consulta comparte el estilo del editor: logo circular, estado, navegación por información y tarjetas de datos generales, contacto y presentación. Los accesos de edición por sección respetan los permisos existentes. El sitio web y la ubicación en el mapa admiten enlaces HTTP y HTTPS en otra pestaña.

Catálogo, inventario, caja, ventas y facturación pertenecen a las entregas posteriores previstas en la propuesta.

## Avisos y confirmaciones

SweetAlert2 se integra mediante npm y Vite para todas las pantallas. Los guardados correctos muestran un toast arriba a la derecha durante cuatro segundos. Las acciones sensibles solicitan confirmación central; los errores de validación y las instrucciones obligatorias permanecen en el formulario. Los fallos de sesión, permisos, red o servidor de Axios y Livewire muestran mensajes seguros.

La [guía de notificaciones](../Interfaces/NOTIFICACIONES.md) detalla los casos, cómo añadir avisos a próximos módulos y la revisión manual. Después de actualizar dependencias ejecutar `npm.cmd ci` y `npm.cmd run build`. Este incremento no requiere migraciones.
