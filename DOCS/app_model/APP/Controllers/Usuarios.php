<?php 
/**
 * Usuarios.php - Controlador de usuarios y perfil (v2.0 módulo)
 * Sistema de Gestión Escolar Marista SS.CC.
 *
 * Correcciones principales (detalle completo en DOC_MODULO_USUARIOS.md):
 *  • 🔴 BUG FUNCIONAL: putPerfil() verificaba $result['success'] pero
 *    Persona::updatePersona devuelve 'status' → EL PERFIL NUNCA GUARDABA.
 *  • CSRF en TODAS las escrituras (setUsuario/delUsuario/putPerfil/putDFical).
 *  • Guards JSON 401/403 consistentes (antes morían en silencio con die()).
 *  • Nunca se filtra $e->getMessage() al cliente (solo log).
 *  • putDFical guarda REALMENTE (tabla datos_fiscales verificada).
 *  • getPensiones delega a PensionesModel::selectPensionesEstudiantes
 *    (antes llamaba a la clase inexistente PensionModel = fatal).
 *  · variablesSession() restringido al superadministrador.
 */

class Usuarios extends Controllers {

    public function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        getPermisos(MenuMap::MOD_USUARIOS);
    }

    public function index()
    {
        $this->requirePermiso('r');

        // Stats sin cargar 20k filas: 3 COUNT(*) en una sola query (fix escalabilidad)
        $isSuperAdmin = ((int)($_SESSION['idUser'] ?? 0) === 1);
        // Si el método no existe (instalación vieja sin migración Persona), fallback al conteo PHP
        if (method_exists($this->model, 'getPersonaStats')) {
            $data['usu_stats'] = $this->model->getPersonaStats($isSuperAdmin);
        } else {
            $todos = $this->model->selectPersonas(true);
            $activos = 0;
            foreach ($todos as $u) { if ((int)$u['status'] === 1) { $activos++; } }
            $data['usu_stats'] = [
                'total'     => count($todos),
                'activos'   => $activos,
                'inactivos' => count($todos) - $activos,
            ];
        }

        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = token(); }

        $data['page_tag']          = "Usuarios";
        $data['page_title']        = "Usuarios";
        $data['page_name']         = "usuarios";
        $data['page_functions_js'] = "functions_usuarios.js";
        // Header estandarizado via partial (controlador define, vista solo incluye)
        $esSuperadmin = (int)($_SESSION['userData']['idrol'] ?? 0) === 1;
        $puedeCrearHeader = $esSuperadmin || !empty($_SESSION['permisosMod']['w']);
        $data['header'] = [
            'icon' => 'fa-users',
            'title' => 'Usuarios',
            'sub' => 'Gestión de cuentas y accesos del sistema',
            'actions' => $puedeCrearHeader ? '<button class="btn btn-primary ml-3 align-self-center" type="button" onclick="openModal();" title="Crear nuevo usuario"><i class="fas fa-plus-circle mr-1"></i> Nuevo</button>' : ''
        ];

        $this->views->getView($this, "usuarios", $data);
    }

    public function perfil()
    {
        $data['page_tag']          = "Mi Perfil";
        $data['page_title']        = "Mi Perfil";
        $data['page_name']         = "perfil";
        $data['page_functions_js'] = "functions_usuarios.js";

        // Datos fiscales precargados (pestaña Configuración funcional)
        $data['fiscal']            = $this->model->getDataFiscal((int)$_SESSION['idUser']);
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = token(); }

        $this->views->getView($this, "perfil", $data);
    }

    /* ====================================================================
     * CRUD USUARIOS (AJAX)
     * ================================================================== */

    public function setUsuario(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requireCsrf();

        // txtUserAcces es opcional (modal: "Dejar vacío para usar el email")
        $camposRequeridos = ['txtCi','txtNombre','txtApellido','txtCel','txtEmail',
                             'listRolid','listStatus','txtDireccion','txtSexo'];
        foreach ($camposRequeridos as $campo) {
            // empty("0") == true en PHP -> rechazaría Inactivo (0). Usar trim==="".
            if (!isset($_POST[$campo]) || trim((string)$_POST[$campo]) === '') {
                $this->jsonResponse(['status' => false, 'msg' => 'Complete todos los campos obligatorios'], 400);
            }
        }

        $idUsuario = (int)($_POST['idUsuario'] ?? 0);
        $this->requirePermiso($idUsuario === 0 ? 'w' : 'u');

        // Normalizar status: histórico 3=Inactivo -> 0 (deleteById pone 0; convención DB_S3)
        $rawStatus = (int)$_POST['listStatus'];
        if ($rawStatus === 3) { $rawStatus = 0; }
        if (!in_array($rawStatus, [0,1,2], true)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Estado no válido. Use Activo/Pendiente/Inactivo'], 400);
        }

        // Usuario opcional: si viene vacío, usar el email (coherente con placeholder del modal)
        $usuarioRaw = trim((string)($_POST['txtUserAcces'] ?? ''));
        if ($usuarioRaw === '') {
            $usuarioRaw = (string)$_POST['txtEmail'];
        }

        $data = [
            'ci'           => strClean($_POST['txtCi']),
            'nombre'       => ucwords(strtolower(strClean($_POST['txtNombre']))),
            'apellido'     => ucwords(strtolower(strClean($_POST['txtApellido']))),
            'sexo'         => strtoupper(substr(strClean($_POST['txtSexo']), 0, 1)),
            'direccion_dom'=> strClean($_POST['txtDireccion']),
            'cel'          => strClean($_POST['txtCel']),
            'email'        => strtolower(strClean($_POST['txtEmail'])),
            'usuario'      => strtolower(strClean($usuarioRaw)),
            'id_rol'       => (int)$_POST['listRolid'],
            'status'       => $rawStatus,
        ];

        // Validación: el rol debe existir en la tabla rol
        $rolExiste = $this->model->select("SELECT 1 FROM rol WHERE idrol = ?", [$data['id_rol']]);
        if (!$rolExiste) {
            $this->jsonResponse(['status' => false, 'msg' => 'El rol seleccionado no existe'], 400);
        }

        // Validación de rol asignable: no puedes crear/editar usuarios con más privilegios que tú.
        // Solo superadmin (rol 1) puede asignar rol 1. Los demás solo roles con id >= su propio rol.
        $miRol = (int)($_SESSION['userData']['idrol'] ?? 0);
        $rolObjetivo = (int)$data['id_rol'];
        if ($rolObjetivo < $miRol || ($rolObjetivo === 1 && $miRol !== 1)) {
            $this->jsonResponse(['status' => false, 'msg' => 'No puede asignar ese rol'], 403);
        }

        // Contraseña: explícita o CI por defecto SOLO en creación
        if (!empty($_POST['txtPassword'])) {
            $data['password'] = (string)$_POST['txtPassword'];
        } elseif ($idUsuario === 0) {
            $data['password'] = (string)$_POST['txtCi'];
        }

        try {
            // Protección adicional: solo el superadmin toca al administrador raíz
            if ($idUsuario === 1 && (int)($_SESSION['userData']['idrol'] ?? 0) !== 1) {
                $this->jsonResponse(['status' => false, 'msg' => 'El administrador principal no puede modificarse'], 403);
            }

            $result   = ($idUsuario === 0)
                ? $this->model->insertPersona($data)
                : $this->model->updatePersona($idUsuario, $data);

            switch ($result['status'] ?? RESPONSE_ERROR) {
                case RESPONSE_SUCCESS:
                    log_message('Usuario guardado', 'info', ['id' => $idUsuario ?: (int)($result['data']['id'] ?? 0)]);
                    $this->jsonResponse(['status' => true,
                        'msg' => $idUsuario === 0 ? 'Usuario creado correctamente.' : 'Usuario actualizado correctamente.']);
                    break;

                case RESPONSE_EXISTS:
                    $campos = isset($result['duplicados']) ? implode(', ', $result['duplicados']) : 'CI, email o usuario';
                    $this->jsonResponse(['status' => false, 'msg' => "Ya existe un registro con ese(s) $campos. Verifique e intente de nuevo."]);
                    break;

                case RESPONSE_NOT_FOUND:
                    $this->jsonResponse(['status' => false, 'msg' => 'El usuario no existe.'], 404);
                    break;

                default: // RESPONSE_ERROR (+validaciones)
                    $extra = isset($result['errors'])
                        ? ' Revise: ' . implode(', ', array_keys($result['errors'])) . '.'
                        : '';
                    error_log("[Usuarios] setUsuario fallo: " . ($result['message'] ?? '?'));
                    $this->jsonResponse(['status' => false,
                        'msg' => 'No fue posible guardar los datos.' . $extra], 400);
            }

        } catch (Throwable $e) {
            error_log("[Usuarios] setUsuario EXC: " . $e->getMessage());
            $this->jsonResponse(['status' => false, 'msg' => 'Error interno del servidor.'], 500);
        }
    }

    public function getUsuarios(): void
    {
        $this->requirePermiso('r');

        // ServerSide DataTables (20k+): si llega draw/start/length, paginar en BD, no traer todo
        $isSuperAdmin = ((int)($_SESSION['idUser'] ?? 0) === 1);

        if (isset($_POST['draw'])) {
            $draw   = (int)($_POST['draw'] ?? 0);
            $start  = max(0, (int)($_POST['start'] ?? 0));
            $length = (int)($_POST['length'] ?? 10);
            if ($length <= 0 || $length > 100) { $length = 10; }
            if ($length === -1) { $length = 10; } // DataTables "Todos" -> cap 100

            $search = trim((string)($_POST['search']['value'] ?? ''));
            // Sanitizar búsqueda: strClean hace htmlspecialchars que rompería LIKE; solo trim + substr
            $search = substr($search, 0, 80);

            $orderIdx = (int)($_POST['order'][0]['column'] ?? 0);
            $orderDir = strtolower((string)($_POST['order'][0]['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
            $columns = ['p.ci','p.nombre','p.apellido','p.email','p.cel','r.nombrerol','p.status'];
            $orderCol = $columns[$orderIdx] ?? 'p.id_persona';

            // Fallback si el modelo viejo no tiene paginación (compatibilidad sin migración)
            if (!method_exists($this->model, 'selectPersonasPaginated')) {
                $esAdminLegacy = $isSuperAdmin;
                $all = $this->model->selectPersonas($esAdminLegacy);
                // Filtrado cliente fallback (no óptimo, pero no rompe)
                if ($search !== '') {
                    $s = mb_strtolower($search);
                    $all = array_filter($all, function($r) use ($s){
                        return mb_strpos(mb_strtolower($r['ci'].$r['nombre'].$r['apellido'].$r['email'].$r['cel'].$r['nombrerol']), $s) !== false;
                    });
                    $all = array_values($all);
                }
                $recordsTotal = $this->model->selectPersonas($isSuperAdmin) ? count($this->model->selectPersonas($isSuperAdmin)) : count($all);
                $recordsFiltered = count($all);
                $slice = array_slice($all, $start, $length);
                foreach ($slice as $i => $u) {
                    $slice[$i]['status']  = $this->formatStatus($u['status']);
                    $slice[$i]['options'] = $this->generateActionButtons($u);
                }
                $this->jsonResponse([
                    'draw' => $draw,
                    'recordsTotal' => $recordsTotal,
                    'recordsFiltered' => $recordsFiltered,
                    'data' => $slice
                ]);
            }

            $recordsTotal    = $this->model->countPersonas($isSuperAdmin, '');
            $recordsFiltered = $search === '' ? $recordsTotal : $this->model->countPersonas($isSuperAdmin, $search);
            $rows = $this->model->selectPersonasPaginated($isSuperAdmin, $start, $length, $search, $orderCol, $orderDir);

            foreach ($rows as $i => $usuario) {
                $rows[$i]['status']  = $this->formatStatus($usuario['status']);
                $rows[$i]['options'] = $this->generateActionButtons($usuario);
            }

            $this->jsonResponse([
                'draw' => $draw,
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $rows
            ]);
        }

        // Fallback legacy GET (sin draw): compatibilidad con llamadas directas
        $esAdmin = $isSuperAdmin;
        $arrData = $this->model->selectPersonas($esAdmin);

        foreach ($arrData as $i => $usuario) {
            $arrData[$i]['status']  = $this->formatStatus($usuario['status']);
            $arrData[$i]['options'] = $this->generateActionButtons($usuario);
        }

        $this->jsonResponse($arrData);
    }

    public function getUsuario($idpersona): void
    {
        $this->requirePermiso('r');

        $idusuario = (int)$idpersona;
        if ($idusuario <= 0) {
            $this->jsonResponse(['status' => false, 'msg' => 'Identificador inválido'], 400);
        }

        $arrData = $this->model->selectPersona($idusuario);

        if (empty($arrData)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Datos no encontrados.'], 404);
        }

        unset($arrData['password']); // jamás exponer hash

        $this->jsonResponse(['status' => true, 'data' => $arrData]);
    }

    public function delUsuario(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requirePermiso('d');
        $this->requireCsrf();

        $intIdpersona = (int)($_POST['idUsuario'] ?? 0);
        if ($intIdpersona <= 0) {
            $this->jsonResponse(['status' => false, 'msg' => 'ID de usuario no válido'], 400);
        }

        if ($intIdpersona === (int)$_SESSION['idUser']) {
            $this->jsonResponse(['status' => false, 'msg' => 'No puede eliminar su propio usuario.']);
        }

        $result = $this->model->deleteUsuario($intIdpersona);

        if (!empty($result['success'])) {
            log_message('Usuario eliminado', 'info', ['id' => $intIdpersona]);
            $this->jsonResponse(['status' => true, 'msg' => 'Usuario eliminado correctamente']);
        }

        $this->jsonResponse(['status' => false, 'msg' => $result['message'] ?? 'Error al eliminar el usuario'], 400);
    }

    /* ====================================================================
     * PERFIL DEL USUARIO LOGUEADO
     * ================================================================== */

    public function putPerfil(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requireCsrf();

        foreach (['txtIdentificacion','txtNombre','txtApellido','txtTelefono'] as $campo) {
            if (empty($_POST[$campo])) {
                $this->jsonResponse(['status' => false, 'msg' => 'Complete todos los campos obligatorios'], 400);
            }
        }

        $idUsuario = (int)$_SESSION['idUser'];
        $actual    = $this->model->selectPersona($idUsuario);

        if (empty($actual)) {
            session_destroy();
            $this->jsonResponse(['status' => false, 'msg' => 'Sesión inválida. Inicie sesión nuevamente'], 401);
        }

        $data = [
            'ci'            => strClean($_POST['txtIdentificacion']),
            'nombre'        => ucwords(strtolower(strClean($_POST['txtNombre']))),
            'apellido'      => ucwords(strtolower(strClean($_POST['txtApellido']))),
            'cel'           => strClean($_POST['txtTelefono']),
            // Campos que el perfil NO edita: conservar actuales
            'sexo'          => $actual['sexo'],
            'direccion_dom' => $actual['direccion_dom'],
            'email'         => $actual['email'],
            'usuario'       => $actual['usuario'],
            'id_rol'        => $actual['idrol'],
            'status'        => $actual['status'],
        ];

        if (!empty($_POST['txtPassword'])) {
            if (strlen($_POST['txtPassword']) < 6) {
                $this->jsonResponse(['status' => false, 'msg' => 'La contraseña debe tener al menos 6 caracteres'], 400);
            }
            $data['password'] = (string)$_POST['txtPassword']; // el modelo hashea
        }

        // ✅ FIX BUG HISTÓRICO: updatePersona devuelve 'status' (no 'success')
        $result = $this->model->updatePersona($idUsuario, $data);

        if (($result['status'] ?? '') !== RESPONSE_SUCCESS) {
            $msg = (($result['status'] ?? '') === RESPONSE_EXISTS)
                ? 'El C.I. ya pertenece a otra persona.'
                : 'No fue posible actualizar sus datos.';
            error_log("[Usuarios] putPerfil fallo: " . ($result['message'] ?? '?'));
            $this->jsonResponse(['status' => false, 'msg' => $msg], 400);
        }

        // Refrescar sesión con datos frescos
        $fresh = sessionUser($idUsuario);
        if (is_array($fresh)) { $_SESSION['userData'] = $fresh; }

        $this->jsonResponse(['status' => true, 'msg' => 'Datos actualizados correctamente.']);
    }

    /** Guarda datos fiscales REALES del usuario logueado. */
    public function putDFical(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requireCsrf();

        if (empty($_POST['txtNit']) || empty($_POST['txtNombreFiscal']) || empty($_POST['txtDirFiscal'])) {
            $this->jsonResponse(['status' => false, 'msg' => 'Complete todos los campos fiscales'], 400);
        }

        $result = $this->model->saveDataFiscal(
            (int)$_SESSION['idUser'],
            strClean($_POST['txtNit']),
            strClean($_POST['txtNombreFiscal']),
            strClean($_POST['txtDirFiscal'])
        );

        if (($result['status'] ?? '') === RESPONSE_SUCCESS) {
            $this->jsonResponse(['status' => true, 'msg' => 'Datos fiscales guardados correctamente.']);
        }

        $this->jsonResponse(['status' => false, 'msg' => $result['message'] ?? 'No fue posible guardar.'], 400);
    }

    /**
     * Pensiones por C.I. (pestaña del perfil estudiantil).
     * Delega al modelo REAL de pensiones (v2 usaba clase inexistente).
     */
    public function getPensiones(): void
    {
        $this->requirePermiso('r');

        $ciEstudiante = strClean($_POST['txtCiEstudiante'] ?? '');
        if ($ciEstudiante === '') {
            $this->jsonResponse(['status' => false, 'msg' => 'Datos no recibidos'], 400);
        }

        try {
            $pensionModel = new PensionesModel();
            $arrData = $pensionModel->selectPensionesEstudiantes($ciEstudiante);

            if (!is_array($arrData) || empty($arrData)) {
                $this->jsonResponse(['status' => false, 'msg' => 'No se encontraron datos del estudiante']);
            }

            $filas = '';
            foreach ($arrData as $pension) {
                $pension['estado_pago'] = ((int)$pension['estado_pago'] === 1)
                    ? '<span class="badge badge-success m-1 px-3">Pagado</span>'
                    : '<span class="badge badge-danger m-1 px-3">Pendiente</span>';

                $filas .= '<tr>
                    <td>' . htmlspecialchars((string)($pension['matricula'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars((string)($pension['gestion_academica'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars((string)($pension['curso'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars((string)($pension['mes_pago'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars((string)($pension['monto_a_pagar'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . $pension['estado_pago'] . '</td>
                </tr>';
            }

            $this->jsonResponse([
                'status' => true,
                'msg'    => 'Datos encontrados',
                'ci'     => $arrData[0]['ci_estudiante'] ?? '',
                'nombre' => $arrData[0]['nombre_completo'] ?? '',
                'tabla'  => $filas,
            ]);

        } catch (Throwable $e) {
            error_log("[Usuarios] getPensiones: " . $e->getMessage());
            $this->jsonResponse(['status' => false, 'msg' => 'Error al consultar pensiones'], 500);
        }
    }

    /* ====================================================================
     * HELPERS DE PRESENTACIÓN
     * ================================================================== */

     private function formatStatus($status): string
    {
        // 0 e histórico 3 son Inactivo (deleteById pone 0; el modal viejo enviaba 3)
        return match ((int)$status) {
            1       => '<span class="badge badge-success">Activo</span>',
            2       => '<span class="badge badge-warning">Pendiente</span>',
            0, 3    => '<span class="badge badge-danger">Inactivo</span>',
            default => '<span class="badge badge-danger">Inactivo</span>',
        };
    }

    private function esSuperadminFila(array $usuario): bool
    {
        return (int)($_SESSION['userData']['idrol'] ?? 0) === 1;
    }

    private function generateActionButtons(array $usuario): string
    {
        $btnView = $btnEdit = $btnDelete = '';
        $id      = (int)$usuario['id_persona'];

        if (!empty($_SESSION['permisosMod']['r'])) {
            $btnView = '<button class="btn btn-info btn-sm btnViewUsuario" onClick="fntViewUsuario(' . $id . ')" title="Ver usuario"><i class="far fa-eye"></i></button> ';
        }

        // Regla simple v2: el rol Administrador (idrol=1) gestiona; nadie edita
        // al admin raíz salvo él mismo (coherente con el resto del sistema).
        $soyAdminRol = (int)($_SESSION['userData']['idrol'] ?? 0) === 1;
        $filaEsAdminRaiz = ((int)($usuario['id_persona']) === 1);

        if (!empty($_SESSION['permisosMod']['u']) && ($soyAdminRol && !$filaEsAdminRaiz || (int)$_SESSION['idUser'] === 1 && !$filaEsAdminRaiz)) {
            $btnEdit = '<button class="btn btn-primary btn-sm btnEditUsuario" onClick="fntEditUsuario(this,' . $id . ')" title="Editar usuario"><i class="fas fa-pencil-alt"></i></button> ';
        }

        if (!empty($_SESSION['permisosMod']['d']) && $soyAdminRol && !$filaEsAdminRaiz && $id !== (int)$_SESSION['idUser']) {
            $btnDelete = '<button class="btn btn-danger btn-sm btnDelUsuario" onClick="fntDelUsuario(' . $id . ')" title="Eliminar usuario"><i class="far fa-trash-alt"></i></button>';
        }

        return '<div class="text-center">' . $btnView . $btnEdit . $btnDelete . '</div>';
    }

    /** Debug SOLO para superadmin en desarrollo (antes: cualquier logueado). */
    public function variablesSession(): void
    {
        if ((int)($_SESSION['userData']['idrol'] ?? 0) === 1
            && defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
            $safe = $_SESSION;
            unset($safe['csrf_token']);          // ni tokens ni hashes expuestos
            dep($safe);
        }
    }
}
