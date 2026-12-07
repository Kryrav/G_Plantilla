<?php
declare(strict_types=1);

class Productos extends Controllers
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
        $data['producto_stats'] = $this->model->getStats();
        $data['categorias'] = $this->model->selectCategoriasActivas();
        $data['proveedores'] = $this->model->selectProveedoresActivos();
        $data['unidades'] = $this->model->selectUnidadesActivas();
        $data['page_tag'] = 'Productos';
        $data['page_title'] = 'Productos';
        $data['page_name'] = 'productos';
        $data['page_functions_js'] = 'functions_productos.js';
        $this->views->getView($this, 'productos', $data);
    }

    public function getProductos(): void
    {
        $this->requirePermiso('r');
        $isAdmin = (int) ($_SESSION['userData']['idrol'] ?? 0) === 1;
        $canEdit = $isAdmin || !empty($_SESSION['permisosMod']['u']);
        $canDelete = $isAdmin || !empty($_SESSION['permisosMod']['d']);
        $rows = $this->model->selectProductos();
        foreach ($rows as &$row) {
            $id = (int) $row['id_producto'];
            foreach (['codigo_barras', 'nombre', 'categoria', 'proveedor'] as $field) {
                $row[$field] = htmlspecialchars((string) ($row[$field] ?? ''), ENT_QUOTES, 'UTF-8');
            }
            $row['precio_compra'] = number_format((float) $row['precio_compra'], 2, ',', '.');
            $row['precio_venta'] = number_format((float) $row['precio_venta'], 2, ',', '.');
            $stockActual = (int) $row['stock_actual'];
            $stockMinimo = (int) $row['stock_minimo'];
            if ($stockActual <= 0) {
                $row['stock_actual'] = '<span class="badge badge-danger">0</span>';
            } elseif ($stockActual <= $stockMinimo) {
                $row['stock_actual'] = '<span class="badge badge-warning">' . $stockActual . '</span>';
            } else {
                $row['stock_actual'] = '<span class="badge badge-success">' . $stockActual . '</span>';
            }
            $abrev = trim((string) ($row['unidad_abreviatura'] ?? ''));
            $nombreUnidad = trim((string) ($row['unidad_nombre'] ?? ''));
            $row['unidad'] = $nombreUnidad === ''
                ? '<span class="text-muted">—</span>'
                : htmlspecialchars($nombreUnidad . ($abrev !== '' && $abrev !== $nombreUnidad ? ' (' . $abrev . ')' : ''), ENT_QUOTES, 'UTF-8');
            $row['activo'] = (int) $row['activo'] === 1 ? '<span class="badge badge-success">Activo</span>' : '<span class="badge badge-secondary">Inactivo</span>';
            $buttons = '';
            if ($canEdit) $buttons .= '<button class="btn btn-primary btn-sm" onclick="editProducto(' . $id . ')" title="Editar"><i class="fa fa-pencil"></i></button> ';
            if ($canEdit) $buttons .= '<button class="btn btn-success btn-sm" onclick="agregarStockProducto(' . $id . ')" title="Aumentar stock"><i class="fa fa-plus-square"></i></button> ';
            if ($canDelete) $buttons .= '<button class="btn btn-danger btn-sm" onclick="deleteProducto(' . $id . ')" title="Eliminar"><i class="fa fa-trash"></i></button>';
            $row['options'] = '<div class="text-center text-nowrap">' . $buttons . '</div>';
        }
        unset($row);
        $this->jsonResponse($rows);
    }

    public function getProducto(int $idProducto): void
    {
        $this->requirePermiso('r');
        if ($idProducto <= 0) $this->jsonResponse(['status' => false, 'msg' => 'Producto inválido'], 400);
        $producto = $this->model->selectProducto($idProducto);
        if (!$producto) $this->jsonResponse(['status' => false, 'msg' => 'Producto no encontrado'], 404);
        $this->jsonResponse(['status' => true, 'data' => $producto]);
    }

    public function setProducto(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        $this->requireCsrf();
        $id = (int) ($_POST['idProducto'] ?? 0);
        $this->requirePermiso($id === 0 ? 'w' : 'u');

        $codigo = strClean((string) ($_POST['txtCodigo'] ?? ''));
        $compra = $this->normalizarMonto((string) ($_POST['txtPrecioCompra'] ?? ''));
        $venta = $this->normalizarMonto((string) ($_POST['txtPrecioVenta'] ?? ''));
        $stockMinimo = filter_var($_POST['txtStockMinimo'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999999]]);
        $stockInicial = filter_var($_POST['txtCantidad'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 9999999]]);
        if ($stockInicial === false || $stockInicial === null) {
            $stockInicial = 0;
        }
        $data = [
            'codigo_barras' => $codigo !== '' ? $codigo : null,
            'nombre' => strClean((string) ($_POST['txtNombre'] ?? '')),
            'descripcion' => strClean((string) ($_POST['txtDescripcion'] ?? '')) ?: null,
            'id_categoria' => (int) ($_POST['listCategoria'] ?? 0),
            'id_unidad_medida' => (int) ($_POST['listUnidad'] ?? 0) ?: null,
            'id_proveedor_preferente' => (int) ($_POST['listProveedor'] ?? 0) ?: null,
            'precio_compra' => $compra,
            'precio_venta' => $venta,
            'stock_minimo' => $stockMinimo,
            'stock_inicial' => $stockInicial,
            'activo' => (int) ($_POST['listActivo'] ?? -1),
        ];
        if ($data['nombre'] === '' || mb_strlen($data['nombre']) > 150 || mb_strlen((string) $data['codigo_barras']) > 50 || $data['id_categoria'] <= 0 || $compra === null || $venta === null || $venta < $compra || $stockMinimo === false || !in_array($data['activo'], [0, 1], true)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Revise los campos obligatorios: categoría, precios válidos y stock mínimo. El precio de venta no puede ser menor al de compra.'], 400);
        }

        $result = $this->model->saveProducto($id, $data, (int)$_SESSION['idUser']);
        if ($result === RESPONSE_EXISTS) $this->jsonResponse(['status' => false, 'msg' => 'Ya existe un producto con ese código de barras.'], 409);
        if ($result === 'invalid_category') $this->jsonResponse(['status' => false, 'msg' => 'La categoría seleccionada no está disponible.'], 400);
        if ($result === 'invalid_supplier') $this->jsonResponse(['status' => false, 'msg' => 'El proveedor seleccionado no está disponible.'], 400);
        if ($result === 'invalid_unit') $this->jsonResponse(['status' => false, 'msg' => 'La unidad de medida seleccionada no está disponible.'], 400);
        if ($result === false || $result === null) $this->jsonResponse(['status' => false, 'msg' => 'No fue posible guardar el producto.'], 500);
        log_message('Producto guardado', 'info', ['id' => $id, 'usuario' => $_SESSION['idUser'] ?? 0]);
        $msg = $id === 0 ? 'Producto creado correctamente.' : 'Producto actualizado correctamente.';
        if ($stockInicial > 0) {
            $msg .= $id === 0
                ? ' Stock inicial: ' . $stockInicial . '.'
                : ' Stock aumentado en ' . $stockInicial . '.';
        }
        $this->jsonResponse(['status' => true, 'msg' => $msg, 'id' => $id]);
    }

    public function setStock(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        $this->requirePermiso('u');
        $this->requireCsrf();
        $id = (int) ($_POST['idProducto'] ?? 0);
        if ($id <= 0) $this->jsonResponse(['status' => false, 'msg' => 'Producto inválido'], 400);
        $cantidad = filter_var($_POST['txtCantidad'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999999]]);
        if ($cantidad === false || $cantidad === null) {
            $this->jsonResponse(['status' => false, 'msg' => 'Ingrese una cantidad mayor a 0.'], 400);
        }
        $producto = $this->model->selectProducto($id);
        if (!$producto) $this->jsonResponse(['status' => false, 'msg' => 'Producto no encontrado'], 404);
        if (!$this->model->setStock($id, $cantidad, true, (int)$_SESSION['idUser'])) {
            $this->jsonResponse(['status' => false, 'msg' => 'No fue posible actualizar el stock.'], 500);
        }
        $nuevo = $this->model->selectProducto($id)['stock_actual'];
        log_message('Stock de producto aumentado', 'info', ['id' => $id, 'cantidad' => $cantidad, 'usuario' => $_SESSION['idUser'] ?? 0]);
        $this->jsonResponse(['status' => true, 'msg' => 'Stock aumentado en ' . $cantidad . '. Nuevo stock: ' . $nuevo . '.']);
    }

    public function delProducto(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        $this->requirePermiso('d');
        $this->requireCsrf();
        $id = (int) ($_POST['idProducto'] ?? 0);
        if ($id <= 0) $this->jsonResponse(['status' => false, 'msg' => 'Producto inválido'], 400);
        if (!$this->model->selectProducto($id)) $this->jsonResponse(['status' => false, 'msg' => 'Producto no encontrado'], 404);
        if (!$this->model->deleteProducto($id)) $this->jsonResponse(['status' => false, 'msg' => 'No fue posible eliminar el producto.'], 500);
        log_message('Producto eliminado', 'info', ['id' => $id, 'usuario' => $_SESSION['idUser'] ?? 0]);
        $this->jsonResponse(['status' => true, 'msg' => 'Producto eliminado correctamente.']);
    }

    private function normalizarMonto(string $value): ?string
    {
        $value = str_replace(',', '.', trim($value));
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $value) || (float) $value < 0) return null;
        return number_format((float) $value, 2, '.', '');
    }
}