<?php
declare(strict_types=1);

class Proveedores extends Controllers
{
    public function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        getPermisos(MenuMap::MOD_ALMACENES);
    }

    public function index(): void
    {
        $this->requirePermiso('r');
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = token();
        $data['proveedor_stats'] = $this->model->getStats();
        $data['page_tag'] = 'Proveedores';
        $data['page_title'] = 'Proveedores';
        $data['page_name'] = 'proveedores';
        $data['page_functions_js'] = 'functions_proveedores.js';
        $this->views->getView($this, 'proveedores', $data);
    }

    public function getProveedores(): void
    {
        $this->requirePermiso('r');
        $isAdmin = (int) ($_SESSION['userData']['idrol'] ?? 0) === 1;
        $canEdit = $isAdmin || !empty($_SESSION['permisosMod']['u']);
        $canDelete = $isAdmin || !empty($_SESSION['permisosMod']['d']);
        $rows = $this->model->selectProveedores();
        foreach ($rows as &$row) {
            $id = (int) $row['id_proveedor'];
            foreach (['ruc', 'razon_social', 'nombre_contacto', 'telefono', 'correo'] as $field) {
                $row[$field] = htmlspecialchars((string) ($row[$field] ?? ''), ENT_QUOTES, 'UTF-8');
            }
            $row['activo'] = (int) $row['activo'] === 1 ? '<span class="badge badge-success">Activo</span>' : '<span class="badge badge-secondary">Inactivo</span>';
            $buttons = '';
            if ($canEdit) $buttons .= '<button class="btn btn-primary btn-sm" onclick="editProveedor(' . $id . ')" title="Editar"><i class="fa fa-pencil"></i></button> ';
            if ($canDelete) $buttons .= '<button class="btn btn-danger btn-sm" onclick="deleteProveedor(' . $id . ')" title="Eliminar"><i class="fa fa-trash"></i></button>';
            $row['options'] = '<div class="text-center">' . $buttons . '</div>';
        }
        unset($row);
        $this->jsonResponse($rows);
    }

    public function getProveedor(int $idProveedor): void
    {
        $this->requirePermiso('r');
        if ($idProveedor <= 0) $this->jsonResponse(['status' => false, 'msg' => 'Proveedor inválido'], 400);
        $proveedor = $this->model->selectProveedor($idProveedor);
        if (!$proveedor) $this->jsonResponse(['status' => false, 'msg' => 'Proveedor no encontrado'], 404);
        $this->jsonResponse(['status' => true, 'data' => $proveedor]);
    }

    public function setProveedor(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        $this->requireCsrf();
        $id = (int) ($_POST['idProveedor'] ?? 0);
        $this->requirePermiso($id === 0 ? 'w' : 'u');
        $data = [
            'ruc' => strClean((string) ($_POST['txtRuc'] ?? '')),
            'razon_social' => strClean((string) ($_POST['txtRazonSocial'] ?? '')),
            'nombre_contacto' => strClean((string) ($_POST['txtContacto'] ?? '')) ?: null,
            'telefono' => strClean((string) ($_POST['txtTelefono'] ?? '')) ?: null,
            'correo' => strtolower(strClean((string) ($_POST['txtCorreo'] ?? ''))) ?: null,
            'direccion' => strClean((string) ($_POST['txtDireccion'] ?? '')) ?: null,
            'activo' => (int) ($_POST['listActivo'] ?? -1),
        ];
        if ($data['ruc'] === '' || mb_strlen($data['ruc']) > 20 || $data['razon_social'] === '' || mb_strlen($data['razon_social']) > 200 || !in_array($data['activo'], [0, 1], true)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Complete RUC, razón social y estado válidos.'], 400);
        }
        if ($data['correo'] !== null && !filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(['status' => false, 'msg' => 'El correo no tiene un formato válido.'], 400);
        }
        $result = $this->model->saveProveedor($id, $data);
        if ($result === RESPONSE_EXISTS) $this->jsonResponse(['status' => false, 'msg' => 'Ya existe un proveedor con ese RUC.'], 409);
        if ($result === false || $result === null) $this->jsonResponse(['status' => false, 'msg' => 'No fue posible guardar el proveedor.'], 500);
        log_message('Proveedor guardado', 'info', ['id' => $id, 'usuario' => $_SESSION['idUser'] ?? 0]);
        $this->jsonResponse(['status' => true, 'msg' => $id === 0 ? 'Proveedor creado correctamente.' : 'Proveedor actualizado correctamente.']);
    }

    public function delProveedor(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        $this->requirePermiso('d');
        $this->requireCsrf();
        $id = (int) ($_POST['idProveedor'] ?? 0);
        if ($id <= 0) $this->jsonResponse(['status' => false, 'msg' => 'Proveedor inválido'], 400);
        if (!$this->model->selectProveedor($id)) $this->jsonResponse(['status' => false, 'msg' => 'Proveedor no encontrado'], 404);
        if (!$this->model->deleteProveedor($id)) $this->jsonResponse(['status' => false, 'msg' => 'No fue posible eliminar el proveedor.'], 500);
        log_message('Proveedor eliminado', 'info', ['id' => $id, 'usuario' => $_SESSION['idUser'] ?? 0]);
        $this->jsonResponse(['status' => true, 'msg' => 'Proveedor eliminado correctamente.']);
    }
}