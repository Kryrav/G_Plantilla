# Propuesta de primera entrega para organización institucional y seguridad RBAC

Actualización: 7 de diciembre de 2026. Estado: propuesta de alcance y arquitectura de la primera entrega, ajustada al último análisis del SQL y los diagramas.

La primera entrega implementará exclusivamente las secciones de organización, sucursales y parámetros institucionales, y de seguridad, control de acceso RBAC, navegación y auditoría. El resultado será una base administrativa funcional y reutilizable en Laravel 13. Conserva el modelo de permisos por módulo y capacidades existente. La autenticación se implementará con Laravel Fortify y la autorización con Policies y Gates de Laravel, mediante un servicio que consulte las tablas propias.

Se propone una aplicación Laravel y una base de datos por institución, con múltiples sucursales. La plantilla podrá reutilizarse en otros proyectos. Compartir una instalación entre empresas independientes requeriría una decisión posterior sobre aislamiento y administración de usuarios.

## Alcance funcional de la primera entrega

| Sección | Funcionalidades incluidas | Entregable visible |
| --- | --- | --- |
| Organización institucional | Identidad, razón social, identificación tributaria, contactos, logo y estado | Administración de la institución de la instalación |
| Sucursales y terminales | Altas, edición, desactivación, códigos y asignaciones de usuarios; terminales como registro administrativo | Administración de sucursales, terminales y selector de sucursal autorizada |
| Parámetros institucionales | Valores tipados, herencia por sucursal, claves protegidas, gestiones y correlativos como infraestructura administrativa | Administración de parámetros y períodos, sin emitir documentos comerciales |
| Identidad y sesiones | Acceso por usuario, recuperación de contraseña, segundo factor, estados, cambio obligatorio y revocación | Acceso seguro y administración de usuarios y sesiones |
| Control de acceso RBAC | Roles, matriz r/w/u/d, capacidades y alcances propio/sucursal/global | Administración de roles y permisos con validación en servidor |
| Navegación | Módulos y menú jerárquico, rutas nombradas, orden y visibilidad según permisos | Menú administrativo de las funcionalidades de esta entrega |
| Auditoría y autorizaciones administrativas | Intentos de acceso, cambios administrativos, consulta filtrada y aprobación de una modificación sensible | Consulta de auditoría y flujo administrativo de solicitud, aprobación y ejecución |

RBAC significa control de acceso basado en roles. Las pertenencias de sucursal y las Policies completan ese control para limitar sobre qué registros puede actuar cada rol.

La primera entrega no incluye catálogo de productos, proveedores, compras, inventario, caja, ventas, pedidos, devoluciones ni facturación. Sus tablas, pantallas, reglas operativas, integraciones y reportes quedan para entregas posteriores. Las terminales no abren turnos de caja y los correlativos no emiten tickets ni facturas en esta etapa.

## Base revisada y diferencias que debemos resolver

Fuentes locales:

- [Estructura del SQL de diciembre](../../DOCS/db/esquema_01_diciembre.sql): copia versionada de las tablas originales, sin datos. El archivo local e_01_diciembre conserva estructura, datos, procedimientos y triggers y fue la referencia del análisis; no se publica con los registros de usuarios.
- [Diagrama general](../../DOCS/db/img_db/Code_Generated_Image.png): sus secciones 1 y 2 delimitan la primera entrega; representan una evolución del esquema, con campos y restricciones todavía ausentes del SQL.
- [Diagrama de catálogo](../../DOCS/db/img_db/catalogo.jpeg): contexto de evolución posterior; no aporta funcionalidades al alcance de esta entrega.

El SQL proviene de un servidor MySQL 9.1.0. La leyenda del diagrama menciona MySQL 8. Debemos elegir el motor de destino y verificar sus versiones antes de generar migraciones; la propuesta asume MySQL con InnoDB y restricciones CHECK efectivas.

| Área | Lo que existe en el SQL | Cambio propuesto |
| --- | --- | --- |
| Institución | Identidad comercial y contenido institucional; PK TINYINT | Conservar identidad y agregar código, razón social, identificación tributaria y timestamps; homologar tipo de PK |
| Sucursal | Solo id, nombre y activo | Relacionar con institución; agregar código, dirección, teléfono, zona horaria y timestamps |
| Terminal | Sucursal, nombre y activo; relación real con sucursal | Conservar y agregar código estable |
| Usuarios | persona contiene credenciales, datos personales, rol, estado y auth_version | Conservar como usuario autenticable y agregar asignaciones de sucursal |
| Permisos | permisos tiene una fila por rol/módulo con r, w, u, d | Mantener esta matriz como fuente de permisos CRUD |
| Capacidades | rol_capacidad define capacidad y alcance propio/sucursal/global | Mantener y vincular a un catálogo explícito de capacidades |
| Menú | modulo y menu_item; varias relaciones son solo lógicas | Incorporar claves foráneas, códigos estables y rutas nombradas |
| Parámetros | configuracion mezcla valor con teléfono, email y dirección; tipo no es único | Separar contactos y parámetros; tipar valores y definir ámbito institucional/sucursal |
| Gestión | Año global con un único indicador cerrada | Mantener el período y agregar estado por sucursal |
| Correlativos | Único por clave y gestión | Incorporar sucursal y generación transaccional |
| Auditoría | Actor, operación, referencia, JSON y fecha | Agregar sucursal, IP, identificador de solicitud y cambios filtrados |
| Aprobaciones administrativas | Solicitante, aprobador, ejecutor, huella y estado | Agregar sucursal, caducidad, control de concurrencia y separación de solicitante/aprobador para cambios administrativos sensibles |

El SQL no contiene una asignación persona/sucursal ni la sucursal predeterminada que muestra el diagrama. Tampoco tiene las FK de menu_item a modulo y a su padre. En autorización no existe el CHECK de separación de aprobador y solicitante que aparece en la imagen.

El trigger e3_persona_auth incrementa auth_version al cambiar contraseña, rol o estado. No cubre cambios en permisos del rol, capacidades, sucursales o terminales asignadas: la nueva implementación debe cubrir esos casos.

## Arquitectura de aplicación

Usar un monolito modular: una aplicación y una base, con responsabilidades organizadas en Organización, Parámetros y Seguridad. Cada área tendrá modelos Eloquent, validación de solicitudes, Policies, acciones de aplicación y pruebas funcionales. No se necesita un paquete de módulos para comenzar.

La interfaz utilizará Livewire, Blade y Tailwind CSS, con Fortify adaptado al modelo Persona sobre la base oficial de Laravel 13. La implementación inicial está en APP y utiliza MySQL 9.1.0 con InnoDB configurado explícitamente. Las dependencias y archivos de bloqueo forman parte del proyecto para reproducir la instalación.

Los controladores y componentes Livewire llaman a acciones como CrearSucursal, AsignarSucursalUsuario o ActualizarPermisosRol. Las acciones validan autorización y reglas de negocio, ejecutan transacciones y escriben auditoría. La interfaz no decide la seguridad.

Las migraciones Laravel describen el esquema nuevo y los seeders los catálogos iniciales. Los procedimientos de alta/edición de persona y bloqueo de acceso se reemplazan por acciones, Hash y RateLimiter. Las restricciones de integridad permanecen en la base de datos.

Relaciones principales del esquema propuesto; las tablas intermedias permiten asignar varias sucursales y terminales a un usuario:

```mermaid
erDiagram
    institucion ||--o{ sucursal : agrupa
    institucion ||--o{ configuracion : define
    sucursal ||--o{ terminal : contiene
    sucursal ||--o{ persona_sucursal : habilita
    persona ||--o{ persona_sucursal : pertenece
    persona ||--o{ terminal_usuario : asignacion
    terminal ||--o{ terminal_usuario : habilita
    rol ||--o{ persona : asigna
    rol ||--o{ permisos : concede
    modulo ||--o{ permisos : organiza
    rol ||--o{ rol_capacidad : alcance
    capacidad ||--o{ rol_capacidad : clasifica
    modulo ||--o{ menu_item : presenta
    sucursal ||--o{ gestion_sucursal : habilita
    gestion ||--o{ gestion_sucursal : periodo
    gestion_sucursal ||--o{ correlativo : numera
```

## Organización y sucursales

Se conservan los nombres actuales de tablas y claves para facilitar la trazabilidad. Eloquent permite configurar tabla, clave primaria y columnas de fecha sin exigir renombrar todo a inglés.

| Tabla propuesta | Campos principales y relaciones | Restricciones |
| --- | --- | --- |
| institucion | id_institucion, codigo, nombre, razon_social, identificacion_tributaria, direccion, telefono, email, logo_path, status | PK; código único. Los campos institucionales existentes se conservan |
| sucursal | id, id_institucion, codigo, nombre, direccion, telefono, zona_horaria, activo | FK institución; UNIQUE(id_institucion, codigo) |
| terminal | id, id_sucursal, codigo, nombre, activo | FK sucursal; UNIQUE(id_sucursal, codigo); conservar único por sucursal/nombre |
| persona_sucursal | id_usuario, id_sucursal, activo, created_at, updated_at | PK compuesta; FK persona y sucursal; índice inverso por sucursal/usuario |
| terminal_usuario | id_terminal, id_usuario, created_at, updated_at | Mantener PK compuesta y ambas FK |

persona incorpora id_sucursal_default como FK nullable a sucursal. La acción que lo cambia comprobará que exista una asignación persona_sucursal activa. Asignar una terminal también exige pertenencia activa a su sucursal; esa regla depende de varias tablas y se verificará transaccionalmente en la aplicación.

La sucursal activa es contexto validado del servidor. Cada solicitud vuelve a comprobar que institución, usuario, rol y sucursal sigan habilitados. Los permisos administrativos globales permiten operar sobre todas las sucursales de la institución; usar una terminal operativa exige además su asignación explícita. El servidor no aceptará sin validación el id_sucursal enviado por un formulario.

Desactivar una sucursal o terminal conserva sus referencias históricas e impide nuevas operaciones. El borrado físico de entidades referenciadas se restringe.

## Parámetros y gestiones

### Configuración tipada

Conservar configuracion como tabla de parámetros, con esta estructura objetivo:

| Campo | Definición propuesta |
| --- | --- |
| id_config | PK |
| id_institucion | FK obligatoria |
| id_sucursal | FK opcional; NULL significa valor institucional |
| clave | Identificador estable, por ejemplo sistema.moneda_codigo |
| grupo | sistema, interfaz, seguridad, operacion |
| tipo_dato | string, boolean, integer, decimal o json |
| valor | JSON validado según tipo_dato; decimales precisos representados como cadenas |
| permite_sobrescritura | Indica si una sucursal puede modificar el valor institucional |
| status | Habilitado/deshabilitado |
| created_at, updated_at | Fechas de mantenimiento |

La unicidad debe cubrir institución, ámbito y clave. Un UNIQUE que incluya id_sucursal nullable permite duplicados en MySQL. Se propone una columna generada scope_sucursal = COALESCE(id_sucursal, 0), con UNIQUE(id_institucion, scope_sucursal, clave), reservando 0 y usando IDs reales positivos. Una FK compuesta (id_institucion, id_sucursal) a sucursal, respaldada por un índice único correspondiente, impide asignar una configuración a otra institución.

Resolución: valor activo de sucursal, si está autorizado sobrescribir, luego valor institucional, luego valor predeterminado definido en código. Un registro desactivado se ignora; false, 0 y cadena vacía son valores válidos y no activan la herencia. Cambiar parámetros invalida su caché después de confirmar la transacción.

Una definición de parámetros en código establece claves conocidas, tipos, rangos y ámbitos permitidos. Los parámetros de seguridad serán institucionales. El CRUD no permitirá crear claves arbitrarias que modifiquen comportamiento sensible.

Separar los contactos en institucion_contacto: id, id_institucion, tipo, nombre, telefono, email, direccion, observaciones, activo. Así se migra configuracion.tipo=emergencia conservando sus datos. La identidad de empresa reside en institucion; el nombre duplicado de configuracion.tipo=empresa se reconcilia allí.

Los parámetros iniciales se limitan a identificación visual, idioma, zona horaria, formatos de presentación y políticas de seguridad. Si se importa la moneda, se distingue código y símbolo. Los valores heredados de impuestos y politica_e2 se identifican en el reporte de importación como diferidos; esta entrega no configura cálculos tributarios, abonos ni reglas comerciales.

Las credenciales de correo y otros secretos técnicos se administran mediante configuración protegida. La pantalla de parámetros y su auditoría no almacenan ni muestran esos secretos.

### Períodos y numeración

- gestion conserva gestion como PK SMALLINT UNSIGNED, fecha_inicio, fecha_fin, descripcion y status. CHECK(fecha_inicio <= fecha_fin).
- gestion_sucursal agrega id_sucursal, gestion, cerrada, cerrada_en, cerrada_por. PK(id_sucursal, gestion), FK a sucursal, gestion y persona. El estado de cierre operativo pasa a esta tabla: no mantener dos indicadores editables con el mismo significado.
- correlativo conserva id_correlativo, clave, gestion y ultimo; agrega id_sucursal y, si la presentación lo requiere, prefijo. UNIQUE(id_sucursal, clave, gestion), FK compuesta a gestion_sucursal y CHECK(ultimo >= 0).
- El próximo número se obtiene dentro de la transacción de la operación mediante bloqueo de la fila del contador. Se crean los contadores al habilitar una gestión; un alta concurrente se resuelve por la clave única y reintento controlado. No usar MAX(numero) + 1.

Durante la migración el cierre global anterior se copia a las gestiones de sucursal que se habiliten. Solo se incluyen el mantenimiento de períodos, su estado administrativo y la infraestructura de contadores; el cierre no ejecuta procesos contables, comerciales o de inventario. Los correlativos históricos de documentos comerciales se reportan como diferidos. Las pruebas de concurrencia usarán un contador técnico, sin emitir documentos ni consumir su numeración histórica.

## Seguridad con el esquema existente

### Elección de Laravel y extensiones

| Componente | Responsabilidad | Decisión |
| --- | --- | --- |
| Laravel Fortify | Inicio de sesión, restablecimiento de contraseña y segundo factor | Usar mediante el starter kit Livewire; adaptar al modelo Persona |
| Guard de sesión de Laravel | Identidad autenticada y sesión web | Usar un guard web |
| Policies y Gates | Autorizar operaciones y registros | Usar con el servicio AccesoUsuario |
| Hash, RateLimiter y middleware de Laravel | Contraseñas, límites de acceso, estado y contexto | Usar |
| spatie/laravel-permission | Alternativa para un modelo normalizado de roles y permisos | No se instala en esta entrega; se conserva la matriz propia |
| spatie/laravel-activitylog | Alternativa de registro de actividad de modelos | No se instala en esta entrega; se usa auditoria_operacion |
| Laravel Sanctum | Autenticación de API y aplicaciones externas | Diferido; esta entrega utiliza sesiones web |

Fortify separa la autenticación de la interfaz y permite personalizar el proceso de acceso. Policies y Gates organizan la autorización por recurso y acción. Véanse [Fortify](https://laravel.com/php/docs/13.x/fortify) y [autorización Laravel](https://laravel.com/php/docs/13.x/authorization).

Spatie Permission declara compatibilidad con Laravel 13, pero su estructura requiere permisos individuales y relaciones de asignación. Permite extender modelos; renombrar tablas no convierte una fila r/w/u/d en permisos independientes. Adoptarlo exigiría migrar, por ejemplo, r=1 a usuarios.ver y u=1 a usuarios.editar, y conservar los alcances mediante reglas adicionales. Véanse [compatibilidad](https://spatie.be/docs/laravel-permission/v8/prerequisites) y [extensión de modelos](https://spatie.be/docs/laravel-permission/v8/advanced-usage/extending).

La elección para esta entrega es conservar permisos y rol_capacidad mediante autorización nativa: requiere menos transformación y respeta el modelo actual. Si se adopta Spatie posteriormente, será la fuente única de los permisos de acción, y la matriz CRUD será una proyección; no habrá dos matrices editables en paralelo.

### Tablas y relaciones

| Tabla | Adaptación propuesta |
| --- | --- |
| persona | Mantener id_persona, usuario, email, password, id_rol, status, auth_version y must_change_password. Agregar sucursal predeterminada, remember_token, updated_at y campos para habilitación de segundo factor |
| rol | Conservar idrol, nombrerol, descripcion y status; agregar codigo estable único y version_permisos |
| modulo | Conservar idmodulo, título y organización; agregar codigo único, capacidad_base y ruta_nombre; FK capacidad_base a capacidad y parent_id a modulo |
| permisos | Conservar rolid, moduloid y r/w/u/d; único rol/módulo y CHECK para banderas 0/1 |
| capacidad | Nuevo catálogo: codigo PK, descripcion y activo; registrar explícitamente las capacidades existentes |
| rol_capacidad | Mantener id_rol, capacidad, alcance; FK al catálogo y CHECK de propio/sucursal/global |
| menu_item | Conservar navegación y orden; FK modulo_id a modulo y parent_id a menu_item; agregar ruta_nombre |
| login_intentos | Conservar aciertos/fallos, identificador presentado, IP y fecha; agregar motivo técnico acotado; índice compuesto para consultas de acceso |
| sessions | Sesiones Laravel en base de datos para administración y revocación; user_id referencia id_persona aunque conserve el nombre técnico |
| password_reset_tokens | Tabla técnica del restablecimiento de contraseña; no reutilizar persona.token |

La primera etapa conserva un rol por usuario. persona es un usuario del sistema, de acuerdo con el SQL: el modelo Persona extiende Authenticatable y configura tabla y PK explícitas. El provider de autenticación apunta a ese modelo; no se crea otra tabla users con las mismas credenciales. Los componentes y acciones del starter kit se adaptan a nombre/apellido y acceso por usuario, en lugar de depender de name o de acceso solo por email.

El rol y sus capacidades son iguales en las sucursales asignadas. Asignar roles distintos a una misma persona según la sucursal queda para una evolución posterior.

status mantiene 1=activo, 2=pendiente y 0=inactivo. Solo 1 puede iniciar y mantener sesión. password pasa a VARCHAR(255); los hashes existentes se validan con Hash y se actualizan cuando corresponda, sin volver a hashear el hash. Se respeta must_change_password y se sustituye token por los mecanismos específicos de Laravel. El registro público se deshabilita; las altas de personal requieren autorización. La unicidad heredada del celular se revisará antes de trasladarla: un teléfono compartido no debe bloquear por defecto la creación de dos usuarios.

### Cómo se resuelve un permiso

AccesoUsuario centraliza la consulta a las tablas propias. Su registro de acciones se define en código y relaciona módulo, bandera CRUD, capacidad y reglas del recurso. Las tablas administran asignaciones; no almacenan código ejecutable.

| Elemento existente | Significado propuesto |
| --- | --- |
| r | Ver/listar registros del módulo dentro del alcance permitido |
| w | Crear |
| u | Editar |
| d | Desactivar o solicitar la baja permitida por el dominio; no equivale a borrar historia |
| rol_capacidad.capacidad | Acceso funcional, por ejemplo configuration, users o security |
| alcance=propio | Registros cuyo propietario esté definido por la Policy, dentro de una sucursal autorizada |
| alcance=sucursal | Registros de la sucursal activa autorizada |
| alcance=global | Registros de las sucursales de la institución; las reglas de estado, aprobación y terminal siguen vigentes |

Para CRUD se exige simultáneamente usuario/rol activos, módulo habilitado e implementado, bandera CRUD concedida, capacidad correspondiente y alcance válido. Los registros sin permiso o sin capacidad se deniegan. No se interpreta una ausencia como acceso heredado del administrador.

Las acciones especiales necesitan su capacidad explícita y una Policy específica. Para el flujo de esta entrega se registrará configuration.approve, capacidad nueva propuesta para aprobar cambios de parámetros institucionales protegidos; no se deduce de u=1. La Policy define qué significa propietario para cada recurso; un registro sin propietario no obtiene acceso propio por su creador de manera automática.

El menú se filtra con la misma resolución de lectura. Un grupo aparece si tiene hijos accesibles. Ocultar un enlace no protege una ruta: los controladores, endpoints, componentes Livewire, descargas y acciones ejecutadas por trabajos vuelven a aplicar la autorización. Las listas y exportaciones filtran el alcance en la consulta, antes de paginar o agregar resultados.

Ejemplo de esta entrega: un usuario autorizado para editar parámetros con alcance sucursal modifica únicamente claves habilitadas de su sucursal activa. Cambiar la URL no le permite modificar otra sucursal ni una clave institucional protegida. El alcance propio permite consultar o editar el perfil del propio usuario solo en los campos autorizados; nunca incluye asignarse un rol o modificar privilegios. Un Administrador con alcance global mantiene la prohibición de aprobar su propia solicitud.

### Navegación de la primera entrega

El menú inicial presenta Organización (institución, contactos, sucursales y terminales), Parámetros (configuración y gestiones) y Seguridad (usuarios, asignaciones, roles, permisos, módulos, menú, sesiones, accesos, autorizaciones y auditoría). Cada opción exige su permiso de lectura y capacidad correspondiente.

Los códigos de módulo y los nombres de ruta identifican funcionalidades registradas en el código. La administración del menú permite organizar y mostrar esas funcionalidades; no crea rutas ejecutables ni permite introducir URLs externas arbitrarias. Los módulos posteriores que aparezcan en el dump se dejan sin implementar y fuera del menú inicial.

### Cambios de permisos y revocación

Guardar en la sesión auth_version del usuario y version_permisos de su rol. El middleware los compara con versiones actuales de la base, además de verificar estado y pertenencias. Ante cambio invalida la sesión y exige reautenticación; la información de sesión no es fuente de permisos.

- Contraseña, rol, estado, sucursales y terminales asignadas incrementan persona.auth_version en la misma transacción.
- Cambios de matriz CRUD, capacidades, alcance o estado del rol incrementan rol.version_permisos.
- Los cambios invalidan cachés tras confirmar la transacción; la lectura de versiones no usa una caché que prolongue accesos revocados.
- Se reemplaza el trigger heredado en la base nueva por una única estrategia de versionado en acciones de aplicación. El usuario de base de datos de la aplicación tiene acceso acotado y los cambios administrativos directos requieren reconciliar versiones. No mantener trigger y acción incrementando el mismo campo sin coordinación.
- Las asignaciones y modificaciones de privilegios tienen Policies propias: se impide elevar los propios privilegios y dejar la institución sin un administrador activo.

## Auditoría y autorizaciones administrativas

auditoria_operacion conserva su propósito y agrega id_sucursal nullable para eventos institucionales, ip_address, user_agent, request_id y cambios anteriores/posteriores filtrados en datos. El actor puede ser NULL solo para procesos del sistema identificados como tales. Se restringe la eliminación de actores y referencias históricas.

La auditoría de una modificación se inserta en la misma transacción. No registrar contraseñas, hashes, tokens, secretos ni códigos de recuperación del segundo factor. El registro de acceso fallido se escribe aunque falle la autenticación; RateLimiter limita intentos por identificador normalizado e IP y evita revelar si el usuario existe.

La consulta de auditoría ofrece filtros por período, usuario, sucursal, operación y entidad afectada, con paginación y alcance aplicado desde la consulta. Se auditan cambios de institución, contactos, sucursales, terminales, parámetros, períodos, usuarios, asignaciones, roles, permisos, capacidades, módulos, menú y revocaciones. Los eventos de acceso y la habilitación o deshabilitación del segundo factor se registran sin sus secretos. Consultar la auditoría requiere autorización específica.

La aplicación no ofrece edición ni eliminación de eventos de auditoría. Si se requiere protección frente al administrador de base de datos, será necesario un destino externo o mecanismo adicional: una tabla y una huella no garantizan esa protección por sí solas.

autorizacion_operacion conserva el flujo solicitada/autorizada/rechazada/ejecutada. Se propone agregar id_sucursal, expira_en y version, además de CHECK(aprobador IS NULL OR aprobador <> solicitante). No se exige que aprobador y ejecutor sean distintos salvo regla específica del negocio. El flujo implementado en esta entrega se limita al cambio de un parámetro institucional marcado como protegido: una persona solicita el valor y otra con configuration.approve lo autoriza. Los valores permitidos y la protección de cada clave se definen en código y no pueden eludirse desde el CRUD.

La ejecución bloquea la solicitud, verifica estado, caducidad, capacidad, sucursal y payload autorizado, vuelve a validar el parámetro y su versión actual, y realiza el cambio junto a su auditoría en una transacción. Si el valor fue modificado después de la solicitud, se exige una nueva solicitud. La huella identifica el contenido aprobado, pero no sustituye estos controles. Las solicitudes institucionales tendrán sucursal NULL y una Policy explícita para ese ámbito.

operacion_idempotente distinguirá actor, operación, sucursal/ámbito y clave del cliente para el flujo administrativo anterior. La misma clave con el mismo contenido devuelve el resultado previo; contenido distinto se rechaza. La ejecución y el resultado se confirman conjuntamente, con restricción única que arbitra solicitudes concurrentes. El ámbito institucional nullable requiere una clave de ámbito normalizada para evitar duplicados por NULL.

## Convenciones de integridad y adaptación a Laravel

- Base nueva: IDs numéricos de entidad y sus FK BIGINT UNSIGNED, conservando los valores existentes que sean válidos. La gestión mantiene SMALLINT UNSIGNED y los códigos de capacidad mantienen su tipo de cadena. El SQL heredado usa BIGINT firmado y TINYINT para institución: homologar ambos lados de cada FK en las migraciones; no mezclar tipos.
- Mantener nombres de claves existentes; configurar los modelos Eloquent explícitamente. Para pivotes con PK compuesta usar relaciones o consultas apropiadas, sin asumir que Eloquent las soporta como una PK escalar.
- Agregar created_at/updated_at donde sean útiles. Usar estado activo para bajas administrativas; conservar el histórico y añadir SoftDeletes solo donde haya una regla concreta de recuperación.
- Declarar FK reales e índices para sucursales, relaciones y filtros de seguridad. Las relaciones entre registros de distinta sucursal requieren validación adicional o FK compuestas cuando el diseño lo permita.
- Validar jerarquías sin ciclos para modulo y menu_item. La FK al padre no evita ciclos; establecer un máximo de niveles en las acciones.
- Horas técnicas en UTC, presentación según zona de sucursal; fechas de gestión como DATE. El dump se exporta en UTC, pero hay columnas DATETIME: verificar cómo las escribió la aplicación anterior antes de convertir horarios.
- Restricciones CHECK para banderas, alcances y fechas; numeración con índices únicos y transacciones.
- migrations de Laravel pasa a ser la fuente del esquema de esta aplicación. esquema_version queda como referencia de la base anterior, sin dos mecanismos activos de versionado.

La identificación tributaria de la institución es un dato administrativo en esta entrega. datos_fiscales, ligado a persona en el esquema heredado, se reporta como diferido y no se convierte automáticamente en datos de la institución.

## Inventario del esquema de esta entrega

| Grupo | Tablas que se crearán o adaptarán |
| --- | --- |
| Organización | institucion, institucion_contacto, sucursal, terminal |
| Asignaciones | persona_sucursal, terminal_usuario |
| Parámetros administrativos | configuracion, gestion, gestion_sucursal, correlativo |
| Identidad y RBAC | persona, rol, permisos, capacidad, rol_capacidad |
| Navegación | modulo, menu_item |
| Acceso y trazabilidad | login_intentos, auditoria_operacion, autorizacion_operacion, operacion_idempotente |
| Soporte de Laravel | migrations, sessions, password_reset_tokens; tablas técnicas de caché, bloqueos y colas solo si las requiere la configuración elegida |

Las tablas comerciales existentes en diciembre no forman parte de las migraciones ni de la importación piloto de esta entrega. Las referencias necesarias se resuelven dentro del inventario anterior.

## Etapas de implementación

| Etapa | Trabajo | Resultado verificable |
| --- | --- | --- |
| 1. Esquema base | Verificar motor/versiones, generar solo las migraciones del inventario anterior, índices, FK y seeders | Una base vacía se construye de forma reproducible |
| 2. Organización y parámetros | Institución, contactos, sucursales, terminales, parámetros tipados, gestiones y contadores técnicos | Se administra una institución con dos sucursales y parámetros heredados |
| 3. Identidad | Persona autenticable, acceso por usuario, recuperación, segundo factor, estados, cambio obligatorio y sesiones | El usuario inactivo o pendiente no mantiene acceso |
| 4. RBAC y navegación | Matriz CRUD, capacidades, alcances, pertenencias, administración de módulos/menú y revocación | Un usuario de sucursal A no accede a datos restringidos de B; el menú refleja sus permisos |
| 5. Auditoría y autorización administrativa | Registro y consulta filtrada, aprobación de un parámetro protegido e idempotencia | Actor y cambios quedan registrados; no existe autoaprobación ni ejecución duplicada |
| 6. Importación piloto y entrega | Importar únicamente organización, parámetros administrativos y seguridad; ejecutar pruebas y documentar instalación | Informe de reconciliación y base administrativa funcional |

Los seeders crean códigos de módulos/capacidades estables y roles iniciales con privilegios explícitos. Los perfiles Administrador, Cajero, Bodeguero y Usuario conservan sus nombres actuales como catálogos de seguridad. Sus nombres no habilitan funcionalidades comerciales. Las capacidades de módulos diferidos se reportan y no se activan en la primera entrega. Crear permisos para módulos nuevos exige asignarlos expresamente; los datos de ejemplo y las contraseñas del dump no se convierten en credenciales de producción. La cuenta administradora inicial se aprovisiona mediante un procedimiento documentado, sin contraseña fija en los seeders.

La importación piloto será un comando repetible, por entidad y con mapeos explícitos. Conservará IDs cuando sea posible, detectará duplicados y referencias huérfanas, y producirá un reporte sin secretos. Los ceros de la matriz siguen siendo denegaciones. Las asignaciones de sucursal y el vínculo módulo/capacidad se completan expresamente; no pueden inferirse del SQL con certeza. Los registros fuera del alcance se enumeran en el reporte sin importarlos ni modificar la fuente.

La entrega incluirá código Laravel, archivos de dependencias, migraciones, seeders, comando de importación acotado, pantallas administrativas, pruebas funcionales y una guía de instalación y operación. Esa guía describirá el alta del primer administrador, el mapeo de sucursales y permisos, la recuperación de acceso y la configuración del correo y segundo factor.

El dump contiene DROP TABLE y DEFINER=root@localhost. Se usa como fuente de lectura/importación controlada en un destino aislado. Los procedimientos y triggers se evalúan individualmente; no se ejecuta el dump completo contra la futura base de aplicación.

## Validación de la primera entrega

1. Migraciones y seeders funcionan sobre el MySQL elegido; las FK rechazan relaciones inexistentes y la unicidad impide parámetros institucionales duplicados.
2. Dos sucursales pueden repetir el nombre de terminal y mantener códigos únicos dentro de cada sucursal.
3. El acceso por usuario valida contraseña, estado y cambio obligatorio. El restablecimiento, el segundo factor y la revocación funcionan con Persona. El registro público está deshabilitado.
4. Cada bandera CRUD y cada alcance tiene casos permitidos y denegados; solicitudes HTTP, acciones Livewire y consultas filtradas aplican las mismas reglas.
5. Revocar una sucursal o cambiar los permisos de un rol interrumpe el acceso de sesiones abiertas. No se permite elevar los propios privilegios, dejar la institución sin administrador activo ni autoaprobar un parámetro protegido.
6. Los valores false y 0 sobreviven a la resolución de parámetros; una sucursal no sobrescribe una clave protegida.
7. Solicitudes simultáneas reciben valores distintos del contador técnico. Dos intentos de ejecutar la misma aprobación administrativa producen una sola modificación; si cambia el parámetro solicitado, se exige nueva autorización.
8. La consulta de auditoría aplica los filtros y alcances, conserva eventos y excluye secretos. Editar el menú no crea permisos ni rutas, y sus jerarquías rechazan ciclos.
9. La importación piloto reconcilia solo las entidades de esta entrega; reporta duplicados, asignaciones sin resolver y registros diferidos. Las migraciones y el menú inicial contienen únicamente el alcance definido.

La primera entrega se considera terminada cuando estos criterios pasan en el motor elegido y una instalación nueva permite administrar institución, sucursales, parámetros, identidad, RBAC, navegación y auditoría según el alcance definido.
