<?php
class Kardex extends Controllers
{
    function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        getPermisos(MenuMap::MOD_KARDEX);
    }

    function index()
    {
        $this->requirePermiso('r');
        $d = ['page_functions_js' => 'functions_kardex.js'];
        $this->views->getView($this, 'kardex', $d);
    }

    function getStock()
    {
        $this->requirePermiso('r');
        $this->jsonResponse($this->model->stock());
    }

    function getMovimientos()
    {
        $this->requirePermiso('r');
        $this->jsonResponse($this->model->mov());
    }
}