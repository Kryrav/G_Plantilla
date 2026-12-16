<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogoAnteriorController extends Controller
{
    public function index(Request $request): View
    {
        $controlador = match ($request->query('seccion', 'productos')) {
            'productos' => CatalogoProductosController::class,
            'categorias' => CatalogoCategoriasController::class,
            'presentaciones' => CatalogoPresentacionesController::class,
            'unidades' => CatalogoUnidadesController::class,
            'proveedores' => ProveedoresController::class,
            'stock', 'lotes', 'kardex' => InventarioController::class,
            default => abort(404),
        };

        return app()->call([app($controlador), 'index'], ['request' => $request]);
    }
}
