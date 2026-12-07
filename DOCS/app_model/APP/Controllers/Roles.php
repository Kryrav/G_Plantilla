<?php 
/**
 * Roles.php - Controlador del módulo de roles (v2.1 — Fase 1)
 * Sistema de Gestión Escolar Marista SS.CC.
 *
 * Seguridad Fase 1 (hallazgos S3/S5/S4 de DOC_MODULO_ROLES_PERMISOS.md):
 *   v1 validaba login solo en index() y mostraba/ocultaba botones según
 *   permisos, pero los endpoints AJAX NO verificaban el permiso por acción:
 *   un usuario con solo 'r' podía crear/editar/eliminar vía HTTP directo.
 *
 *   Ahora cada acción exige su permiso:
 *     getRoles / getRol / getSelectRoles → r
 *     setRol                             → w (crear) | u (editar)
 *     delRol                             → d
 *   Sin sesión → 401 · sin permiso → 403 (JSON, consumidores AJAX).
 *
 *   • CSRF obligatorio en setRol/delRol (piloto Fase 1).
 *   • exit añadido tras redirects (v1 continuaba ejecutando la acción).
 *   • Guards ?? en entradas POST (evita warnings PHP 8 que corrompen JSON).
 */

class Roles extends Controllers
{
    public function __construct()
    {
        parent::__construct();

        // Permiso independiente para Roles (antes compartido con Usuarios MOD 2)
        $this->requireLogin();
        getPermisos(MenuMap::MOD_ROLES);
    }

    public function index()
    {
        if (empty($_SESSION['permisosMod']['r']) && (int)($_SESSION['userData']['idrol'] ?? 0) !== 1) {
            header("Location:" . base_url() . '/dashboard');
            exit;
        }

        // Garantiza token CSRF para los formularios/modales de esta página
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = token();
        }

        // Tarjetas resumen de la vista (misma consulta filtrada por sesión)
        $todosLosRoles = $this->model->selectRoles();
        $activos = 0;
        foreach ($todosLosRoles as $r) {
            if ((int) $r['status'] === 1) { $activos++; }
        }
        $data['rol_stats'] = [
            'total'     => count($todosLosRoles),
            'activos'   => $activos,
            'inactivos' => count($todosLosRoles) - $activos,
        ];

        $data['page_id']           = 3;
        $data['page_tag']          = "Roles Usuario";
        $data['page_name']         = "rol_usuario";
        $data['page_title']        = "Roles Usuario <small> Gestión Escolar</small>";
        $data['page_functions_js'] = "functions_roles.js";
        // Header estandarizado
        $esSuperadmin = (int)($_SESSION['userData']['idrol'] ?? 0) === 1;
        $puedeCrear = $esSuperadmin || !empty($_SESSION['permisosMod']['w']);
        $data['header'] = [
            'icon' => 'fa-user-tag',
            'title' => 'Roles de Usuario',
            'sub' => 'Administra los roles del sistema y sus permisos por módulo',
            'actions' => $puedeCrear ? '<button class="btn btn-primary ml-3 align-self-center" type="button" onclick="openModal();" title="Crear nuevo rol"><i class="fas fa-plus-circle mr-1"></i> Nuevo</button>' : ''
        ];

        $this->views->getView($this, "roles", $data);
    }

    /* ====================================================================
     * ACCIONES AJAX
     * ================================================================== */

    /** GET — Dataset para DataTables (badges y botones según permisos). */
    public function getRoles(): void
    {
        $this->requirePermiso('r');

        $puedeEditar    = !empty($_SESSION['permisosMod']['u']);
        $puedeEliminar  = !empty($_SESSION['permisosMod']['d']);
        $esSuperadmin   = (int) ($_SESSION['userData']['idrol'] ?? 0) === 1;

        $arrData = $this->model->selectRoles();

        foreach ($arrData as $i => $rol) {
            $idrol = (int) $rol['idrol'];

            // Badge de estado para TODAS las filas (incluido el rol Sistema):
            // debe ejecutarse ANTES de cualquier continue o quedará el número
            // crudo de BD renderizado en la columna Estado.
            $arrData[$i]['status'] = ((int) $rol['status'] === 1)
                ? '<span class="badge badge-success">Activo</span>'
                : '<span class="badge badge-danger">Inactivo</span>';

            // F3.1: el rol Administrador es infraestructura del sistema —
            // sin acciones de edición/eliminación; badge distintivo.
            if ($idrol === 1) {
                $arrData[$i]['nombrerol'] = htmlspecialchars($rol['nombrerol'], ENT_QUOTES, 'UTF-8')
                    . ' <span class="badge badge-info">Sistema</span>';
                $arrData[$i]['options']   = '<div class="text-center"><span class="text-muted" title="Rol protegido del sistema"><i class="fas fa-lock"></i></span></div>';

                // El superadmin sí puede inspeccionar sus permisos (solo lectura visual)
                $arrData[$i]['options'] = $esSuperadmin
                    ? '<div class="text-center"><button class="btn btn-secondary btn-sm" onClick="fntPermisos(1)" title="Ver permisos (solo lectura)"><i class="fas fa-key"></i></button></div>'
                    : '<div class="text-center"><span class="text-muted"><i class="fas fa-lock"></i></span></div>';
                continue;
            }

            $botones = '';

            if ($puedeEditar || $esSuperadmin) {
                $botones .= '<button class="btn btn-secondary btn-sm btnPermisosRol" onClick="fntPermisos(' . $idrol . ')" title="Permisos"><i class="fas fa-key"></i></button> ';
            }
            if ($puedeEditar) {
                $botones .= '<button class="btn btn-primary btn-sm btnEditRol" onClick="fntEditRol(' . $idrol . ')" title="Editar"><i class="fas fa-pencil-alt"></i></button> ';
            }
            if ($puedeEliminar) {
                // CORREGIDO T5: el '</div>' huérfano que v1 concatenaba aquí
                // generaba HTML malformado en cada fila.
                $botones .= '<button class="btn btn-danger btn-sm btnDelRol" onClick="fntDelRol(' . $idrol . ')" title="Eliminar"><i class="far fa-trash-alt"></i></button>';
            }

            $arrData[$i]['options'] = '<div class="text-center">' . trim($botones) . '</div>';
        }

        $this->jsonResponse($arrData);
    }

    /** GET — Options <select> de roles activos (usado por otros módulos). */
    public function getSelectRoles(): void
    {
        $this->requirePermiso('r'); // cierra S5: antes exponía roles sin sesión

        $arrData     = $this->model->selectRoles();
        $htmlOptions = '';

        foreach ($arrData as $rol) {
            if ((int) $rol['status'] === 1) {
                $htmlOptions .= '<option value="' . (int) $rol['idrol'] . '">' 
                              . htmlspecialchars($rol['nombrerol'], ENT_QUOTES, 'UTF-8') 
                              . '</option>';
            }
        }

        echo $htmlOptions;
        exit;
    }

    /** GET — Datos de un rol específico (para editar). */
    public function getRol(int $idrol): void
    {
        $this->requirePermiso('r');

        $intIdrol = (int) $idrol;
        if ($intIdrol <= 0) {
            $this->jsonResponse(['status' => false, 'msg' => 'Rol inválido'], 400);
        }

        $arrData = $this->model->selectRol($intIdrol);

        if (empty($arrData)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Datos no encontrados.']);
        }

        $this->jsonResponse(['status' => true, 'data' => $arrData]);
    }

    /** POST — Crea (idRol=0, requiere w) o actualiza (requiere u). */
    public function setRol(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }

        $this->requireCsrf();

        $intIdrol      = (int) ($_POST['idRol'] ?? 0);
        $strNombre     = strClean($_POST['txtNombre'] ?? '');
        $strDescripcion = strClean($_POST['txtDescripcion'] ?? '');
        $intStatus     = (int) ($_POST['listStatus'] ?? 0);

        // Autorización por operación ANTES de tocar el modelo (cierra S3):
        $this->requirePermiso($intIdrol === 0 ? 'w' : 'u');

        // Fase 2.2: convención normalizada 0/1 (el modal ahora envía 0=Inactivo;
        // la migración DB_S3_roles_permisos.sql convirtió los históricos status=2).
        if ($strNombre === '' || $strDescripcion === '' || !in_array($intStatus, [0, 1], true)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Complete nombre, descripción y estado válidos'], 400);
        }

        // El rol Administrador no se renombra/desactiva (anti auto-bloqueo U3)
        if ($intIdrol === 1) {
            $this->jsonResponse([
                'status' => false,
                'msg'    => 'El rol Administrador no puede modificarse por seguridad'
            ], 403);
        }

        if ($intIdrol === 0) {
            $request_rol = $this->model->insertRol($strNombre, $strDescripcion, $intStatus);
            $msgOk       = 'Rol guardado correctamente.';
        } else {
            $request_rol = $this->model->updateRol($intIdrol, $strNombre, $strDescripcion, $intStatus);
            $msgOk       = 'Rol actualizado correctamente.';
        }

        if ($request_rol === RESPONSE_EXISTS) {
            $this->jsonResponse([
                'status' => false,
                'msg'    => 'Ya existe un rol con ese nombre. Elija otro nombre e intente de nuevo.'
            ]);
        }

        if ($request_rol === false || $request_rol === null) {
            error_log("[Roles] Fallo BD en setRol id={$intIdrol} nombre={$strNombre}");
            $this->jsonResponse([
                'status' => false,
                'msg'    => 'No fue posible guardar. Verifique su conexión e intente nuevamente.'
            ], 500);
        }

        log_message('Rol guardado', 'info', ['id' => (int) $request_rol ?: $intIdrol, 'usuario' => $_SESSION['idUser'] ?? 0]);
        $this->jsonResponse(['status' => true, 'msg' => $msgOk]);
    }

    /** POST — Eliminación lógica (d). Rechaza roles con usuarios asociados. */
    public function delRol(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }

        $this->requirePermiso('d');
        $this->requireCsrf();

        $intIdrol = (int) ($_POST['idrol'] ?? 0);
        if ($intIdrol <= 0) {
            $this->jsonResponse(['status' => false, 'msg' => 'Rol inválido'], 400);
        }

        // El rol Administrador es la raíz del sistema: nunca se elimina (U3)
        if ($intIdrol === 1) {
            $this->jsonResponse([
                'status' => false,
                'msg'    => 'El rol Administrador no puede eliminarse'
            ], 403);
        }

        $requestDelete = $this->model->deleteRol($intIdrol);

        switch ($requestDelete) {
            case RESPONSE_SUCCESS:
                log_message('Rol eliminado', 'info', ['rol' => $intIdrol, 'usuario' => $_SESSION['idUser'] ?? 0]);
                $this->jsonResponse(['status' => true, 'msg' => 'Rol eliminado correctamente']);
                break;

            case RESPONSE_EXISTS:
                $this->jsonResponse([
                    'status' => false,
                    'msg'    => 'Este rol tiene usuarios asignados. Reasigne esos usuarios a otro rol antes de eliminarlo.'
                ]);
                break;

            default: // RESPONSE_ERROR
                error_log("[Roles] Fallo BD al eliminar rol {$intIdrol}");
                $this->jsonResponse([
                    'status' => false,
                    'msg'    => 'No fue posible eliminar. Verifique su conexión e intente nuevamente.'
                ], 500);
        }
    }
}
