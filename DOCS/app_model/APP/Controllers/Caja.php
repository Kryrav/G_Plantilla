<?php
class Caja extends Controllers
{
    function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        getPermisos(MenuMap::MOD_CAJA);
    }

    function index()
    {
        $this->requirePermiso('r');
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = token();
        $u = $_SESSION['userData'] ?? [];
        $nombre = trim(($u['nombre'] ?? '') . ' ' . ($u['apellido'] ?? ''));
        $d = [
            'usuario_actual'    => $nombre,
            'login_actual'      => $u['usuario'] ?? '',
            'rol_actual'        => $u['nombrerol'] ?? '',
            'caja'              => $this->model->actual($_SESSION['idUser']),
            'page_tag'          => 'Caja',
            'page_title'        => 'Caja',
            'page_name'         => 'caja',
            'page_functions_js' => 'functions_caja.js',
        ];
        $this->views->getView($this, 'caja', $d);
    }

    function getRegistros()
    {
        $this->requirePermiso('r');
        $u = $_SESSION['userData'] ?? [];
        $esAdmin = ((int)($u['idrol'] ?? 0) === 1);
        $this->jsonResponse($this->model->historial($esAdmin ? null : (int)$_SESSION['idUser']));
    }

    function abrir()
    {
        $this->requirePost();
        $this->requirePermiso('w');
        $this->requireCsrf();
        $x = $this->model->abrir($_SESSION['idUser'], $_POST['monto'] ?? '', strClean($_POST['obs'] ?? ''));
        $this->jsonResponse($x === 'exists'
            ? ['status' => false, 'msg' => 'Ya tiene una caja abierta']
            : ['status' => (bool)$x, 'msg' => $x ? 'Caja abierta' : ($this->model->ultimoError?:'No fue posible abrir la caja')]);
    }

    function cerrar()
    {
        $this->requirePost();
        $this->requirePermiso('u');
        $this->requireCsrf();
        $x = $this->model->cerrar($_SESSION['idUser'], $_POST['monto'] ?? '');
        $this->jsonResponse(['status' => (bool)$x, 'msg' => $x ? 'Caja cerrada' : ($this->model->ultimoError?:'No hay caja abierta para cerrar')]);
    }
}