<?php

namespace App\Http\Controllers\InventarioAlmacen;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventarioAlmacen\ActualizarPrecioCostoRequest;
use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\Auditoria;
use App\Services\HistorialPrecioCatalogo;
use App\Services\InventarioAlmacen\CostoProductoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CostosController extends Controller
{
    public function __construct(
        private CostoProductoService $service,
        private AccesoUsuario $acceso,
        private Auditoria $auditoria,
        private HistorialPrecioCatalogo $historial,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('module', ['inventario']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'categoria' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', 'in:activo,inactivo'],
            'precio' => ['nullable', 'in:sin_venta,con_venta'],
        ]);

        return view('inventario-almacen.costos.index', [
            'sucursal' => $sucursal,
            'filtros' => $filtros,
            'categorias' => $this->service->categorias(),
            'registros' => $this->service->listado($sucursal, $filtros),
            'puedeEditar' => $this->acceso->permite($request->user(), 'inventario', 'u', $sucursal->id),
            'puedeVerCostos' => $this->puedeVerCostos($request),
            'seccion' => 'costos',
        ]);
    }

    public function show(Request $request, int $id): View
    {
        Gate::authorize('module', ['inventario']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $producto = $this->service->producto($id);
        $filtros = $request->validate(['proveedor' => ['nullable', 'integer', 'min:1']]);
        $proveedorId = isset($filtros['proveedor']) ? (int) $filtros['proveedor'] : null;

        return view('inventario-almacen.costos.show', [
            'sucursal' => $sucursal,
            'producto' => $producto,
            'presentaciones' => $this->service->presentaciones($id),
            'resumen' => $this->service->resumenProducto($id, $sucursal),
            'proveedores' => $this->service->proveedoresProducto($id),
            'proveedorId' => $proveedorId,
            'adquisiciones' => $this->service->historialAdquisicion($id, $proveedorId),
            'recepciones' => $this->service->historialRecepcion($id, $sucursal->id),
            'puedeEditar' => $this->acceso->permite($request->user(), 'inventario', 'u', $sucursal->id),
            'puedeVerCostos' => $this->puedeVerCostos($request),
            'seccion' => 'costos',
        ]);
    }

    public function update(ActualizarPrecioCostoRequest $request, int $id): RedirectResponse
    {
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');

        DB::transaction(function () use ($request, $id) {
            $producto = \App\Models\Producto::query()->lockForUpdate()->findOrFail($id);
            $antes = clone $producto;
            $producto->precio_compra = $request->validated('precio_compra');
            $producto->precio_venta = $request->validated('precio_venta');
            $producto->save();
            $this->historial->registrar('productos', $antes, $producto->refresh());
            $this->auditoria->registrar('catalogo.actualizar_precio', 'producto:'.$id, [
                'origen' => 'inventario-almacen.costos',
                'precio_compra' => (string) $producto->precio_compra,
                'precio_venta' => (string) $producto->precio_venta,
            ]);
        }, 3);

        return redirect()->route('inventario-almacen.costos.show', $id)
            ->with('status', 'Precio de venta / costo referencial actualizado.')
            ->with('status_type', 'success');
    }

    private function sucursal(Request $request): ?Sucursal
    {
        $id = (int) $request->session()->get('sucursal_id');
        if (! $id || ! $this->acceso->pertenece($request->user(), $id)) return null;
        return Sucursal::query()->whereKey($id)->where('activo', true)->first();
    }

    private function puedeVerCostos(Request $request): bool
    {
        $sucursalId = (int) $request->session()->get('sucursal_id');
        return $this->acceso->alcance($request->user(), 'inventario', 'r', $sucursalId) === 'global';
    }
}
