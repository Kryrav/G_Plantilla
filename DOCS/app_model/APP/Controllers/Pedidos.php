<?php
class Pedidos extends Controllers
{
    function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        getPermisos(MenuMap::MOD_PEDIDOS);
    }

    function index()
    {
        $this->requirePermiso('r');
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = token();
        $d = [
            'clientes'          => $this->model->clientes(),
            'productos'         => $this->model->productos(),
            'unidades'          => $this->model->unidades(),
            'pagos'             => $this->model->pagos(),
            'page_tag'          => 'Nuevo pedido',
            'page_title'        => 'Nuevo pedido',
            'page_name'         => 'pedidos',
            'page_functions_js' => 'functions_pedidos.js',
        ];
        $this->views->getView($this, 'pedidos', $d);
    }

    function calendario()
    {
        $this->requirePermiso('r');
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = token();
        $d = [
            'page_tag'          => 'Calendario de entregas',
            'page_title'        => 'Calendario de entregas',
            'page_name'         => 'calendario',
            'page_functions_js' => 'functions_calendario.js',
        ];
        $this->views->getView($this, 'calendario', $d);
    }

    function historial()
    {
        $this->requirePermiso('r');
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = token();
        $d = [
            'page_tag'          => 'Historial de pedidos',
            'page_title'        => 'Historial de pedidos',
            'page_name'         => 'historial',
            'page_functions_js' => 'functions_historial_pedidos.js',
        ];
        $this->views->getView($this, 'historial', $d);
    }

    /* ----- catálogos AJAX ----- */

    function getClientes()  { $this->requirePermiso('r'); $this->jsonResponse(['status' => true, 'data' => $this->model->clientes()]); }
    function getProductos() { $this->requirePermiso('r'); $this->jsonResponse(['status' => true, 'data' => $this->model->productos()]); }
    function getUnidades()  { $this->requirePermiso('r'); $this->jsonResponse(['status' => true, 'data' => $this->model->unidades()]); }
    function getPagos()     { $this->requirePermiso('r'); $this->jsonResponse(['status' => true, 'data' => $this->model->pagos()]); }

    /* ----- registro ----- */

    function setPedido()
    {
        $this->requirePost();
        $this->requirePermiso('w');
        $this->requireCsrf();
        $items = json_decode($_POST['items'] ?? '', true);
        $unidades = json_decode($_POST['unidades'] ?? '', true);
        if (!is_array($items) || !$items || !is_array($unidades)) $this->jsonResponse(['status'=>false,'definitiva'=>true,'msg'=>'Detalle o unidades inválidas'],400);
        $r = $this->model->registrar(
            (int)$_SESSION['idUser'],
            (int)($_POST['cliente'] ?? 0),
            $items ?: [],
            $unidades ?: [],
            trim($_POST['fecha_programada'] ?? ''),
            trim($_POST['hora_programada'] ?? ''),
            (int)($_POST['pago'] ?? 0),
            $_POST['monto'] ?? '0',
            $_POST['recibido'] ?? '0',
            trim($_POST['observaciones'] ?? ''), $_POST['operacion_clave'] ?? null
        );
        $this->jsonResponse($r
            ? ['status' => true, 'msg' => 'Pedido registrado']
            : ['status' => false, 'definitiva'=>true, 'msg' => $this->model->ultimoError ?: 'No se pudo registrar el pedido']);
    }

    /* ----- acciones sobre un pedido existente ----- */

    function confirmar()
    {
        $this->requirePost();
        $this->requirePermiso('u');
        $this->requireCsrf();
        $ok = $this->model->confirmar((int)($_POST['id_pedido'] ?? 0), (int)$_SESSION['idUser']);
        $this->jsonResponse($ok
            ? ['status' => true, 'msg' => 'Pedido confirmado, stock descontado']
            : ['status' => false, 'msg' => $this->model->ultimoError ?: 'No se pudo confirmar: stock insuficiente o pedido avanzado']);
    }

    function entregar()
    {
        $this->requirePost();
        $this->requirePermiso('u');
        $this->requireCsrf();
        $ok = $this->model->entregar((int)($_POST['id_pedido'] ?? 0));
        $this->jsonResponse($ok
            ? ['status' => true, 'msg' => 'Entrega registrada']
            : ['status' => false, 'msg' => $this->model->ultimoError ?: 'No se pudo registrar la entrega']);
    }

    function cancelar()
    {
        $this->requirePost();
        $this->requirePermiso('u');
        $this->requireCsrf();
        $ok = $this->model->cancelar((int)($_POST['id_pedido'] ?? 0), (int)$_SESSION['idUser']);
        $this->jsonResponse($ok
            ? ['status' => true, 'msg' => 'Pedido cancelado' . ($this->model->ultimaReposicion ? ' y stock repuesto' : '')]
            : ['status' => false, 'msg' => $this->model->ultimoError ?: 'No se pudo cancelar el pedido']);
    }

    function setPago()
    {
        $this->requirePost();
        $this->requirePermiso('w');
        $this->requireCsrf();
        $ok = $this->model->pagar((int)($_POST['id_pedido'] ?? 0), (int)($_POST['pago'] ?? 0), $_POST['monto'] ?? '0', $_POST['recibido'] ?? '0', (int)$_SESSION['idUser'], $_POST['operacion_clave'] ?? null);
        $this->jsonResponse($ok
            ? ['status' => true, 'msg' => 'Pago registrado']
            : ['status' => false,'definitiva'=>true, 'msg' => $this->model->ultimoError ?: 'No se pudo registrar el abono']);
    }

    function getPagosPedido()
    {
        $this->requirePermiso('r');
        $this->jsonResponse(['status' => true, 'data' => $this->model->pagosDePedido((int)($_GET['id_pedido'] ?? 0))]);
    }

    function getStockCheck()
    {
        $this->requirePermiso('r');
        $this->jsonResponse($this->model->stockCheck((int)($_GET['id_pedido'] ?? 0)));
    }

    function getPedido()
    {
        $this->requirePermiso('r');
        $this->jsonResponse(['status' => true, 'data' => $this->model->getPedido((int)($_GET['id_pedido'] ?? 0))]);
    }

    function updatePedido()
    {
        $this->requirePost();
        $this->requirePermiso('u');
        $this->requireCsrf();
        $items = json_decode($_POST['items'] ?? '', true);
        $unidades = json_decode($_POST['unidades'] ?? '', true);
        if (!is_array($items) || !$items || !is_array($unidades)) $this->jsonResponse(['status'=>false,'definitiva'=>true,'msg'=>'Detalle o unidades inválidas'],400);
        $r = $this->model->updatePedido(
            (int)($_POST['id_pedido'] ?? 0),
            (int)($_POST['cliente'] ?? 0),
            $items ?: [],
            $unidades ?: [],
            trim($_POST['fecha_programada'] ?? ''),
            trim($_POST['hora_programada'] ?? ''),
            trim($_POST['observaciones'] ?? ''),
            (int)$_SESSION['idUser']
        );
        $this->jsonResponse($r
            ? ['status' => true, 'msg' => 'Pedido actualizado']
            : ['status' => false, 'msg' => $this->model->ultimoError ?: 'No se pudo actualizar: validar estado y productos']);
    }

    function deletePedido()
    {
        $this->requirePost();
        $this->requirePermiso('d');
        $this->requireCsrf();
        $ok = $this->model->deletePedido((int)($_POST['id_pedido'] ?? 0), (int)$_SESSION['idUser']);
        $this->jsonResponse($ok
            ? ['status' => true, 'msg' => 'Pedido eliminado' . ($this->model->ultimaReposicion ? ' y stock repuesto' : '')]
            : ['status' => false, 'msg' => 'No se pudo eliminar el pedido']);
    }

    /* ----- listados ----- */

    function getPedidos()
    {
        $this->requirePermiso('r');
        $this->jsonResponse($this->model->all());
    }

    function getDetalle()
    {
        $this->requirePermiso('r');
        $this->jsonResponse(['status' => true, 'data' => $this->model->detalle((int)($_GET['id_pedido'] ?? 0))]);
    }

    function getCalendario()
    {
        $this->requirePermiso('r');
        $mes = $_GET['mes'] ?? date('Y-m');
        if (!preg_match('/^\d{4}-\d{2}$/', (string)$mes)) $mes = date('Y-m');
        $desde = $mes . '-01';
        $hasta = date('Y-m-t', strtotime($desde));
        $this->jsonResponse([
            'mes'      => $mes,
            'pedidos'  => $this->model->porDia($desde, $hasta),
            'vencidos' => $this->model->vencidos(),
        ]);
    }
}