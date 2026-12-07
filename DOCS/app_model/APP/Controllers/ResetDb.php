<?php
/**
 * ResetDb.php - Reset completo de BD (solo SuperAdmin - Desarrollo)
 *
 * Ejecuta APP/Database/reset_db.php vía shell_exec.
 * Protecciones:
 *  - Solo rol SuperAdmin (idrol 1 según install.sql)
 *  - Solo en entorno development (no production)
 *  - Requiere POST + CSRF
 *  - Confirmación doble: texto EXACTO + contraseña del usuario logueado
 */

class ResetDb extends Controllers
{
    public function __construct()
    {
        parent::__construct();
        session_start();
    }

    private function isSuperAdmin(): bool
    {
        if (empty($_SESSION['login']) || empty($_SESSION['userData'])) {
            return false;
        }
        $rol = $_SESSION['userData']['idrol'] ?? ($_SESSION['userData']['rolid'] ?? 0);
        $rolNombre = strtolower($_SESSION['userData']['nombrerol'] ?? ($_SESSION['userData']['rol'] ?? ''));
        // idrol 1 suele ser Administrador/SuperAdmin en este sistema
        if ((int)$rol === 1) {
            return true;
        }
        if ($rolNombre === 'administrador' || $rolNombre === 'superadmin' || $rolNombre === 'super administrador') {
            return true;
        }
        return false;
    }

    private function verifyPassword(string $pass): bool
    {
        if (empty($_SESSION['userData']['password'])) {
            return false;
        }
        $hash = $_SESSION['userData']['password'];
        // Soporta bcrypt/argon2 (password_hash) y fallback
        if (password_verify($pass, $hash)) {
            return true;
        }
        // Fallback por compatibilidad con hashes antiguos (no esperado)
        if (hash('sha256', $pass) === $hash) {
            return true;
        }
        return false;
    }

    /** Vista bajo Configuración: /resetdb */
    public function index(): void
    {
        if (!$this->isSuperAdmin()) {
            header('Location: ' . base_url() . '/dashboard');
            exit;
        }
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'production') {
            header('Location: ' . base_url() . '/dashboard');
            exit;
        }

        $data['page_tag']   = 'Reset Base de Datos';
        $data['page_title'] = 'Reset Base de Datos';
        $data['page_name']  = 'resetdb';
        $data['csrf']       = getToken();

        $this->views->getView('Configuracion', 'resetdb', $data);
    }

    /** POST /resetdb/ejecutar */
    public function ejecutar(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
            exit;
        }
        if (!$this->isSuperAdmin()) {
            echo json_encode(['ok' => false, 'msg' => 'No autorizado']);
            exit;
        }
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'production') {
            echo json_encode(['ok' => false, 'msg' => 'No permitido en producción']);
            exit;
        }

        // CSRF
        $csrfPost = $_POST['csrf'] ?? '';
        if (!validateToken($csrfPost)) {
            echo json_encode(['ok' => false, 'msg' => 'Token CSRF inválido']);
            exit;
        }

        $confirmText = trim($_POST['confirm_text'] ?? '');
        $password    = $_POST['password'] ?? '';

        if ($confirmText !== 'BORRAR_TODA_LA_BD') {
            echo json_encode(['ok' => false, 'msg' => 'Texto de confirmación incorrecto']);
            exit;
        }
        if (empty($password) || !$this->verifyPassword($password)) {
            echo json_encode(['ok' => false, 'msg' => 'Contraseña incorrecta']);
            exit;
        }

        $projectRoot = dirname(__DIR__, 2);
        $script      = $projectRoot . DIRECTORY_SEPARATOR . 'APP' . DIRECTORY_SEPARATOR . 'Database' . DIRECTORY_SEPARATOR . 'reset_db.php';

        if (!is_file($script)) {
            echo json_encode(['ok' => false, 'msg' => 'No se encontró reset_db.php']);
            exit;
        }

        // Ejecutar desde raíz del proyecto para que funcionen rutas relativas
        $cmd     = 'cd /d "' . $projectRoot . '" && php "' . $script . '" 2>&1';
        $output  = [];
        $retCode = 0;
        @exec($cmd, $output, $retCode);

        $outStr = implode("\n", $output);
        $ok     = ($retCode === 0);

        echo json_encode([
            'ok'       => $ok,
            'retcode'  => $retCode,
            'output'   => $outStr,
            'msg'      => $ok ? 'Base de datos reseteada correctamente' : 'Error al resetear la base de datos',
        ]);
        exit;
    }
}
