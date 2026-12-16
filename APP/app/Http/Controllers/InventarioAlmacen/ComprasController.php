<?php

namespace App\Http\Controllers\InventarioAlmacen;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventarioAlmacen\AnularDocumentoRequest;
use App\Http\Requests\InventarioAlmacen\GuardarCompraRequest;
use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\InventarioAlmacen\CompraService;
use App\Services\InventarioAlmacen\RecepcionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ComprasController extends Controller
{
    public function __construct(private CompraService $service, private RecepcionService $recepciones, private AccesoUsuario $acceso) {}

    public function index(Request $request): View
    {
        Gate::authorize('module', ['abastecimiento']);
        $sucursal = $this->sucursal($request);
        $filtros = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'estado' => ['nullable', 'in:registrada,parcial,recibida,anulada']]);
        $pendientes = collect();
        $recepciones = collect();
        if ($sucursal) {
            $pendientes = $this->service->listar($sucursal, $filtros + ['solo_pendientes' => '1']);
            $recepciones = $this->recepciones->listar($sucursal, ['q' => $filtros['q'] ?? null]);
        }
        return view('inventario-almacen.compras.index', [
            'sucursal' => $sucursal,
            'filtros' => $filtros,
            'pendientes' => $pendientes,
            'recepciones' => $recepciones,
            'puedeCrear' => $sucursal && $this->acceso->permite($request->user(), 'abastecimiento', 'w', $sucursal->id),
            'puedeRecibir' => $sucursal && $this->acceso->permite($request->user(), 'almacen', 'w', $sucursal->id),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('module', ['abastecimiento', 'w']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        return view('inventario-almacen.compras.form', [
            'sucursal' => $sucursal,
            'compra' => null,
            'detalles' => collect(),
            'previas' => [],
            'proveedores' => $this->service->proveedoresActivos(),
            'presentaciones' => $this->service->presentacionesActivas(),
            'hoy' => now($sucursal->zona_horaria ?? config('app.timezone'))->toDateString(),
        ]);
    }

    public function store(GuardarCompraRequest $request): RedirectResponse
    {
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $id = $this->service->crear($request->validated(), $sucursal, $request->user());
        return redirect()->route('inventario-almacen.compras.show', $id)->with('status', 'Compra registrada.')->with('status_type', 'success');
    }

    public function show(Request $request, int $id): View
    {
        Gate::authorize('module', ['abastecimiento']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $compra = $this->service->obtener($sucursal, $id);
        return view('inventario-almacen.compras.show', [
            'sucursal' => $sucursal,
            'compra' => $compra,
            'detalles' => $this->service->detalles($id),
            'puedeAnular' => $compra->estado !== 'anulada' && $this->acceso->permite($request->user(), 'abastecimiento', 'd', $sucursal->id),
            'puedeRecibir' => in_array($compra->estado, ['registrada', 'parcial'], true) && $this->acceso->permite($request->user(), 'almacen', 'w', $sucursal->id),
            'puedeEditar' => $compra->estado === 'registrada' && $this->acceso->permite($request->user(), 'abastecimiento', 'u', $sucursal->id),
        ]);
    }

    public function edit(Request $request, int $id): View
    {
        Gate::authorize('module', ['abastecimiento', 'u']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $compra = $this->service->obtener($sucursal, $id);
        abort_unless($compra->estado === 'registrada', 409, 'Solo se puede editar una compra registrada sin recepción.');
        $detalles = $this->service->detalles($id);
        return view('inventario-almacen.compras.form', [
            'sucursal' => $sucursal,
            'compra' => $compra,
            'detalles' => $detalles,
            'previas' => $detalles->map(fn ($d) => [
                'id_producto_presentacion' => $d->id_producto_presentacion,
                'cantidad_paquetes' => $d->cantidad_paquetes,
                'costo_por_paquete' => $d->costo_por_paquete,
            ])->values()->all(),
            'proveedores' => $this->service->proveedoresActivos(),
            'presentaciones' => $this->service->presentacionesActivas(),
            'hoy' => now($sucursal->zona_horaria ?? config('app.timezone'))->toDateString(),
        ]);
    }

    public function update(GuardarCompraRequest $request, int $id): RedirectResponse
    {
        Gate::authorize('module', ['abastecimiento', 'u']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $this->service->actualizar($id, $request->validated(), $sucursal, $request->user());
        return redirect()->route('inventario-almacen.compras.show', $id)->with('status', 'Compra actualizada.')->with('status_type', 'success');
    }

    public function anular(AnularDocumentoRequest $request, int $id): RedirectResponse
    {
        Gate::authorize('module', ['abastecimiento', 'd']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $this->service->anular($id, $sucursal, $request->user(), $request->validated('motivo'));
        return redirect()->route('inventario-almacen.compras.show', $id)->with('status', 'Compra anulada.')->with('status_type', 'success');
    }

    private function sucursal(Request $request): ?Sucursal
    {
        $id = (int) $request->session()->get('sucursal_id');
        if (! $id || ! $this->acceso->pertenece($request->user(), $id)) return null;
        return Sucursal::query()->whereKey($id)->where('activo', true)->first();
    }
}
