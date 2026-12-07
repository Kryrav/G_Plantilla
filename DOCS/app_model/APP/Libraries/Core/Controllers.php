<?php
// ============================================================================
// Controllers.php - Clase Base de Controladores (Core del Sistema Marista)
// ============================================================================
// Todos los controladores heredan de aquí. En el constructor:
//   1. Instancia el renderizador de vistas ($this->views).
//   2. Carga automáticamente el modelo asociado por convención de nombres:
//      Controlador "Usuarios" -> busca Models/UsuariosModel.php ($this->model).
//
// Mejoras v2.0 (ver CORE_README.md sección "Changelog"):
//  - jsonResponse(): helper centralizado para respuestas AJAX.
//    Estandariza Content-Type y códigos HTTP en todo el sistema,
//    evitando que cada controlador arme su propio echo json_encode().
// ============================================================================

class Controllers
{
    /** @var Views Renderizador de vistas */
    protected Views $views;

    /** @var mixed Modelo asociado por convención (null si no existe) */
    protected $model;

    public function __construct()
    {
        $this->views = new Views();
        $this->loadModel();
    }

    /**
     * Carga el modelo por convención de nombres:
     * clase actual + sufijo "Model". Si el archivo no existe,
     * $this->model queda en null (controladores sin modelo son válidos).
     */
    public function loadModel(): void
    {
        //Home.php -> Models/HomeModel.php
        $model = get_class($this) . "Model";
        $routClass = "Models/" . $model . ".php";

        if (file_exists($routClass)) {
            require_once($routClass);
            $this->model = new $model();
        }
    }

    /**
     * Guard estándar de autenticación (Fase D1 de DOC_TEMPLATES_ADMIN).
     *
     * Corrige el bug transversal G1: varios controladores enviaban el header
     * Location pero CONTINUABAN ejecutando (sin exit), renderizando páginas
     * completas para sesiones muertas. Aquí el corte es obligatorio.
     */
    protected function requireLogin(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['login'])) {
            header('Location: ' . base_url() . '/login');
            exit;
        }
    }

    /**
     * Envía una respuesta JSON estandarizada para peticiones AJAX/fetch.
     *
     * Uso en controladores:
     *   $this->jsonResponse(['status' => 'success', 'message' => 'Guardado']);
     *   $this->jsonResponse(['status' => 'error'], 400);
     *
     * @param array $data     Payload a codificar
     * @param int   $httpCode Código HTTP (200 OK, 400 Bad Request, etc.)
     */
    protected function jsonResponse(array $data, int $httpCode = 200): void
    {
        // Limpiar cualquier salida previa (warnings, BOM, espacios) que rompería JSON.parse()
        // Causa típica de "Error en la comunicación" aunque el UPDATE sí persistió.
        if (ob_get_length()) {
            ob_clean();
        }
        // Si headers ya se enviaron por output previo, no podemos re-enviarlos — log para diagnóstico
        if (headers_sent($file, $line)) {
            error_log("[Controllers] jsonResponse headers ya enviados en $file:$line - posible whitespace/BOM previo");
        }
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            error_log("[Controllers] json_encode fallo: " . json_last_error_msg());
            $json = json_encode(['status'=>false,'msg'=>'Error interno al generar respuesta'], JSON_UNESCAPED_UNICODE);
        }
        echo $json;
        exit;
    }

    /**
     * Valida permiso sobre el módulo actual (cargado en $_SESSION['permisosMod']
     * por getPermisos() en el constructor del controlador).
     *
     * @param string $key 'r'|'w'|'u'|'d'
     */
    protected function requirePermiso(string $key): void
    {
        if ((int) ($_SESSION['userData']['idrol'] ?? 0) === 1) {
            return;
        }
        if (empty($_SESSION['permisosMod'][$key])) {
            $this->jsonResponse(['status' => false, 'msg' => 'No tiene permisos para esta acción'], 403);
        }
    }

    /**
     * Valida token CSRF contra la sesión.
     */
    protected function requireCsrf(): void
    {
        $submitted = $_POST['csrf'] ?? '';
        $stored = $_SESSION['csrf_token'] ?? '';
        if ($stored === '' || !is_string($submitted) || !hash_equals($stored, $submitted)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Token de seguridad inválido. Recargue la página.'], 403);
        }
    }

    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->jsonResponse(['status'=>false,'msg'=>'Método no permitido','definitiva'=>true], 405);
        }
    }
}
