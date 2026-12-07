<?php
/**
 * Menu.php - Controlador de gestión del menú lateral
 * Sistema CleanMVC - Menú independiente de módulos
 *
 * CRUD de `menu_item` + reordenamiento drag & drop.
 * Seguridad: requireLogin + getPermisos + requirePermiso r/w/u/d + CSRF
 * Patrón: consistente con Usuarios/Roles/Modulos (v2.0).
 *
 * REGLAS DE JERARQUÍA (2 niveles, ver setMenuItem):
 *   • GRUPO: sin módulo, ruta '#' automática, SOLO en raíz (sin padre).
 *     No pide permiso propio: se muestra si tiene ≥1 hijo legible.
 *   • HIJO: SIEMPRE vinculado a un módulo activo; padre obligatoriamente raíz.
 *     Si no indica ruta, hereda la del módulo (enlace siempre funcional).
 *   • Si la ruta aún no tiene controlador físico, se guarda como no implementado
 *     (oculto del sidebar hasta crear el Controller). Ver MenuMap::isRouteImplemented.
 *   • Un elemento con hijos no puede pasar a ser hijo (3er nivel no se renderiza).
 */

class Menu extends Controllers
{
    public function __construct()
    {
        parent::__construct();
        $this->requireLogin();
getPermisos(MenuMap::MOD_MENU);
    }

    public function index()
    {
        $this->requirePermiso('r');

        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = token(); }

        $data['page_tag']          = "Gestión de Menú";
        $data['page_title']        = "Gestión de Menú";
        $data['page_name']         = "menu";
        $data['page_functions_js'] = "functions_menu.js";

        $esSuperadmin = (int)($_SESSION['userData']['idrol'] ?? 0) === 1;
        $puedeCrear = $esSuperadmin || !empty($_SESSION['permisosMod']['w']);
        $acciones = '';
        if ($puedeCrear) {
            $acciones .= '<button class="btn btn-primary ml-3 align-self-center" type="button" onclick="openModal();" title="Crear nuevo elemento"><i class="fas fa-plus-circle mr-1"></i> Nuevo Elemento</button>';
        }
        $data['header'] = [
            'icon'    => 'fa-bars',
            'title'   => 'Gestión de Menú',
            'sub'     => 'Administrar la estructura del menú lateral del panel',
            'actions' => $acciones
        ];

        $this->views->getView($this, "menu", $data);
    }

    /* ====================================================================
     * AJAX - LECTURA
     * ================================================================== */

    /**
     * Listado paginado para DataTables serverSide.
     */
    public function getMenuItems(): void
    {
        $this->requirePermiso('r');

        // ServerSide DataTables
        if (isset($_POST['draw'])) {
            $draw   = (int)($_POST['draw'] ?? 0);
            $start  = max(0, (int)($_POST['start'] ?? 0));
            $length = (int)($_POST['length'] ?? 10);
            if ($length <= 0 || $length > 100) { $length = 10; }

            $search = trim((string)($_POST['search']['value'] ?? ''));
            $search = substr($search, 0, 80);

            $orderIdx = (int)($_POST['order'][0]['column'] ?? 0);
            $orderDir = strtolower((string)($_POST['order'][0]['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
            $columns = ['idmenu_item', 'titulo', 'ruta', 'icono', 'orden', 'status'];
            $orderCol = $columns[$orderIdx] ?? 'orden';

            $recordsTotal    = $this->model->countMenuItems('');
            $recordsFiltered = $search === '' ? $recordsTotal : $this->model->countMenuItems($search);
            $rows = $this->model->selectMenuItemsPaginated($start, $length, $search, $orderCol, $orderDir);

            foreach ($rows as $i => $item) {
                $esGrupo = empty($item['modulo_id']);
                $rows[$i]['status']      = $this->formatStatus($item['status']);
                $rows[$i]['implemented'] = ((int)$item['implemented'] === 1)
                    ? '<span class="badge badge-success">Sí</span>'
                    : '<span class="badge badge-secondary">No</span>';
                $rows[$i]['visible']     = ((int)$item['visible'] === 1)
                    ? '<span class="badge badge-success">Sí</span>'
                    : '<span class="badge badge-warning">No</span>';
                $rows[$i]['icono']       = '<i class="fa ' . htmlspecialchars($item['icono'] ?? 'fa-cube', ENT_QUOTES, 'UTF-8') . '"></i> ' . htmlspecialchars($item['icono'] ?? '', ENT_QUOTES, 'UTF-8');
                // Título con insignia identificadora de grupo (además corrige XSS: antes iba crudo)
                $rows[$i]['titulo'] = htmlspecialchars($item['titulo'] ?? '', ENT_QUOTES, 'UTF-8')
                    . ($esGrupo ? ' <span class="badge badge-info">Grupo</span>' : '');
                // Módulo: insignia en lugar del "N/A" genérico
                $rows[$i]['modulo_titulo'] = $esGrupo
                    ? '<span class="badge badge-info">Grupo</span>'
                    : htmlspecialchars($item['modulo_titulo'] ?? '—', ENT_QUOTES, 'UTF-8');
                // Ruta: texto amigable en grupos en lugar del '#' crudo
                $ruta = (string)($item['ruta'] ?? '');
                $rows[$i]['ruta'] = ($ruta === '' || $ruta === '#')
                    ? '<span class="text-muted">sin enlace</span>'
                    : htmlspecialchars($ruta, ENT_QUOTES, 'UTF-8');
                $rows[$i]['options']     = $this->generateActionButtons($item);
            }

            $this->jsonResponse([
                'draw' => $draw,
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $rows
            ]);
        }

        // Fallback legacy
        $arrData = $this->model->selectMenuItems();
        $this->jsonResponse($arrData);
    }

    /**
     * Detalle de un elemento por ID.
     */
    public function getMenuItem($id): void
    {
        $this->requirePermiso('r');
        $id = (int)$id;
        if ($id <= 0) { $this->jsonResponse(['status' => false, 'msg' => 'ID inválido'], 400); }
        $data = $this->model->selectMenuItem($id);
        if (empty($data)) { $this->jsonResponse(['status' => false, 'msg' => 'Elemento no encontrado'], 404); }
        $this->jsonResponse(['status' => true, 'data' => $data]);
    }

    /**
     * Select de módulos disponibles (para formulario).
     * Cada opción lleva data-ruta/data-icono para auto-completar el enlace del hijo.
     */
    public function getSelectModulos(): void
    {
        $this->requirePermiso('r');
        $arrData = $this->model->selectAllModulos();
        $html = '<option value="">-- Sin módulo (grupo) --</option>';
        foreach ($arrData as $m) {
            $html .= '<option value="' . (int)$m['idmodulo'] . '"'
                . ' data-ruta="' . htmlspecialchars($m['ruta'] ?? '#', ENT_QUOTES, 'UTF-8') . '"'
                . ' data-icono="' . htmlspecialchars($m['icono'] ?? 'fa-cube', ENT_QUOTES, 'UTF-8') . '">'
                . htmlspecialchars($m['titulo'], ENT_QUOTES, 'UTF-8')
                . ' (' . htmlspecialchars($m['ruta'], ENT_QUOTES, 'UTF-8') . ')</option>';
        }
        echo $html;
        exit;
    }

    /**
     * Select de padres disponibles (para formulario).
     */
    public function getSelectParents(): void
    {
        $this->requirePermiso('r');
        $idActual = (int)($_GET['exclude'] ?? 0);
        $arrData = $this->model->selectParents($idActual);
        $html = '<option value="">-- Raíz (nivel superior) --</option>';
        foreach ($arrData as $m) {
            $html .= '<option value="' . (int)$m['idmenu_item'] . '">'
                . htmlspecialchars($m['titulo'], ENT_QUOTES, 'UTF-8') . '</option>';
        }
        echo $html;
        exit;
    }

    /* ====================================================================
     * AJAX - ESCRITURA
     * ================================================================== */

    /**
     * Crear o actualizar elemento del menú.
     */
    public function setMenuItem(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requireCsrf();

        $idItem = (int)($_POST['idMenuItem'] ?? 0);
        $this->requirePermiso($idItem === 0 ? 'w' : 'u');

        $data = [
            'titulo'      => strClean($_POST['txtTitulo'] ?? ''),
            'icono'       => strClean($_POST['txtIcono'] ?? 'fa-cube'),
            'ruta'        => strClean($_POST['txtRuta'] ?? '#'),
            'modulo_id'   => !empty($_POST['listModulo']) ? (int)$_POST['listModulo'] : null,
            'parent_id'   => !empty($_POST['listParent']) ? (int)$_POST['listParent'] : null,
            'orden'       => (int)($_POST['txtOrden'] ?? 0),
            'visible'     => !empty($_POST['chkVisible']) ? 1 : 0,
            'implemented' => !empty($_POST['chkImplemented']) ? 1 : 0,
            'status'      => (int)($_POST['listStatus'] ?? 1),
        ];

        // Validaciones base
        if (trim($data['titulo']) === '') {
            $this->jsonResponse(['status' => false, 'msg' => 'El título es obligatorio'], 400);
        }
        if (strlen($data['titulo']) < 2 || strlen($data['titulo']) > 60) {
            $this->jsonResponse(['status' => false, 'msg' => 'El título debe tener entre 2 y 60 caracteres'], 400);
        }
        if ($data['orden'] < 0 || $data['orden'] > 999) {
            $this->jsonResponse(['status' => false, 'msg' => 'Orden debe estar entre 0 y 999'], 400);
        }
        if (!in_array($data['status'], [0, 1], true)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Estado no válido'], 400);
        }

        // Reglas de jerarquía: 2 niveles (grupo raíz / hijo con módulo)
        $esGrupo = empty($data['modulo_id']);
        $esHijo  = !empty($data['parent_id']);
        // Grupo = contenedor sin enlace (vive solo en la raíz); hijo = enlace a
        // módulo (el grupo solo agrupa). Sin módulo + con padre no es ninguno.
        if ($esGrupo && $esHijo) {
            $this->jsonResponse(['status' => false, 'msg' => 'Sin módulo y con padre no es válido: los grupos van en la raíz y los hijos llevan módulo'], 400);
        }
        // El módulo vinculado debe existir y estar activo
        if (!$esGrupo) {
            $mod = $this->model->select(
                "SELECT idmodulo, ruta FROM modulo WHERE idmodulo = ? AND status != 10 LIMIT 1",
                [(int)$data['modulo_id']]
            );
            if (empty($mod)) {
                $this->jsonResponse(['status' => false, 'msg' => 'El módulo seleccionado no existe o está inactivo'], 400);
            }
            // Sin ruta indicada hereda la del módulo: el enlace siempre es funcional
            if (trim((string)$data['ruta']) === '' || $data['ruta'] === '#') {
                $data['ruta'] = $mod['ruta'];
            }
        } else {
            $data['ruta'] = '#';
        }
        // Formato de ruta para elementos con enlace
        if (!$esGrupo && $data['ruta'] !== '#') {
            if (!preg_match('#^/[a-z0-9_\-/]+$#', (string)$data['ruta'])) {
                $this->jsonResponse(['status' => false, 'msg' => 'Ruta no válida. Use minúsculas y debe iniciar con / (ej: /inventario)'], 400);
            }
            if (strpos((string)$data['ruta'], '//') !== false) {
                $this->jsonResponse(['status' => false, 'msg' => 'Ruta no puede contener //'], 400);
            }
        }
        // Prevenir ciclo: un elemento no puede ser padre de sí mismo
        if ($esHijo && (int)$data['parent_id'] === $idItem) {
            $this->jsonResponse(['status' => false, 'msg' => 'Un elemento no puede ser padre de sí mismo'], 400);
        }
        // El padre debe existir Y ser raíz (el sidebar no renderiza 3er nivel)
        if ($esHijo) {
            $padre = $this->model->select(
                "SELECT idmenu_item, parent_id FROM menu_item WHERE idmenu_item = ? AND status != 10",
                [(int)$data['parent_id']]
            );
            if (empty($padre)) {
                $this->jsonResponse(['status' => false, 'msg' => 'El elemento padre no existe'], 400);
            }
            if (!empty($padre['parent_id'])) {
                $this->jsonResponse(['status' => false, 'msg' => 'Solo 2 niveles: el padre debe ser un elemento raíz'], 400);
            }
            // Un elemento con hijos no puede pasar a ser hijo (quedaría invisible)
            if ($idItem > 0) {
                $hijos = $this->model->select(
                    "SELECT COUNT(*) AS total FROM menu_item WHERE parent_id = ? AND status != 10",
                    [$idItem]
                );
                if (!empty($hijos) && (int)$hijos['total'] > 0) {
                    $this->jsonResponse(['status' => false, 'msg' => 'Este elemento tiene hijos: debe permanecer en la raíz'], 400);
                }
            }
        }
        // Si la ruta aún no tiene controlador, se guarda como no implementado
        // (oculto del sidebar hasta crear el Controller). Garantiza enlaces funcionales.
        $avisoImpl = '';
        if (!$esGrupo && !empty($data['implemented']) && $data['ruta'] !== '#' && !MenuMap::isRouteImplemented((string)$data['ruta'])) {
            $data['implemented'] = 0;
            $avisoImpl = ' (la ruta aún no tiene controlador: quedó marcado no implementado)';
        }

        try {
            $result = ($idItem === 0)
                ? $this->model->insertMenuItem($data)
                : $this->model->updateMenuItem($idItem, $data);

            $status = $result['status'] ?? RESPONSE_ERROR;
            switch ($status) {
                case RESPONSE_SUCCESS:
                    log_message('Elemento de menú guardado', 'info', ['id' => $idItem]);
                    $this->jsonResponse(['status' => true, 'msg' => ($result['message'] ?? 'Guardado correctamente') . $avisoImpl]);
                    break;
                case RESPONSE_NOT_FOUND:
                    $this->jsonResponse(['status' => false, 'msg' => $result['message'] ?? 'No encontrado'], 404);
                    break;
                default:
                    $extra = isset($result['errors']) ? ' Revise: ' . implode(', ', array_keys($result['errors'])) . '.' : '';
                    $this->jsonResponse(['status' => false, 'msg' => ($result['message'] ?? 'Error') . $extra], 400);
            }
        } catch (Throwable $e) {
            error_log("[Menu] setMenuItem EXC: " . $e->getMessage());
            $this->jsonResponse(['status' => false, 'msg' => 'Error interno del servidor'], 500);
        }
    }

    /**
     * Eliminar elemento del menú (soft delete).
     */
    public function deleteMenuItem(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requireCsrf();
        $this->requirePermiso('d');

        $id = (int)($_POST['idMenuItem'] ?? 0);
        if ($id <= 0) { $this->jsonResponse(['status' => false, 'msg' => 'ID no válido'], 400); }

        $result = $this->model->deleteMenuItem($id);
        if (!empty($result['success'])) {
            log_message('Elemento de menú eliminado', 'info', ['id' => $id]);
            $this->jsonResponse(['status' => true, 'msg' => $result['message']]);
        }
        $this->jsonResponse(['status' => false, 'msg' => $result['message'] ?? 'Error al eliminar'], 400);
    }

    /**
     * Reordenar elementos (drag & drop).
     * Recibe JSON con array de [id, orden, parent_id].
     */
    public function reorder(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requireCsrf();
        $this->requirePermiso('u');

        $items = json_decode($_POST['items'] ?? '[]', true);
        if (empty($items) || !is_array($items)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Datos de orden inválidos'], 400);
        }

        // Validar estructura
        foreach ($items as $item) {
            if (empty($item['id']) || !isset($item['orden'])) {
                $this->jsonResponse(['status' => false, 'msg' => 'Estructura de datos inválida'], 400);
            }
        }

        $ok = $this->model->reorder($items);
        if ($ok) {
            log_message('Menú reordenado', 'info', ['elementos' => count($items)]);
            $this->jsonResponse(['status' => true, 'msg' => 'Orden actualizado correctamente']);
        }
        $this->jsonResponse(['status' => false, 'msg' => 'Error al actualizar el orden'], 500);
    }

    /* ====================================================================
     * HELPERS PRESENTACIÓN
     * ================================================================== */

    private function formatStatus($status): string
    {
        return ((int)$status === 1)
            ? '<span class="badge badge-success">Activo</span>'
            : '<span class="badge badge-danger">Inactivo</span>';
    }

    private function generateActionButtons(array $item): string
    {
        $btnView = $btnEdit = $btnDelete = '';
        $id = (int)$item['idmenu_item'];

        if (!empty($_SESSION['permisosMod']['r'])) {
            $btnView = '<button class="btn btn-info btn-sm" onClick="fntViewMenuItem(' . $id . ')" title="Ver"><i class="far fa-eye"></i></button> ';
        }
        if (!empty($_SESSION['permisosMod']['u'])) {
            $btnEdit = '<button class="btn btn-primary btn-sm" onClick="fntEditMenuItem(' . $id . ')" title="Editar"><i class="fas fa-pencil-alt"></i></button> ';
        }
        // Solo elementos no base (id>8, el menú canónico 1-8 es plantilla) pueden eliminarse
        if (!empty($_SESSION['permisosMod']['d']) && $id > 8) {
            $btnDelete = '<button class="btn btn-danger btn-sm" onClick="fntDeleteMenuItem(' . $id . ')" title="Eliminar"><i class="far fa-trash-alt"></i></button> ';
        }
        return '<div class="text-center">' . $btnView . $btnEdit . $btnDelete . '</div>';
    }
}
