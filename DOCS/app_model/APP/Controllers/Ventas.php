<?php
class Ventas extends Controllers
{
    function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        getPermisos(MenuMap::MOD_VENTAS);
    }

    function index()
    {
        $this->requirePermiso('r');
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = token();
        $d = [
            'productos'         => $this->model->productos(),
            'clientes'          => $this->model->clientes(),
            'pagos'             => $this->model->pagos(),
            'caja'              => $this->model->caja($_SESSION['idUser']),
            'iva'               => $this->model->iva(),
            'page_tag'          => 'Nueva venta',
            'page_title'        => 'Nueva venta',
            'page_name'         => 'ventas',
            'page_functions_js' => 'functions_ventas.js',
        ];
        $this->views->getView($this, 'ventas', $d);
    }

    function historial()
    {
        $this->requirePermiso('r');
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = token();
        $d = [
            'page_tag'          => 'Historial de ventas',
            'page_title'        => 'Historial de ventas',
            'page_name'         => 'historial',
            'page_functions_js' => 'functions_historial.js',
        ];
        $this->views->getView($this, 'historial', $d);
    }

    function getClientes()
    {
        $this->requirePermiso('r');
        $this->jsonResponse(['status' => true, 'data' => $this->model->clientes()]);
    }

    function getProductos()
    {
        $this->requirePermiso('r');
        $this->jsonResponse(['status' => true, 'data' => $this->model->productos()]);
    }

    function getVentas()
    {
        $this->requirePermiso('r');
        $this->jsonResponse($this->model->all());
    }

    function setVenta()
    {
        $this->requirePost();$this->requirePermiso('w');$this->requireCsrf();
        try{$items=json_decode($_POST['items']??'',true,512,JSON_THROW_ON_ERROR);if(!is_array($items))throw new DomainException('Detalle inválido.');}
        catch(Throwable $e){$this->jsonResponse(['status'=>false,'msg'=>'Detalle inválido','definitiva'=>true],400);}
        $r=$this->model->registrar((int)$_SESSION['idUser'],(int)($_POST['cliente']??0),(int)($_POST['pago']??0),$_POST['recibido']??'', $items,$_POST['operacion_clave']??null);
        $this->jsonResponse($r?['status'=>true,'msg'=>'Venta '.$r['numero_ticket'].' registrada. Cambio: Bs '.$r['cambio'],'data'=>$r]:['status'=>false,'msg'=>$this->model->ultimoError,'definitiva'=>true],$r?200:422);
    }
}