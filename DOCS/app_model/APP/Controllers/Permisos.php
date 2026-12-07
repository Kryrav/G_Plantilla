<?php 
/**
 * Permisos.php - Controlador de asignación de permisos por rol (v2.1 — Fase 1)
 * Sistema de Gestión Escolar Marista SS.CC.
 *
 * 🔒 HALLAZGO S1 CORREGIDO (el más grave del proyecto hasta la fecha):
 *   En v1 este controlador NO tenía ningún control de acceso: su constructor
 *   solo llamaba parent::__construct(). Verificado en vivo: POST
 *   /permisos/setPermisos respondía HTTP 200 SIN sesión iniciada → cualquier
 *   visitante anónimo podía reescribir los permisos de cualquier rol
 *   (escalada de privilegios no autenticada).
 *
 * Seguridad Fase 1 (ver DOC_MODULO_ROLES_PERMISOS.md §4):
 *   • Sesión + contexto de permisos del módulo Usuarios (id=2), igual que Roles.
 *   • Autorización por acción: getPermisosRol→r · setPermisos→u.
 *     Sin sesión → 401 JSON; sin permiso → 403 JSON (los consumidores son AJAX).
 *   • Verificación CSRF en toda escritura.
 */

class Permisos extends Controllers
{
    public function __construct()
    {
        parent::__construct();

        // Permisos sigue agrupado con Roles (id 3) - modal dentro de Roles
        $this->requireLogin();
getPermisos(MenuMap::MOD_ROLES);
    }

    /** Garantiza existencia del token CSRF por sesión (llamar tras login). */
    private function ensureCsrfToken(): void
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = token();
        }
    }

    public function getPermisosRol(int $idrol): void
    {
        $this->requirePermiso('r');
        $this->ensureCsrfToken(); // el modal incluye el hidden csrf

        $rolid = (int) $idrol;
        if ($rolid <= 0) {
            $this->jsonResponse(['status' => false, 'msg' => 'Rol inválido'], 400);
        }

        $arrModulos = $this->model->selectModulos();

        // Mapa seguro por moduloid generado directamente en el modelo
        // (Fase 2.4): elimina cualquier ambigüedad posicional.
        $mapaPermisos = $this->model->mapaPermisosRol($rolid);

        foreach ($arrModulos as $i => $modulo) {
            $idmod = (int) $modulo['idmodulo'];
            $arrModulos[$i]['permisos'] = $mapaPermisos[$idmod]
                ?? ['r' => 0, 'w' => 0, 'u' => 0, 'd' => 0];
        }

        $arrPermisoRol = [
            'idrol'     => $rolid,
            'nombrerol' => $this->model->getNombreRol($rolid), // título contextual del modal
            'modulos'   => $arrModulos,
        ];

        // Renderiza el modal (HTML fragment) — patrón histórico del módulo
        getModal("modalPermisos", $arrPermisoRol);
        exit;
    }

    /**
     * POST /permisos/setPermisos — Guarda la matriz de permisos de un rol.
     * Transaccional desde Fase 1 (adelanto justificado de 2.3: sin esto,
     * un fallo a mitad dejaba al rol SIN permisos y fuera del sistema).
     */
    public function setPermisos(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }

        $this->requirePermiso('u');
        $this->requireCsrf();

        $intIdrol = (int) ($_POST['idrol'] ?? 0);
        $modulos  = $_POST['modulos'] ?? [];

        if ($intIdrol <= 0 || !is_array($modulos) || $modulos === []) {
            $this->jsonResponse(['status' => false, 'msg' => 'Datos incompletos'], 400);
        }

        // El rol Administrador (1) conserva sus permisos intactos:
        // evitar auto-bloqueo total del sistema (hallazgo U3).
        if ($intIdrol === 1) {
            $this->jsonResponse([
                'status' => false,
                'msg'    => 'El rol Administrador no puede modificarse por seguridad'
            ], 403);
        }

        try {
            $this->model->beginTransaction();

            $this->model->deletePermisos($intIdrol);

            $insertadas = 0;
            foreach ($modulos as $modulo) {
                if (!is_array($modulo) || empty($modulo['idmodulo'])) {
                    continue;
                }
                $idModulo = (int) $modulo['idmodulo'];
                if ($idModulo <= 0) {
                    continue;
                }

                $ok = $this->model->insertPermisos(
                    $intIdrol,
                    $idModulo,
                    empty($modulo['r']) ? 0 : 1,
                    empty($modulo['w']) ? 0 : 1,
                    empty($modulo['u']) ? 0 : 1,
                    empty($modulo['d']) ? 0 : 1
                );

                if ($ok === false) {
                    throw new Exception("Fallo insertando permisos del módulo {$idModulo}");
                }
                $insertadas++;
            }

            if ($insertadas === 0) {
                throw new Exception('No se insertó ninguna fila de permisos');
            }

            $this->model->commit();

            log_message('Permisos actualizados', 'info', [
                'rol'      => $intIdrol,
                'modulos'  => $insertadas,
                'usuario'  => $_SESSION['idUser'] ?? 0,
            ]);

            $this->jsonResponse(['status' => true, 'msg' => 'Permisos asignados correctamente.']);

        } catch (Throwable $e) {
            $this->model->rollback();
            error_log("[Permisos] rollback para rol {$intIdrol}: " . $e->getMessage());

            $this->jsonResponse([
                'status' => false,
                'msg'    => 'No es posible asignar los permisos. Intente nuevamente.'
            ], 500);
        }
    }
}
