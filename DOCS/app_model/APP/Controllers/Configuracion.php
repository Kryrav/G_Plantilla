<?php
declare(strict_types=1);

class Configuracion extends Controllers
{
    public function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        getPermisos(MenuMap::MOD_CONFIGURACION);
    }

    private function isNaraservices(): bool
    {
        $u = $_SESSION['userData'] ?? [];
        return strtolower($u['usuario'] ?? '') === 'naraservices';
    }

    public function index(): void
    {
        if (!$this->isNaraservices()) {
            header('Location: ' . base_url() . '/dashboard');
            exit;
        }
        $this->requirePermiso('r');
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = token();
        }
        $data['institucion'] = $this->model->getInstitucion();
        $data['page_tag'] = 'Configuración del Sistema';
        $data['page_title'] = 'Configuración';
        $data['page_name'] = 'configuracion';
        $data['page_functions_js'] = 'functions_configuracion.js';
        $this->views->getView($this, 'configuracion', $data);
    }

    public function getInstitucion(): void
    {
        if (!$this->isNaraservices()) {
            $this->jsonResponse(['status' => false, 'msg' => 'No autorizado'], 403);
        }
        $this->requirePermiso('r');
        $row = $this->model->getInstitucion();
        if (!$row) {
            $this->jsonResponse(['status' => false, 'msg' => 'No se encontraron datos'], 404);
        }
        $this->jsonResponse(['status' => true, 'data' => $row]);
    }

    public function setInstitucion(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        if (!$this->isNaraservices()) {
            $this->jsonResponse(['status' => false, 'msg' => 'No autorizado'], 403);
        }
        $this->requirePermiso('u');
        $this->requireCsrf();

        // === VALIDACIÓN ===
        $errores = [];
        if (empty(trim($_POST['txtNombre'] ?? ''))) {
            $errores[] = 'El nombre es obligatorio';
        }
        if (!empty($_POST['txtEmail']) && !filter_var($_POST['txtEmail'], FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El email no es válido';
        }
        if (!empty($_POST['txtMapsUrl']) && !preg_match('~^https?://~i', $_POST['txtMapsUrl'])) {
            $errores[] = 'El enlace de Maps debe empezar con http:// o https://';
        }

        if (!empty($errores)) {
            $this->jsonResponse(['status' => false, 'msg' => implode('. ', $errores)], 400);
        }

        // === RECOLECCIÓN DE DATOS ===
        $data = [
            'nombre'           => strClean($_POST['txtNombre'] ?? ''),
            'sigla'            => strClean($_POST['txtSigla'] ?? ''),
            'eslogan'          => strClean($_POST['txtEslogan'] ?? ''),
            'descripcion'      => strClean($_POST['txtDescripcion'] ?? ''),
            'mision'           => strClean($_POST['txtMision'] ?? ''),      // ✅ MISIÓN
            'vision'           => strClean($_POST['txtVision'] ?? ''),      // ✅ VISIÓN
            'direccion'        => strClean($_POST['txtDireccion'] ?? ''),
            'maps_url'         => strClean($_POST['txtMapsUrl'] ?? ''),
            'telefono'         => strClean($_POST['txtTelefono'] ?? ''),
            'email'            => strClean($_POST['txtEmail'] ?? ''),
            'sitio_web'        => strClean($_POST['txtSitioWeb'] ?? ''),
            'horario_atencion' => strClean($_POST['txtHorario'] ?? ''),
        ];

        // === GUARDAR ===
        $result = $this->model->saveInstitucion($data);

        if ($result) {
            $this->jsonResponse([
                'status' => true,
                'msg'    => 'Configuración guardada correctamente'
            ]);
        } else {
            $this->jsonResponse([
                'status' => false,
                'msg'    => 'Error al guardar la configuración'
            ], 500);
        }
    }
}