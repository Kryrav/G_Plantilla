<?php
declare(strict_types=1);

class Categorias extends Controllers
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
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = token();
        }

        $data['categoria_stats'] = $this->model->getStats();
        $data['page_tag'] = 'Categorías de productos';
        $data['page_title'] = 'Categorías';
        $data['page_name'] = 'categorias';
        $data['page_functions_js'] = 'functions_categorias.js';
        $this->views->getView($this, 'categorias', $data);
    }

    public function getCategorias(): void
    {
        $this->requirePermiso('r');
        $isAdmin = (int) ($_SESSION['userData']['idrol'] ?? 0) === 1;
        $canEdit = $isAdmin || !empty($_SESSION['permisosMod']['u']);
        $canDelete = $isAdmin || !empty($_SESSION['permisosMod']['d']);
        $rows = $this->model->selectCategorias();

        foreach ($rows as &$row) {
            $id = (int) $row['id_categoria'];
            $row['nombre'] = htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8');
            $row['descripcion'] = htmlspecialchars((string) ($row['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8');
            $row['activo'] = (int) $row['activo'] === 1
                ? '<span class="badge badge-success">Activo</span>'
                : '<span class="badge badge-secondary">Inactivo</span>';
            $buttons = '';
            if ($canEdit) {
                $buttons .= '<button class="btn btn-primary btn-sm" onclick="editCategoria(' . $id . ')" title="Editar"><i class="fa fa-pencil"></i></button> ';
            }
            if ($canDelete) {
                $buttons .= '<button class="btn btn-danger btn-sm" onclick="deleteCategoria(' . $id . ')" title="Eliminar"><i class="fa fa-trash"></i></button>';
            }
            $row['options'] = '<div class="text-center">' . $buttons . '</div>';
        }
        unset($row);
        $this->jsonResponse($rows);
    }

    public function getCategoria(int $idCategoria): void
    {
        $this->requirePermiso('r');
        if ($idCategoria <= 0) {
            $this->jsonResponse(['status' => false, 'msg' => 'Categoría inválida'], 400);
        }
        $categoria = $this->model->selectCategoria($idCategoria);
        if (!$categoria) {
            $this->jsonResponse(['status' => false, 'msg' => 'Categoría no encontrada'], 404);
        }
        $this->jsonResponse(['status' => true, 'data' => $categoria]);
    }

    public function setCategoria(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requireCsrf();
        $id = (int) ($_POST['idCategoria'] ?? 0);
        $this->requirePermiso($id === 0 ? 'w' : 'u');
        $nombre = strClean((string) ($_POST['txtNombre'] ?? ''));
        $descripcion = strClean((string) ($_POST['txtDescripcion'] ?? ''));
        $activo = (int) ($_POST['listActivo'] ?? 0);
        if ($nombre === '' || mb_strlen($nombre) > 100 || !in_array($activo, [0, 1], true)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Ingrese un nombre válido y seleccione el estado.'], 400);
        }

        $result = $this->model->saveCategoria($id, $nombre, $descripcion, $activo);
        if ($result === RESPONSE_EXISTS) {
            $this->jsonResponse(['status' => false, 'msg' => 'Ya existe una categoría con ese nombre.'], 409);
        }
        if ($result === false || $result === null) {
            $this->jsonResponse(['status' => false, 'msg' => 'No fue posible guardar la categoría.'], 500);
        }
        log_message('Categoría guardada', 'info', ['id' => $id, 'usuario' => $_SESSION['idUser'] ?? 0]);
        $this->jsonResponse(['status' => true, 'msg' => $id === 0 ? 'Categoría creada correctamente.' : 'Categoría actualizada correctamente.']);
    }

    public function delCategoria(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requirePermiso('d');
        $this->requireCsrf();
        $id = (int) ($_POST['idCategoria'] ?? 0);
        if ($id <= 0) {
            $this->jsonResponse(['status' => false, 'msg' => 'Categoría inválida'], 400);
        }
        if (!$this->model->selectCategoria($id)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Categoría no encontrada'], 404);
        }
        if (!$this->model->deleteCategoria($id)) {
            $this->jsonResponse(['status' => false, 'msg' => 'No fue posible eliminar la categoría.'], 500);
        }
        log_message('Categoría eliminada', 'info', ['id' => $id, 'usuario' => $_SESSION['idUser'] ?? 0]);
        $this->jsonResponse(['status' => true, 'msg' => 'Categoría eliminada correctamente.']);
    }
}