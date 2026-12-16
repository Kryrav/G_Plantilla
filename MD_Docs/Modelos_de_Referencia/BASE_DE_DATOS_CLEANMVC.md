# Base de datos CleanMVC — Guía de instalación y migraciones

Esta guía corresponde al [modelo CleanMVC](../../DOCS/app_model). Ejecuta los comandos desde la raíz de ese modelo cuando se indique la raíz del proyecto. La aplicación Laravel tiene su propia [guía de instalación](../Instalacion/README_LARAVEL.md).

## Actualización local de integridad — etapa 1 (2026-12-06)

Las instrucciones históricas de instalación de abajo preceden a esta etapa.
Después de una instalación nueva, y para actualizar una base anterior respaldada,
verificar **esta migración específica**, sin ejecutar de nuevo `install.sql`:

```powershell
php APP/Database/migrations/20261206_etapa1_integridad.php --database=NOMBRE_CONFIGURADO
```

El nombre debe coincidir con `DB_NAME` de Config.php. La migración solo admite CLI;
añade las estructuras faltantes y es reejecutable. MySQL confirma DDL de forma
implícita: hacer respaldo antes de aplicarla. No reasigna pagos históricos ni
reconstruye saldos por suposición. En el esquema local revisado las estructuras
ya existen; en esta entrega se verificó la migración solo en la copia de prueba.

Las operaciones nuevas se limitan explícitamente a sucursal 1. Un turno cuyo total
no esté respaldado por movimientos de caja exige conciliación antes del cierre;
no se calcula efectivo usando el total de pagos electrónicos. Los pagos nuevos
se vinculan a sesión, y los reintentos usan la misma clave y contenido. Crédito
queda fuera del cobro inmediato. La cancelación de pedidos con abonos requiere
resolver previamente el reintegro; no se implementa un reintegro automático.

Pruebas de integración **solo en una copia con credenciales restringidas**:

```powershell
php Tests/etapa1.php --app=RUTA_APP_DE_PRUEBA
node Tests/etapa1_ui.js
```

El ejecutor PHP exige una base `cleanmvc_stage0_*` o `cleanmvc_test_*` y usuario
MySQL distinto de root. Las pruebas concurrentes confirman operaciones en esa
copia: restaurarla desde su respaldo al finalizar. No utilizar las credenciales
reales para preparar fixtures ni ejecutar `install.sql` contra una base con datos.

Sistema **POS / Inventario "La Popular"** basado en un framework PHP propio
(CleanMVC). Esta guía deja el sistema **listo y funcional** paso a paso.

Estado canónico verificado: **8 módulos**, **menú 1-19**, **4 roles**
(Administrador, Cajero, Bodeguero, Usuario), permisos de base y tablas de
negocio (productos, clientes, ventas, entradas, kardex y stock).

---

## Requisitos

| Requisito | Detalle |
|---|---|
| PHP | 8.x (probado en 8.3). Extensión `pdo_mysql` activa. |
| MySQL | 8+ / 9 (probado en MySQL 9.1.0 con WAMP). |
| Apache | `mod_rewrite` activo y `AllowOverride All` (`APP/.htaccess`). |
| Cliente `mysql` | Siempre con `--default-character-set=utf8mb4` (hay tildes en los seeds). |

> ⛔ **REGLA DE ORO: UN SOLO CAMINO** (los dos scripts son excluyentes, NO secuenciales)
>
> | Tu caso | Script a usar | El otro script |
> |---|---|---|
> | BD nueva / vacía | **A. `install.sql`** | No correr nada más (la convergencia no haría nada útil) |
> | BD existente con datos | **B. `migrations/20260910_convergencia_canonica.sql`** | **JAMÁS `install.sql`** (borra y recrea todo) |
>
> PROHIBIDO explícitamente:
>
> - ❌ `install.sql` sobre una BD con datos → **pérdida total** (empieza con `DROP DATABASE`).
> - ❌ Correr A y después B "por si acaso" → redundante; y B-después-A invertido → **vacía la BD**.
> - ❌ Cualquier archivo de `migrations/legacy/` sobre esta base.

---

## Instalación paso a paso (BD nueva — para dejar el sistema funcional)

### Paso 0. Pre-requisitos

1. Ten WAMP corriendo (MySQL + Apache verdes).
2. Copia el proyecto en tu web root de WAMP:
   `C:\wamp64\www\GIT_REPO\CleanMVC` (o la ruta que uses).
3. Confirma PHP con PDO MySQL:
   `C:\wamp64\bin\php\php8.3.14\php.exe -m | findstr pdo_mysql`

### Paso 1. Configurar la aplicación (`APP/Config/Config.php`)

Edita las secciones marcadas `[EDITAR]`:

```php
// 2. URL BASE: ruta real desde el navegador hasta la carpeta APP
const BASE_URL = "http://localhost/git_repo/CleanMVC/APP";

// 3. BASE DE DATOS: tu usuario/clave de MySQL
const DB_NAME      = "db_proyecto";
const DB_USER      = "root";
const DB_PASSWORD  = "tu_clave";       // vacío en WAMP por defecto
// DB_HOST, DB_CHARSET, DB_COLLATION y DB_TIMEZONE ya vienen correctos.

// 5. IDENTIDAD DEL SITIO: nombre del negocio, teléfono, email (opcional)
define('SITE_NAME', 'La Popular');
// ...
```

### Paso 2. Crear la base de datos (instalación fresca)

> ⚠️ **DESTRUCTIVO**: `install.sql` **borra y recrea `db_proyecto`**.
> Usar solo en instalación nueva o recuperación. JAMÁS contra producción
> sin respaldo (`mysqldump -u root -p db_proyecto > respaldo.sql`).
> Al terminar, **no correr migraciones**: el fresco ya queda canónico.
> El `USE db_proyecto` del script manda sobre la BD que se le pase por CLI.

**Windows (CMD):**

```bat
cd C:\wamp64\www\GIT_REPO\CleanMVC
C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe -u root -p --default-character-set=utf8mb4 < APP\Database\install.sql
```

**Linux / macOS / Git Bash:**

```bash
mysql -u root -p --default-character-set=utf8mb4 < APP/Database/install.sql
```

El script crea **28 tablas** (módulos, menú, permisos, usuarios, gestión,
institución, forma de pago, correlativos, configuración, **categorías,
proveedores, clientes, productos, stock, caja, ventas, kardex**) y **8 stored
procedures**, además de los seeds de arranque.

### Paso 3. Verificación mínima

```sql
SELECT COUNT(*) FROM modulo;    -- 8
SELECT COUNT(*) FROM menu_item; -- 19
SELECT COUNT(*) FROM permisos;  -- 22
SELECT COUNT(*) FROM rol;       -- 4
SELECT usuario FROM persona WHERE id_rol = 1; -- naraservices
SELECT COUNT(*) FROM producto;  -- 12 (stock y productos de ejemplo)
```

### Paso 4. Abrir el sistema y entrar

1. En el navegador: `http://localhost/git_repo/CleanMVC/APP`
   (ajusta a tu `BASE_URL`). Te redirige al login `Login`.
2. Acceso inicial:

| Usuario | Clave | Rol |
|---|---|---|
| `naraservices` | `adminnara2026` | Administrador (superadmin) |
| `mgonzales` | `123456` | Administrador (demo) |
| `jperez` (y los demás demo) | `123456` | Cajero |

3. **Cambiar la clave del superadmin tras el primer login** (opcional pero
   recomendado). Para "tener el sistema listo y funcional" basta con entrar.

### Paso 5. Roles y permisos precargados

| id | Rol | Accesos (permisos) |
|---|---|---|
| 1 | Administrador | Full en todos los módulos 1-8 |
| 2 | Cajero | Dashboard + **Punto de Venta** (r/w/u) + consulta de Inventario |
| 3 | Bodeguero | Dashboard + lectura Ventas + **Inventario completo** (r/w/u/d) |
| 4 | Usuario | Lectura base en 1,2,4,5,6,7,8 (módulo 3 Roles sin acceso) |

---

## B. BD existente (converger sin borrar nada)

Para una base ya en uso (linaje anterior: roles 1-2, módulos 1-6, menú 1-8),
un **solo script** idempotente (re-ejecutable sin daño) la lleva al estado
canónico actual:

```bash
mysql -u root -p --default-character-set=utf8mb4 db_proyecto < APP/Database/migrations/20260910_convergencia_canonica.sql
```

Qué hace:

- Crea `menu_item`, `manual` y la columna `modulo.tipo` si faltan.
- Normaliza módulos **1-8**, roles **1-4** (renombra el rol 2 "Usuario"→"Cajero"
  y reubica "Usuario" al id 4), y permisos según los bloques de `install.sql`.
- **Converge permisos de roles base (1-4)**: actualiza los valores y borra filas
  fuera del set canónico (ej. el antiguo `(2,3,1,1,1,0)`). Permisos custom de
  roles **>4 no se tocan**.
- Reconstruye el menú **1-19** por completo. AVISO: `menu_item` se rehace;
  los ítems custom se re-crean luego en **Gestión Menú**.
- **No toca `persona` ni datos de negocio** (clientes, productos, ventas…).
- Versiones anteriores (`20260905`, `20260908`, `20260909`,
  `create_manual_table`) están consolidadas aquí y archivadas en
  `migrations/legacy/` (no aplicar).

> ⛔ **NO aplicar nada de `migrations/legacy/`**, en especial
> `20250904_modulo_extend.sql`: es legado de otro proyecto
> (predios/activos/…) y corrompe los seeds.

---

## Estado canónico de referencia

| Módulo | Ruta | Menú |
|---|---|---|
| 1 Dashboard | /dashboard | 1 Dashboard |
| 2 Usuarios | /usuarios | 2 Usuarios (grupo) > 3 Usuarios, 4 Roles |
| 3 Roles | /roles | (hijo de 2) |
| 4 Gestión Módulos | /modulos | 6 (hijo de 5 Gestión) |
| 5 Manual | /manual | 8 Manual |
| 6 Gestión Menú | /menu | 7 (hijo de 5 Gestión) |
| 7 Ventas | /ventas | 9 Punto de Venta (grupo) > 10 Nueva Venta, 11 Clientes, 12 Caja |
| 8 Almacenes | /categorias | 13 Inventario (grupo) > 14..19 Productos, Categorías, Proveedores, Entradas, Kardex, Ajustes |

Constantes usadas por el código: `Libraries/Core/MenuMap.php` (`MOD_*`):

```php
MOD_DASHBOARD=1  MOD_USUARIOS=2   MOD_ROLES=3   MOD_GESTION_MODULOS=4
MOD_MANUAL=5     MOD_MENU=6       MOD_VENTAS=7  MOD_ALMACENES=8
```

Módulos del POS **implementados ya en `modulo`** (7-8) y con controladores en
`APP/Controllers/` (Ventas, Caja, Clientes, Productos, Categorías,
Proveedores, Entradas, Kardex, Ajustes).

---

## Problemas conocidos y solución

| Error / síntoma | Causa | Solución |
|---|---|---|
| `Unknown column 'tipo'` en seed de `modulo` | `install.sql` anterior al fix | Usar el `install.sql` actual (ya trae la columna) |
| `Unknown column 'implemented'/'ruta'...` al correr convergencia | BD de linaje muy vieja | Aplicar antes de nuevo su `install.sql` de ese momento o migrar manualmente |
| Sidebar vacío / cae a hardcode | Falta tabla `menu_item` | Instalar fresco o correr la convergencia actual |
| `VALUES() ... near '()'` en upserts | MySQL 9 eliminó `VALUES()` | Las migraciones canónicas usan `AS new ... new.col` |
| `DROP PROCEDURE x(); near '()'` | Sintaxis inválida en MySQL 9 | `DROP PROCEDURE x;` sin paréntesis |
| Tildes como `�` | Cliente sin utf8mb4 | Siempre `--default-character-set=utf8mb4` |
| Se aplicó la convergencia 2 veces | — | Es re-ejecutable sin daño (verificado) |
| Login como superadmin no aparece en listados | `sp_select_personas_con_rol` viejo | El `install.sql` actual (y la convergencia) instalan el SP con `p_es_admin` TINYINT; `Persona::selectPersonas(true)` lo incluye |