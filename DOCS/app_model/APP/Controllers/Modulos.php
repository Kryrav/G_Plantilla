<?php
/**
 * Modulos.php - Controlador de gestión de módulos del sistema
 * Sistema CleanMVC - Módulo de automatización (Fase 1)
 *
 * Rol: CRUD de `modulo` (identidad + permisos) + orquestación del generador scaffolding
 * (fila modulo + permisos admin + archivos + tabla + entrada menu_item).
 * La presentación del sidebar vive en Gestión Menú (`menu_item`); este módulo no la gestiona.
 * Seguridad: requireLogin + getPermisos(MOD_GESTION_MODULOS) + requirePermiso r/w/u/d + CSRF
 * Patrón: idéntico a Usuarios/Roles (v2.0) para consistencia.
 */

class Modulos extends Controllers
{
    public function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        getPermisos(MenuMap::MOD_GESTION_MODULOS);
    }

    public function index()
    {
        $this->requirePermiso('r');

        $data['mod_stats'] = method_exists($this->model, 'getModuloStats')
            ? $this->model->getModuloStats()
            : ['total'=>0,'activos'=>0,'inactivos'=>0];

        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = token(); }

        $data['page_tag']          = "Gestión Módulos";
        $data['page_title']        = "Gestión Módulos";
        $data['page_name']         = "modulos";
        $data['page_functions_js'] = "functions_modulos.js";
        // Header estandarizado
        $esSuperadmin = (int)($_SESSION['userData']['idrol'] ?? 0) === 1;
        $puedeCrear = $esSuperadmin || !empty($_SESSION['permisosMod']['w']);
        $acciones = '';
        if ($puedeCrear) {
            $acciones .= '<button class="btn btn-primary ml-3 align-self-center" type="button" onclick="openModal();" title="Crear nuevo módulo"><i class="fas fa-plus-circle mr-1"></i> Nuevo Módulo</button>';
        }
        if ($esSuperadmin) {
            $acciones .= '<button class="btn btn-warning ml-2 align-self-center" type="button" onclick="openScaffoldModal();" title="Generar scaffolding"><i class="fas fa-code mr-1"></i> Scaffolding</button>';
        }
        $data['header'] = [
            'icon' => 'fa-puzzle-piece',
            'title' => 'Gestión de Módulos',
            'sub' => 'Administración y automatización de módulos del sistema',
            'actions' => $acciones
        ];

        $this->views->getView($this, "modulos", $data);
    }

    /* ====================================================================
     * AJAX - LECTURA
     * ================================================================== */

    public function getModulos(): void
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
            $columns = ['idmodulo','titulo','ruta','icono','tipo','orden','status'];
            $orderCol = $columns[$orderIdx] ?? 'orden';

            $recordsTotal    = $this->model->countModulos('');
            $recordsFiltered = $search === '' ? $recordsTotal : $this->model->countModulos($search);
            $rows = $this->model->selectModulosPaginated($start, $length, $search, $orderCol, $orderDir);

            foreach ($rows as $i => $mod) {
                $rows[$i]['status']      = $this->formatStatus($mod['status'], $mod['implemented']);
                $rows[$i]['ruta']        = htmlspecialchars($mod['ruta'] ?? '', ENT_QUOTES, 'UTF-8');
                $rows[$i]['icono']       = '<i class="fa ' . htmlspecialchars($mod['icono'] ?? 'fa-cube', ENT_QUOTES, 'UTF-8') . '"></i> ' . htmlspecialchars($mod['icono'] ?? '', ENT_QUOTES, 'UTF-8');
                $rows[$i]['tipo']        = ($mod['tipo'] ?? 'modulo') === 'grupo' ? '<span class="badge badge-info">Grupo</span>' : '<span class="badge badge-primary">Módulo</span>';
                $rows[$i]['implemented'] = ((int)$mod['implemented'] === 1)
                    ? '<span class="badge badge-success">Sí</span>'
                    : '<span class="badge badge-secondary">No</span>';
                $rows[$i]['options']     = $this->generateActionButtons($mod);
            }

            $this->jsonResponse([
                'draw' => $draw,
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $rows
            ]);
        }

        // Fallback legacy
        $arrData = $this->model->selectModulos();
        foreach ($arrData as $i => $mod) {
            $arrData[$i]['status']  = $this->formatStatus($mod['status'], $mod['implemented']);
            $arrData[$i]['options'] = $this->generateActionButtons($mod);
        }
        $this->jsonResponse($arrData);
    }

    public function getModulo($idmodulo): void
    {
        $this->requirePermiso('r');
        $id = (int)$idmodulo;
        if ($id <= 0) { $this->jsonResponse(['status'=>false,'msg'=>'ID inválido'], 400); }
        $data = $this->model->selectModulo($id);
        if (empty($data)) { $this->jsonResponse(['status'=>false,'msg'=>'Módulo no encontrado'], 404); }
        $this->jsonResponse(['status'=>true,'data'=>$data]);
    }

    public function getSelectModulos(): void
    {
        $this->requirePermiso('r');
        $arrData = $this->model->selectModulos(true);
        $html = '<option value="">-- Sin padre (raíz) --</option>';
        foreach ($arrData as $m) {
            $html .= '<option value="' . (int)$m['idmodulo'] . '">' . htmlspecialchars($m['titulo'], ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars($m['ruta'], ENT_QUOTES, 'UTF-8') . ')</option>';
        }
        echo $html; exit;
    }

    /* ====================================================================
     * AJAX - ESCRITURA
     * ================================================================== */

    public function setModulo(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status'=>false,'msg'=>'Método no permitido'], 405);
        }
        $this->requireCsrf();

        $idModulo = (int)($_POST['idModulo'] ?? 0);
        $this->requirePermiso($idModulo === 0 ? 'w' : 'u');

        $tipo = strtolower(trim((string)($_POST['tipo'] ?? 'modulo')));
        if (!in_array($tipo, ['grupo','modulo'], true)) { $tipo = 'modulo'; }

        // Para grupos, ruta no es obligatoria (será #)
        $camposReq = $tipo === 'grupo' ? ['txtTitulo'] : ['txtTitulo','txtRuta'];
        foreach ($camposReq as $campo) {
            if (!isset($_POST[$campo]) || trim((string)$_POST[$campo]) === '') {
                $this->jsonResponse(['status'=>false,'msg'=> $tipo==='grupo' ? 'Complete el título del grupo' : 'Complete título y ruta obligatorios'], 400);
            }
        }

        $data = [
            'titulo'      => strClean($_POST['txtTitulo']),
            'descripcion' => strClean($_POST['txtDescripcion'] ?? ''),
            'ruta'        => $tipo === 'grupo' ? '#' : strtolower(strClean($_POST['txtRuta'])),
            'icono'       => strClean($_POST['txtIcono'] ?? 'fa-cube'),
            'orden'       => (int)($_POST['txtOrden'] ?? 0),
            'parent_id'   => !empty($_POST['listParent']) ? (int)$_POST['listParent'] : null,
            'implemented' => !empty($_POST['chkImplemented']) ? 1 : 0,
            'tipo'        => $tipo,
            'status'      => (int)($_POST['listStatus'] ?? 1),
        ];
        if (!in_array($data['status'], [0,1], true)) {
            $this->jsonResponse(['status'=>false,'msg'=>'Estado no válido'], 400);
        }
        // Validación de formato ruta e icono (para tipo modulo; grupo usa #)
        if ($data['tipo'] === 'modulo') {
            if (!preg_match('#^/[a-z0-9_\-/]+$#', $data['ruta'])) {
                $this->jsonResponse(['status'=>false,'msg'=>'Ruta no válida. Use minúsculas, números, guiones y debe iniciar con / (ej: /inventario)'], 400);
            }
            if ($data['ruta'] === '//' || strpos($data['ruta'], '//') !== false) {
                $this->jsonResponse(['status'=>false,'msg'=>'Ruta no puede contener //'], 400);
            }
        }
        if (!preg_match('/^fa-[a-z0-9\-]+$/', $data['icono'])) {
            $this->jsonResponse(['status'=>false,'msg'=>'Icono no válido. Use formato fa-xxx (ej: fa-cube, fa-puzzle-piece)'], 400);
        }
        if ($data['orden'] < 0 || $data['orden'] > 999) {
            $this->jsonResponse(['status'=>false,'msg'=>'Orden debe estar entre 0 y 999'], 400);
        }
        // Evitar ciclo: un módulo no puede ser padre de sí mismo
        if (!empty($data['parent_id']) && (int)$data['parent_id'] === $idModulo) {
            $this->jsonResponse(['status'=>false,'msg'=>'Un módulo no puede ser padre de sí mismo'], 400);
        }

        try {
            $result = ($idModulo === 0)
                ? $this->model->insertModulo($data)
                : $this->model->updateModulo($idModulo, $data);

            switch ($result['status'] ?? RESPONSE_ERROR) {
                case RESPONSE_SUCCESS:
                    log_message('Módulo guardado', 'info', ['id'=>$idModulo ?: (int)($result['data']['id'] ?? 0)]);
                    $this->jsonResponse(['status'=>true,'msg'=> $idModulo===0 ? 'Módulo creado correctamente.' : 'Módulo actualizado correctamente.']);
                    break;
                case RESPONSE_EXISTS:
                    $this->jsonResponse(['status'=>false,'msg'=>$result['message'] ?? 'Ya existe un módulo con ese título/ruta']);
                    break;
                case RESPONSE_NOT_FOUND:
                    $this->jsonResponse(['status'=>false,'msg'=>'Módulo no encontrado'], 404);
                    break;
                default:
                    $extra = isset($result['errors']) ? ' Revise: '.implode(', ', array_keys($result['errors'])).'.' : '';
                    error_log("[Modulos] setModulo fallo: " . ($result['message'] ?? '?'));
                    $this->jsonResponse(['status'=>false,'msg'=>'No fue posible guardar.'.$extra], 400);
            }
        } catch (Throwable $e) {
            error_log("[Modulos] setModulo EXC: " . $e->getMessage());
            $this->jsonResponse(['status'=>false,'msg'=>'Error interno del servidor'], 500);
        }
    }

    public function delModulo(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status'=>false,'msg'=>'Método no permitido'], 405);
        }
        // Solo super admin puede borrar módulos completos (doble confirmación en JS)
        if ((int)($_SESSION['userData']['idrol'] ?? 0) !== 1) {
            $this->jsonResponse(['status'=>false,'msg'=>'Solo el super administrador puede eliminar módulos'], 403);
        }
        $this->requirePermiso('d');
        $this->requireCsrf();

        // Doble confirmación: el JS envía confirm2 = titulo del módulo escrito por el usuario
        $confirm1 = trim((string)($_POST['confirm1'] ?? ''));
        $confirm2 = trim((string)($_POST['confirm2'] ?? ''));
        if ($confirm1 !== 'ELIMINAR' || $confirm2 === '') {
            $this->jsonResponse(['status'=>false,'msg'=>'Confirmación incompleta. Escriba ELIMINAR y el nombre del módulo'], 400);
        }

        $id = (int)($_POST['idModulo'] ?? 0);
        if ($id <= 0) { $this->jsonResponse(['status'=>false,'msg'=>'ID no válido'], 400); }

        // Verificar que confirm2 coincide con titulo real (evita borrado accidental)
        $mod = $this->model->selectModulo($id);
        if (empty($mod)) { $this->jsonResponse(['status'=>false,'msg'=>'Módulo no encontrado'], 404); }
        if (strtolower(trim($mod['titulo'])) !== strtolower($confirm2)) {
            $this->jsonResponse(['status'=>false,'msg'=>'El nombre escrito no coincide con el módulo (' . htmlspecialchars($mod['titulo'], ENT_QUOTES, 'UTF-8') . ')'], 400);
        }

        $fisico = !empty($_POST['fisico']) && $_POST['fisico'] === '1';
        $result = $this->model->deleteModulo($id);

        // Si es borrado físico y el lógico tuvo éxito, intentar borrar archivos y tabla
        $archivosBorrados = [];
        $tablaBorrada = false;
        if (!empty($result['success']) && $fisico) {
            $ruta = trim($mod['ruta'] ?? '');
            $segment = strtolower(ltrim($ruta, '/'));
            $segment = explode('/', $segment)[0];
            $controller = ucfirst($segment);
            $lower = strtolower($segment);
            $base = dirname(__DIR__); // APP/

            // Archivos a borrar (si existen)
            $candidatos = [
                $base . "/Controllers/{$controller}.php",
                $base . "/Models/{$controller}Model.php",
                $base . "/Views/{$controller}/{$lower}.php",
                $base . "/Views/{$controller}",
                $base . "/Assets/js/functions_{$lower}.js",
                $base . "/Views/Template/Modals/modal{$controller}.php",
                $base . "/Database/migrations/create_{$lower}_table.sql",
            ];
            foreach ($candidatos as $path) {
                if (is_file($path)) {
                    @unlink($path);
                    $archivosBorrados[] = str_replace($base . '/', '', $path);
                } elseif (is_dir($path)) {
                    $this->rrmdir($path);
                    $archivosBorrados[] = str_replace($base . '/', '', $path) . '/';
                }
            }
            // Intentar DROP TABLE si existe (nombre de tabla = lower)
            try {
                $exists = $this->model->select("SHOW TABLES LIKE '{$lower}'");
                if (!empty($exists)) {
                    $this->model->delete("DROP TABLE `{$lower}`");
                    $tablaBorrada = true;
                }
            } catch (Throwable $e) {
                error_log("[Modulos] drop table {$lower} fallo: " . $e->getMessage());
            }
        }

        if (!empty($result['success'])) {
            log_message('Módulo eliminado (doble confirmación)', 'info', ['id'=>$id, 'titulo'=>$mod['titulo'], 'fisico'=>$fisico, 'usuario'=>$_SESSION['idUser'] ?? 0]);
            $msg = 'Módulo eliminado correctamente';
            if ($fisico) {
                $msg .= ($tablaBorrada ? ' + tabla `' . $lower . '` eliminada' : '') . (count($archivosBorrados) ? ' + ' . count($archivosBorrados) . ' archivos borrados' : '');
            }
            $this->jsonResponse(['status'=>true,'msg'=>$msg, 'data'=>['archivos'=>$archivosBorrados, 'tabla'=>$tablaBorrada]]);
        }
        $this->jsonResponse(['status'=>false,'msg'=>$result['message'] ?? 'Error al eliminar'], 400);
    }

    /* ====================================================================
     * GENERADOR SCAFFOLDING (Fase 2 - piloto)
     * ================================================================== */

    public function scaffold(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status'=>false,'msg'=>'Método no permitido'], 405);
        }
        $this->requirePermiso('w');
        $this->requireCsrf();

        $nombre = strClean($_POST['txtScaffoldNombre'] ?? '');
        if ($nombre === '' || !preg_match('/^[A-Za-z][A-Za-z0-9_]{2,30}$/', $nombre)) {
            $this->jsonResponse(['status'=>false,'msg'=>'Nombre de módulo inválido. Use letras, números y guión bajo (3-30 chars, inicia con letra)'], 400);
        }

        // Normalizar: primera letra mayúscula para Controller
        $nombreCtrl = ucfirst($nombre);
        $nombreLower = strtolower($nombre);
        $ruta = '/' . $nombreLower;

        // Paso 1: fila `modulo` (identidad + permisos). Reutilizar si ya existe por ruta.
        $moduloId = 0;
        $moduloCreado = false;
        $ordenModulo = 90;
        try {
            $existente = $this->model->select("SELECT idmodulo FROM modulo WHERE ruta = ? LIMIT 1", [$ruta]);
            if (!empty($existente)) { $moduloId = (int)($existente['idmodulo'] ?? 0); }
        } catch (Throwable $e) {
            error_log("[Modulos] scaffold lookup modulo fallo: " . $e->getMessage());
        }
        if ($moduloId === 0) {
            try {
                $rowOrden = $this->model->select("SELECT COALESCE(MAX(orden), 50)+10 AS next FROM modulo WHERE status != 10");
                $ordenModulo = min(999, max(0, (int)($rowOrden['next'] ?? 90)));
            } catch (Throwable $e) { $ordenModulo = 90; }
            $resMod = $this->model->insertModulo([
                'titulo'      => $nombreCtrl,
                'descripcion' => "Módulo {$nombreCtrl} autogenerado",
                'ruta'        => $ruta,
                'icono'       => 'fa-cube',
                'orden'       => $ordenModulo,
                'parent_id'   => null,
                'implemented' => 1,
                'tipo'        => 'modulo',
                'status'      => 1,
            ]);
            $st = $resMod['status'] ?? RESPONSE_ERROR;
            if ($st === RESPONSE_SUCCESS) {
                $moduloId = (int)($resMod['data']['id'] ?? 0);
                $moduloCreado = true;
            } elseif ($st === RESPONSE_EXISTS) {
                // Carrera: otro request lo creó entre el lookup y el insert
                try {
                    $existente = $this->model->select("SELECT idmodulo, orden FROM modulo WHERE ruta = ? LIMIT 1", [$ruta]);
                    $moduloId = (int)($existente['idmodulo'] ?? 0);
                    $ordenModulo = (int)($existente['orden'] ?? $ordenModulo);
                } catch (Throwable $e) { /* sigue */ }
            } else {
                $extra = isset($resMod['errors']) ? ' Revise: '.implode(', ', array_keys($resMod['errors'])).'.' : '';
                $this->jsonResponse(['status'=>false,'msg'=>'No se pudo registrar el módulo: '.($resMod['message'] ?? 'error').$extra], 400);
            }
            if ($moduloId <= 0) {
                $this->jsonResponse(['status'=>false,'msg'=>'No se pudo registrar el módulo en BD'], 500);
            }
        } else {
            try {
                $rowMod = $this->model->select("SELECT orden FROM modulo WHERE idmodulo = ? LIMIT 1", [$moduloId]);
                $ordenModulo = (int)($rowMod['orden'] ?? $ordenModulo);
            } catch (Throwable $e) { /* conserva default */ }
        }
        // Nota: insertModulo() ya auto-crea permisos r/w/u/d para Administrador (rol 1).

        // Paso 2: generación física con ModuleScaffolder (archivos + tabla).
        // Sin require_once relativo: el Autoload (Libraries/Core/) resuelve la clase.
        try {
            $scaffolder = new ModuleScaffolder();
            $result = $scaffolder->generate($nombreCtrl, [
                'titulo' => $nombreCtrl,
                'ruta' => $ruta,
                'icono' => 'fa-cube',
                'descripcion' => "Módulo {$nombreCtrl} autogenerado"
            ]);
        } catch (Throwable $e) {
            error_log("[Modulos] scaffold generate EXC: " . $e->getMessage());
            $result = ['success'=>false, 'message'=>'Error interno al generar archivos', 'files'=>[]];
        }

        if (empty($result['success'])) {
            // Rollback: si la fila se creó en este request, revertirla + sus permisos admin
            if ($moduloCreado && $moduloId > 0) {
                try {
                    $this->model->delete("DELETE FROM permisos WHERE moduloid = ?", [$moduloId]);
                    $this->model->update("UPDATE modulo SET status = 10 WHERE idmodulo = ?", [$moduloId]);
                } catch (Throwable $e) {
                    error_log("[Modulos] scaffold rollback fallo: " . $e->getMessage());
                }
            }
            $this->jsonResponse(['status'=>false,'msg'=>$result['message'] ?? 'No se pudo generar el módulo'], 400);
        }

        // Paso 3: entrada en `menu_item` (presentación sidebar). Reutilizar si ya existe por ruta.
        $menuId = 0;
        $menuCreado = false;
        $avisoMenu = '';
        try {
            $tbl = $this->model->select("SHOW TABLES LIKE 'menu_item'");
            if (!empty($tbl)) {
                $existMenu = $this->model->select(
                    "SELECT idmenu_item FROM menu_item WHERE ruta = ? AND status != 10 LIMIT 1",
                    [$ruta]
                );
                if (!empty($existMenu)) {
                    $menuId = (int)($existMenu['idmenu_item'] ?? 0);
                } else {
                    $menuId = (int)$this->model->insert(
                        "INSERT INTO menu_item (modulo_id, parent_id, titulo, icono, ruta, orden, visible, implemented, status)
                         VALUES (?, NULL, ?, 'fa-cube', ?, ?, 1, 1, 1)",
                        [$moduloId, $nombreCtrl, $ruta, $ordenModulo]
                    );
                    $menuCreado = $menuId > 0;
                }
            }
        } catch (Throwable $e) {
            error_log("[Modulos] scaffold menu_item fallo: " . $e->getMessage());
            $avisoMenu = ' Aviso: no se pudo crear la entrada del menú; créala en Gestión Menú.';
        }
        if ($menuId <= 0 && $avisoMenu === '') {
            $avisoMenu = ' Aviso: no se pudo crear la entrada del menú; créala en Gestión Menú.';
        }

        log_message("Scaffolding generado", 'info', [
            'modulo'=>$nombreCtrl, 'modulo_id'=>$moduloId, 'modulo_creado'=>$moduloCreado,
            'archivos'=>$result['files'] ?? [], 'menu_item_id'=>$menuId
        ]);
        $msg = "Módulo {$nombreCtrl} listo: fila #{$moduloId}"
            . ($moduloCreado ? ' (nueva)' : ' (existente)')
            . ' + ' . count($result['files'] ?? []) . ' ficheros'
            . ($menuId > 0 ? ($menuCreado ? ' + entrada de menú nueva' : ' + entrada de menú existente') : '')
            . '.' . $avisoMenu
            . ' Asigna permisos en Roles y pulsa F5.';
        $this->jsonResponse([
            'status'=>true,
            'msg'=>$msg,
            'data'=>[
                'modulo_id'=>$moduloId,
                'modulo_creado'=>$moduloCreado,
                'archivos'=>$result['files'] ?? [],
                'menu_item_id'=>$menuId,
                'menu_creado'=>$menuCreado
            ]
        ]);
    }

    /* ====================================================================
     * HELPERS PRESENTACIÓN
     * ================================================================== */

    private function formatStatus($status, $implemented = 1): string
    {
        if ((int)$implemented === 0) {
            return '<span class="badge badge-secondary">No implementado</span>';
        }
        return ((int)$status === 1)
            ? '<span class="badge badge-success">Activo</span>'
            : '<span class="badge badge-danger">Inactivo</span>';
    }

    private function generateActionButtons(array $modulo): string
    {
        $btnView = $btnEdit = $btnDelete = $btnScaffold = '';
        $id = (int)$modulo['idmodulo'];
        $esAdmin = (int)($_SESSION['userData']['idrol'] ?? 0) === 1;

        if (!empty($_SESSION['permisosMod']['r'])) {
            $btnView = '<button class="btn btn-info btn-sm btnViewModulo" onClick="fntViewModulo('.$id.')" title="Ver"><i class="far fa-eye"></i></button> ';
        }
        if (!empty($_SESSION['permisosMod']['u'])) {
            $btnEdit = '<button class="btn btn-primary btn-sm btnEditModulo" onClick="fntEditModulo('.$id.')" title="Editar"><i class="fas fa-pencil-alt"></i></button> ';
        }
        // Solo módulos no base (id>6, los 1-6 son principales tipo plantilla) y solo admin
        if (!empty($_SESSION['permisosMod']['d']) && $id > 6 && $esAdmin) {
            $btnDelete = '<button class="btn btn-danger btn-sm btnDelModulo" onClick="fntDelModulo('.$id.')" title="Eliminar"><i class="far fa-trash-alt"></i></button> ';
        }
        if (!empty($_SESSION['permisosMod']['w']) && $esAdmin) {
            $btnScaffold = '<button class="btn btn-warning btn-sm btnScaffold" onClick="fntScaffold(\'' . htmlspecialchars($modulo['titulo'], ENT_QUOTES, 'UTF-8') . '\')" title="Generar scaffolding"><i class="fas fa-code"></i></button>';
        }
        return '<div class="text-center">'.$btnView.$btnEdit.$btnDelete.$btnScaffold.'</div>';
    }

    private function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) { return; }
        $items = array_diff(scandir($dir), ['.','..']);
        foreach ($items as $item) {
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->rrmdir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
