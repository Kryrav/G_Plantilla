<?php
// ============================================================================
// MenuMap.php - Mapa central de módulos, navegación y plugins
// Sistema CleanMVC - Documentación para desarrolladores
// ============================================================================
// ÚNICA fuente de verdad para:
//   1. IDs de módulo (tabla `modulo` — para permisos).
//   2. Estructura del sidebar (label/icono/ruta/hijos/implemented) desde `menu_item`.
//   3. Plugins JS requeridos por sección (footer_admin carga solo lo necesario).
//
// ARQUITECTURA DE MENÚ INDEPENDIENTE:
//   El menú lateral se gestiona desde la tabla `menu_item`, separada de `modulo`.
//   Esto permite reorganizar el menú sin modificar los módulos.
//
// JERARQUÍA DE MENÚ (3 niveles lógicos):
//   • MENÚ RAÍZ: fila `menu_item` con `parent_id = NULL`, `implemented=1`, `status=1`
//     Aparece como ítem top-level en `nav_admin.php:40`.
//
//   • MENÚ PADRE (treeview): raíz con `children` no vacío.
//     Se renderiza en `nav_admin.php:59` `<li class="treeview">` con toggle.
//     Los hijos se infieren por `parent_id` en `menu_item`.
//
//   • MENÚ HIJO: fila `menu_item` con `parent_id = <id_padre>`
//     No aparece como top-level; se agrupa bajo su padre.
//
// FLUJO DE DATOS:
//   menu_item (BD) -> MenuMap::items() -> nav_admin.php -> sidebar HTML
//   modulo (BD) -> permisos -> canRead() -> filtro de visibilidad
//
// Reglas generales:
//  • 'implemented' => false oculta el ítem aunque exista permiso (evita 404).
//  • 'visible' => false oculta el ítem del menú (pero el módulo sigue funcionando).
//  • `orden` INT determina posición en el sidebar.
//  • `ruta` VARCHAR60 debe iniciar con `/` (ej: /inventario).
//  • `icono` VARCHAR30 FontAwesome `fa-xxx` (ej: fa-cube).
//  • `status` 1=Activo, 0=Inactivo, 10=Eliminado.
// ============================================================================

class MenuMap
{
    /* ---- IDs de módulo (tabla `modulo`) BASE PRINCIPAL correlativa 1-6 --------
     * Todos los módulos actuales son principales básicos tipo plantilla
     * (protegidos contra borrado en ModulosModel::deleteModulo, id<=6).
     * NOTA: el antiguo MOD_MESERO=6 se retiró con el módulo Mesero; el id 6
     * lo ocupa Gestión Menú. No reutilizar ids de módulos eliminados. */
    public const MOD_DASHBOARD       = 1;
    public const MOD_USUARIOS        = 2;
    public const MOD_ROLES           = 3;
    public const MOD_GESTION_MODULOS = 4;
    public const MOD_MANUAL          = 5;
    public const MOD_MENU            = 6;
    
    public const MOD_VENTAS          = 7;
    public const MOD_ALMACENES       = 8;
    public const MOD_CAJA            = 9;
    public const MOD_KARDEX          = 10;
    public const MOD_AJUSTES         = 11;
    public const MOD_PEDIDOS         = 12;
    public const MOD_CONFIGURACION   = 13; // Fallback hardcode; la fila 13 sí existe en tabla `modulo`

    /**
     * Definición del sidebar. Orden = orden de aparición.
     * Carga dinámica desde BD `menu_item` (título, icono, ruta, orden, visible, implemented).
     * Si la tabla no existe o falla, fallback al mapa hardcode (solo instalación sin migración).
     * Resultado cacheado en request: nav_admin + page_header lo llaman 2 veces por página.
     *
     * @return array
     */
    public static function items(): array
    {
        static $cache = null;
        if ($cache !== null) { return $cache; }
        // Intento dinámico: si falla, fallback hardcode
        try {
            $dyn = self::loadDynamicItems();
            if (!empty($dyn)) {
                return $cache = $dyn;
            }
        } catch (Throwable $e) {
            error_log("[MenuMap] items dynamic fallback: " . $e->getMessage());
        }
        return $cache = self::hardcodedItems();
    }

    /**
     * Mapa hardcode de rescate (solo base 1-5). Úsese únicamente si `menu_item` no existe.
     */
    private static function hardcodedItems(): array
    {
        return [

            self::MOD_DASHBOARD => [
                'label'       => 'Dashboard',
                'icon'        => 'fa-dashboard',
                'route'       => '/dashboard',
                'implemented' => true,
            ],

            self::MOD_ALMACENES => [
                'label'       => 'Inventario',
                'icon'        => 'fa-archive',
                'route'       => '/categorias',
                'implemented' => true,
                'children'    => [
                    ['route' => '/categorias',   'label' => 'Categorías',             'mod' => self::MOD_ALMACENES],
                    ['route' => '/proveedores',  'label' => 'Proveedores',            'mod' => self::MOD_ALMACENES],
                    ['route' => '/productos',    'label' => 'Productos',              'mod' => self::MOD_ALMACENES],
                    ['route' => '/entradas',     'label' => 'Entradas',               'mod' => self::MOD_ALMACENES],
                    ['route' => '/kardex',      'label' => 'Existencias y Kardex',   'mod' => self::MOD_KARDEX],
                    ['route' => '/ajustes',      'label' => 'Ajustes de inventario', 'mod' => self::MOD_AJUSTES],
                ],
            ],

            self::MOD_VENTAS => [
                'label' => 'Ventas', 'icon' => 'fa-shopping-cart', 'route' => '/ventas', 'implemented' => true,
'children' => [
                    ['route' => '/ventas', 'label' => 'Nueva venta', 'mod' => self::MOD_VENTAS],
                    ['route' => '/ventas/historial', 'label' => 'Historial de ventas', 'mod' => self::MOD_VENTAS],
                    ['route' => '/clientes', 'label' => 'Clientes', 'mod' => self::MOD_VENTAS],
                    ['route' => '/caja', 'label' => 'Caja', 'mod' => self::MOD_CAJA],
                ],
            ],
            self::MOD_USUARIOS => [
                'label'       => 'Usuarios',
                'icon'        => 'fa-users',
                'route'       => '/usuarios',
                'implemented' => true,
                'children'    => [
                    ['route' => '/usuarios', 'label' => 'Usuarios',       'mod' => self::MOD_USUARIOS],
                    ['route' => '/roles',    'label' => 'Roles y Permisos','mod' => self::MOD_USUARIOS],
                ],
            ],

            self::MOD_CONFIGURACION => [
                'label'       => 'Configuración',
                'icon'        => 'fa-gear',
                'route'       => '/configuracion',
                'implemented' => false, // oculto: Pendiente crear Controllers/Configuracion.php
                'children'    => [
                    ['route' => '/configuracion', 'label' => 'Datos de la Empresa', 'mod' => self::MOD_CONFIGURACION],
                ],
            ],

            self::MOD_MANUAL => [
                'label'       => 'Manual Desarrollador',
                'icon'        => 'fa-book',
                'route'       => '/manual',
                'implemented' => true,
            ],

         
        ];
    }

    /**
     * Carga dinámica desde BD `menu_item` (menú independiente de módulos).
     * Si falla (sin tabla o sin conexión), retorna vacío y se usa hardcode.
     *
     * Estructura de menu_item:
     *   - idmenu_item: PK del elemento del menú
     *   - modulo_id: FK a modulo (NULL = grupo/contenedor sin módulo)
     *   - parent_id: padre en la jerarquía del menú (NULL = raíz)
     *   - titulo: label visible en el sidebar
     *   - icono: clase FontAwesome (fa-xxx)
     *   - ruta: ruta interna (# para grupo)
     *   - orden: posición en el menú
     *   - visible: 1=visible, 0=oculto
     *   - implemented: 1=tiene controlador, 0=solo grupo
     *   - status: 1=activo, 10=eliminado
     */
    private static function loadDynamicItems(): array
    {
        try {
            if (!class_exists('Conexion') || !defined('DB_HOST')) {
                return [];
            }
            $pdo = Conexion::getInstance()->getConnection();

            // Verificar si existe la tabla menu_item
            $tableExists = $pdo->query("SHOW TABLES LIKE 'menu_item'")->fetch();
            if (!$tableExists) {
                return [];
            }

            // Leer todos los elementos del menú activos
            $rows = $pdo->query(
                "SELECT idmenu_item, modulo_id, parent_id, titulo, icono, ruta, orden, visible, implemented, status
                 FROM menu_item WHERE status != 10 ORDER BY orden ASC, idmenu_item ASC"
            )->fetchAll();
            if (empty($rows)) { return []; }

            // Paso 1: crear mapa flat de todos los elementos
            $flat = [];
            foreach ($rows as $r) {
                $id = (int)$r['idmenu_item'];
                $flat[$id] = [
                    'id'          => $id,
                    'modulo_id'   => isset($r['modulo_id']) ? (int)$r['modulo_id'] : null,
                    'parent_id'   => isset($r['parent_id']) ? (int)$r['parent_id'] : null,
                    'label'       => $r['titulo'],
                    'icon'        => $r['icono'] ?? 'fa-cube',
                    'route'       => $r['ruta'] ?? '#',
                    'implemented' => (int)$r['implemented'] === 1,
                    'visible'     => (int)$r['visible'] === 1,
                ];
            }

            // Paso 2: construir árbol padre→hijos
            $items = [];
            $childrenMap = [];

            foreach ($flat as $id => &$item) {
                $parentId = $item['parent_id'];
                $modId = $item['modulo_id'];
                unset($item['parent_id']);

                if ($parentId !== null && isset($flat[$parentId])) {
                    // Es hijo: agrupar bajo padre (lleva visible/implemented para filtrar en nav)
                    $childrenMap[$parentId][] = [
                        'route'       => $item['route'],
                        'label'       => $item['label'],
                        'mod'         => $modId,
                        'id'          => $id,
                        'visible'     => $item['visible'],
                        'implemented' => $item['implemented'],
                    ];
                } else {
                    // Es raíz
                    $items[$id] = $item;
                }
            }
            unset($item);

            // Paso 3: inyectar hijos en sus padres
            foreach ($items as $id => &$item) {
                $dynamicChildren = $childrenMap[$id] ?? [];
                if (!empty($dynamicChildren)) {
                    $item['children'] = $dynamicChildren;
                }
            }
            unset($item);

            return $items;
        } catch (Throwable $e) {
            error_log("[MenuMap] loadDynamicItems fallback: " . $e->getMessage());
            return [];
        }
    }

    /**
     * ¿El usuario actual puede VER el ítem (permiso r sobre su módulo)?
     */
    public static function canRead(int $moduleId): bool
    {
        if ((int) ($_SESSION['userData']['idrol'] ?? 0) === 1) {
            return true; // superadmin
        }
        return !empty($_SESSION['permisos'][$moduleId]['r']);
    }

    /**
     * Verifica si la ruta tiene controlador físico (evita 404).
     * Ej: /dashboard -> Controllers/Dashboard.php, /usuarios -> Usuarios.php
     * Para tipo grupo (ruta #) siempre true (no necesita controlador).
     * Usado por nav_admin para ocultar módulos sin archivos.
     */
    public static function isRouteImplemented(string $route): bool
    {
        if (trim($route) === '' || trim($route) === '#') {
            return true; // grupo sin ruta, solo contenedor
        }
        $segment = strtolower(ltrim(trim($route), '/'));
        $segment = explode('/', $segment)[0];
        if ($segment === '' || $segment === 'dashboard' || $segment === 'home') {
            return true; // siempre existe Home/Dashboard
        }
        // Mapeo especial: /roles -> Roles.php (hijo de usuarios)
        $map = [
            'roles' => 'Roles',
            'usuarios' => 'Usuarios',
            'modulos' => 'Modulos',
            'mollinedo' => 'Mollinedo',
            'dashboard' => 'Dashboard',
            'predios' => 'Predios',
            'activos' => 'Activos',
            'productos' => 'Productos',
            'noticias' => 'Noticias',
            'configuracion' => 'Configuracion',
            'zonas' => 'Zonas',
            'gestionmuni' => 'Gestionmuni',
        ];
        $controller = $map[$segment] ?? ucfirst($segment);
        // Verificar en APP/Controllers
        $base = dirname(__DIR__, 2); // APP/
        // Probar con case-sensitive y ucfirst
        if (is_file($base . "/Controllers/{$controller}.php")) { return true; }
        if (is_file($base . "/Controllers/" . ucfirst($segment) . ".php")) { return true; }
        // También verificar vía Autoload (por si está en otro path)
        return false;
    }

    /**
     * Color institucional del rol — paleta verde institucional.
     * Consistencia con custom-colors.css: --color-primary / --color-primary-light
     */
    public static function roleColor(int $idrol): string
    {
        if ($idrol === 1) {
            return '#0c3b7a'; // azul Roboré principal
        }
        $paleta = [
            '#1a5ab5', // azul claro Roboré
            '#0e7c3e', // verde bandera
            '#082a54', // azul noche Roboré
            '#18a04e', // verde claro
            '#0a5c2e', // verde oscuro
            '#2c5282', // azul medio (compat)
            '#1b7a3f', // verde intermedio
            '#3b6ea5', // azul acero
        ];
        if ($idrol <= 0) { return '#0c3b7a'; }
        return $paleta[($idrol - 2) % count($paleta)];
    }

    /**
     * Plugins JS que una sección necesita (carga condicional).
     * Clave = primer segmento de la ruta; valores dentro de:
     *   datatables · buttons · select · charts
     * sweetalert/pace/core se cargan siempre (usados transversalmente).
     */
    public static function pluginsFor(string $segment): array
    {
        $map = [
            'dashboard'      => [],
            'usuarios'       => ['datatables', 'buttons', 'select'],
            'roles'          => ['datatables'],
            'modulos'        => ['datatables', 'buttons', 'select'],
            'menu'           => ['datatables', 'buttons', 'select'],
            'predios'        => ['datatables', 'buttons', 'select'],
            'contribuyentes' => ['datatables', 'select'],
            'tramites'       => ['datatables', 'buttons', 'select'],
            'certificaciones'=> ['datatables', 'buttons'],
            'activos'        => ['datatables', 'buttons', 'select'],
            'ordenescompra'  => ['datatables', 'buttons', 'select'],
            'proveedores'    => ['datatables', 'select'],
            'asignaciones'   => ['datatables', 'select'],
            'productos'      => ['datatables', 'buttons', 'select'],
            'clientes'       => ['datatables'],
            'ventas'         => ['datatables', 'select'],
            'pedidos'        => ['datatables', 'select'],
            'entradas'       => ['datatables', 'buttons', 'select'],
            'requisiciones'  => ['datatables', 'buttons', 'select'],
            'kardex'         => ['datatables'],
            'ajustes'        => [],
            'noticias'       => ['datatables', 'buttons'],
            'normativa'      => ['datatables', 'buttons'],
            'turismo'        => ['datatables', 'buttons'],
            'agenda'         => ['datatables'],
            'configuracion'  => [],
            'zonas'          => ['datatables'],
            'unidades'       => ['datatables', 'select'],
            'gestionmuni'    => ['datatables'],
            'tipotramite'    => ['datatables'],
            'categoriaactivo'=> ['datatables'],
            'categorias'     => ['datatables'],
            'proveedores'    => ['datatables', 'select'],
            'activos'        => ['datatables', 'buttons', 'select'],
        ];

        return $map[$segment] ?? ['datatables'];
    }
}
