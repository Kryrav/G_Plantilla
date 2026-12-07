<?php

class Clientes extends Controllers
{
    public function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        getPermisos(MenuMap::MOD_VENTAS);
    }

    protected function requirePermiso(string $permission): void
    {
        if ((int) ($_SESSION['userData']['idrol'] ?? 0) === 1) {
            return;
        }
        if (empty($_SESSION['permisosMod'][$permission])) {
            $this->jsonResponse(['status' => false, 'msg' => 'Sin permiso'], 403);
        }
    }

    public function index(): void
    {
        $this->requirePermiso('r');
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = token();
        }
        $d = [
            'page_functions_js' => 'functions_clientes.js'
        ];
        $this->views->getView($this, 'clientes', $d);
    }

    public function getClientes(): void
    {
        $this->requirePermiso('r');
        $a = $this->model->all();
        foreach ($a as &$x) {
            foreach (['nombre', 'apellido', 'numero_documento', 'telefono', 'email'] as $f) {
                $x[$f] = htmlspecialchars($x[$f] ?? '', ENT_QUOTES, 'UTF-8');
            }
            $x['activo'] = $x['activo']
                ? '<span class="badge badge-success">Activo</span>'
                : '<span class="badge badge-secondary">Inactivo</span>';
            $x['options'] = '<button class="btn btn-primary btn-sm" onclick="editCliente(' . $x['id_cliente'] . ')"><i class="fa fa-pencil"></i></button> '
                . '<button class="btn btn-danger btn-sm" onclick="delCliente(' . $x['id_cliente'] . ')"><i class="fa fa-trash"></i></button>';
        }
        $this->jsonResponse($a);
    }

    public function getCliente($id): void
    {
        $this->requirePermiso('r');
        $x = $this->model->one($id);
        $this->jsonResponse($x ? ['status' => true, 'data' => $x] : ['status' => false]);
    }

    public function setCliente(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false], 405);
        }
        $idCliente = (int) ($_POST['idCliente'] ?? 0);
        $this->requirePermiso($idCliente ? 'u' : 'w');

        if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf'] ?? '')) {
            $this->jsonResponse(['status' => false, 'msg' => 'Token inválido'], 403);
        }

        $activo = (int) ($_POST['activo'] ?? 1);
        if (!in_array($activo, [0, 1], true)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Activo debe ser 0 o 1'], 400);
        }

        $d = [
            'nombre'     => strClean($_POST['nombre'] ?? ''),
            'apellido'   => strClean($_POST['apellido'] ?? '') ?: null,
            'tipo'       => $_POST['tipo'] ?? 'CI',
            'doc'        => strClean($_POST['doc'] ?? ''),
            'tel'        => strClean($_POST['tel'] ?? '') ?: null,
            'email'      => strClean($_POST['email'] ?? '') ?: null,
            'dir'        => strClean($_POST['dir'] ?? '') ?: null,
            'activo'     => $activo
        ];

        if (!$d['nombre'] || !$d['doc'] || !in_array($d['tipo'], ['CI', 'NIT', 'PASAPORTE'], true)
            || ($d['email'] && !filter_var($d['email'], FILTER_VALIDATE_EMAIL))) {
            $this->jsonResponse(['status' => false, 'msg' => 'Datos inválidos'], 400);
        }

        $x = $this->model->save($idCliente, $d);
        if ($x === RESPONSE_EXISTS) {
            $this->jsonResponse(['status' => false, 'msg' => 'Documento ya registrado']);
        }
        $r = ['status' => (bool) $x, 'msg' => 'Cliente guardado'];
        if (is_numeric($x)) {
            $r['id'] = (int) $x;
        }
        $this->jsonResponse($r);
    }

    public function delCliente(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requirePermiso('d');
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf'] ?? '')) {
            $this->jsonResponse(['status' => false, 'msg' => 'Token inválido'], 403);
        }
        $id = (int) ($_POST['idCliente'] ?? 0);
        if ($id <= 0) {
            $this->jsonResponse(['status' => false, 'msg' => 'ID inválido'], 400);
        }
        $r = $this->model->del($id);
        $this->jsonResponse(['status' => $r, 'msg' => $r ? 'Cliente eliminado' : 'No se pudo eliminar el cliente']);
    }
}