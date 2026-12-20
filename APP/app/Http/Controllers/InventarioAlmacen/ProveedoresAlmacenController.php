<?php

namespace App\Http\Controllers\InventarioAlmacen;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventarioAlmacen\GuardarProveedorAlmacenRequest;
use App\Services\AccesoUsuario;
use App\Services\InventarioAlmacen\ProveedorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProveedoresAlmacenController extends Controller
{
    public function __construct(private ProveedorService $service, private AccesoUsuario $acceso) {}

    public function index(Request $request): View
    {
        Gate::authorize('module', ['proveedores']);
        $filtros = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'estado' => ['nullable', 'in:activo,inactivo']]);
        return view('inventario-almacen.proveedores.index', [
            'registros' => $this->service->listar($filtros),
            'filtros' => $filtros,
            'puedeCrear' => $this->acceso->puedeMantenerGlobal($request->user(), 'proveedores', 'w'),
            'puedeEditar' => $this->acceso->puedeMantenerGlobal($request->user(), 'proveedores', 'u'),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('module', ['proveedores', 'w']);
        return view('inventario-almacen.proveedores.form', ['registro' => null]);
    }

    public function store(GuardarProveedorAlmacenRequest $request): RedirectResponse
    {
        $id = $this->service->guardar($request->validated());
        return redirect()->route('inventario-almacen.proveedores.show', $id)->with('status', 'Proveedor registrado.')->with('status_type', 'success');
    }

    public function edit(Request $request, int $id): View
    {
        Gate::authorize('module', ['proveedores', 'u']);
        return view('inventario-almacen.proveedores.form', ['registro' => $this->service->obtener($id)]);
    }

    public function update(GuardarProveedorAlmacenRequest $request, int $id): RedirectResponse
    {
        $this->service->guardar($request->validated(), $id);
        return redirect()->route('inventario-almacen.proveedores.show', $id)->with('status', 'Proveedor actualizado.')->with('status_type', 'success');
    }

    public function show(Request $request, int $id): View
    {
        Gate::authorize('module', ['proveedores']);
        $registro = $this->service->obtener($id);
        $productos = $this->service->productosAdquiridos($id);
        return view('inventario-almacen.proveedores.show', [
            'registro' => $registro,
            'resumen' => $this->service->resumen($id),
            'productos' => $productos,
            'comparativa' => $this->service->comparativaPrecios($id, $productos),
            'stockValorizado' => $this->service->stockValorizado($id),
            'puedeVerCostos' => $this->puedeVerCostos($request),
        ]);
    }

    private function puedeVerCostos(Request $request): bool
    {
        $sucursalId = (int) $request->session()->get('sucursal_id');
        return $this->acceso->alcance($request->user(), 'proveedores', 'r', $sucursalId) === 'global';
    }
}