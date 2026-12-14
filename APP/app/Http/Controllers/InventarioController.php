<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\ConsultaCatalogoInventario;
use App\Services\Parametros;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventarioController extends Controller
{
    private const SECCIONES = ['stock' => 'Existencias', 'lotes' => 'Lotes', 'kardex' => 'Kardex'];

    public function index(Request $request, ConsultaCatalogoInventario $inventario, AccesoUsuario $acceso, Parametros $parametros): View
    {
        $seccion = $request->query('seccion', 'stock');
        abort_unless(is_string($seccion) && isset(self::SECCIONES[$seccion]), 404);
        Gate::authorize('module', ['inventario']);
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'producto' => ['nullable', 'integer', 'min:1'],
            'tipo' => ['nullable', Rule::in(array_keys(ConsultaCatalogoInventario::TIPOS))],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', ...($request->filled('desde') ? ['after_or_equal:desde'] : [])],
        ]);
        $id = (int) $request->session()->get('sucursal_id');
        $sucursal = $id && $acceso->pertenece($request->user(), $id) ? Sucursal::find($id) : null;

        return view('catalogo.index', [
            'secciones' => self::SECCIONES, 'seccion' => $seccion, 'esCatalogo' => false,
            'tituloArea' => 'Control de inventario', 'moduloNavegacion' => 'inventario', 'rutaIndice' => 'inventario.index',
            'sucursal' => $sucursal, 'registros' => $sucursal ? $inventario->listado($seccion, $sucursal, $filtros) : null, 'filtros' => $filtros,
            'tiposMovimiento' => ConsultaCatalogoInventario::TIPOS,
            'commercialTheme' => $parametros->valor('interfaz.tema_comercial') === 'naraservices' ? 'naraservices' : 'original',
        ]);
    }
}
