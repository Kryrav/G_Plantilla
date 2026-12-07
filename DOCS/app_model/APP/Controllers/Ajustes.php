<?php

/**
 * Ajustes de inventario (entradas/salidas por merma, rotura, correccion).
 *
 * Este controller antes solo validaba el token CSRF: no exigia permiso ni
 * revisaba que el tipo fuera uno valido. Como 'movimiento_inventario.tipo' es un
 * ENUM y la BD corre en modo NO estricto, un tipo invalido no daba error: se
 * guardaba como '' y el modelo lo interpretaba como ENTRADA, con lo que se
 * podia crear stock desde cero y sin rastro en el kardex.
 */
class Ajustes extends Controllers
{
    /** Tipos de ajuste permitidos. Debe coincidir con el ENUM de la columna. */
    private const TIPOS_VALIDOS = ['ajuste_entrada', 'ajuste_salida'];

    /**
     * Permisos del rol sobre el modulo de Almacenes.
     * Se guarda el valor devuelto por getPermisos() y no $_SESSION['permisosMod']:
     * getPermisos() retorna [] sin reescribir la sesion cuando idrol = 0, lo que
     * dejaba en sesion los permisos del modulo visitado antes.
     *
     * @var array<string, int>
     */
    public function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        getPermisos(MenuMap::MOD_AJUSTES);
    }

    public function index(): void
    {
        $this->requirePermiso('r');
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = token();
        }
        $data = [];
        $data['productos'] = $this->model->productos();
        $data['page_tag'] = 'Ajustes';
        $data['page_title'] = 'Ajuste de inventario';
        $data['page_name'] = 'ajustes';
        $data['page_functions_js'] = 'functions_ajustes.js';
        $this->views->getView($this, 'ajustes', $data);
    }

    public function guardar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requirePermiso('w');
        $this->requireCsrf();

        $idProducto = (int) ($_POST['producto'] ?? 0);
        $tipo = (string) ($_POST['tipo'] ?? '');
        $cantidad = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 9999999],
        ]);
        $motivo = strClean((string) ($_POST['motivo'] ?? ''));

        if ($idProducto <= 0) {
            $this->jsonResponse(['status' => false, 'msg' => 'Seleccione un producto.'], 400);
        }
        // Lista blanca estricta: sin esto, cualquier tipo no reconocido se
        // interpretaba como entrada y sumsaba stock.
        if (!in_array($tipo, self::TIPOS_VALIDOS, true)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Tipo de ajuste inválido.'], 400);
        }
        if ($cantidad === false || $cantidad === null) {
            $this->jsonResponse(['status' => false, 'msg' => 'Ingrese una cantidad mayor a 0.'], 400);
        }
        if ($motivo === '') {
            $this->jsonResponse(['status' => false, 'msg' => 'Indique el motivo del ajuste: es el respaldo del inventario.'], 400);
        }

        $ok = $this->model->guardar(
            (int) ($_SESSION['idUser'] ?? 0),
            $idProducto,
            $tipo,
            $cantidad,
            $motivo
        );

        if (!$ok) {
            $this->jsonResponse(['status' => false, 'msg' => 'No fue posible registrar el ajuste. Verifique que haya stock suficiente para una salida.'], 400);
        }

        log_message('Ajuste de inventario', 'info', [
            'producto' => $idProducto, 'tipo' => $tipo, 'cantidad' => $cantidad, 'usuario' => $_SESSION['idUser'] ?? 0,
        ]);
        $this->jsonResponse(['status' => true, 'msg' => 'Ajuste registrado correctamente.']);
    }
}
