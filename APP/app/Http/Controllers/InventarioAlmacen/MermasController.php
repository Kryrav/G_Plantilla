<?php

namespace App\Http\Controllers\InventarioAlmacen;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventarioAlmacen\AnularDocumentoRequest;
use App\Http\Requests\InventarioAlmacen\GuardarMermaRequest;
use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\InventarioAlmacen\MermaService;
use App\Services\InventarioAlmacen\MovimientoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MermasController extends Controller
{
    public function __construct(
        private MermaService $service,
        private MovimientoService $movimientos,
        private AccesoUsuario $acceso,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('module', ['inventario']);
        $sucursal = $this->sucursal($request);
        $filtros = $request->validate([
            'estado' => ['nullable', 'in:pendiente,confirmada,rechazada,anulada'],
            'categoria' => ['nullable', 'integer', 'min:1'],
        ]);
        return view('inventario-almacen.mermas.index', [
            'sucursal' => $sucursal,
            'filtros' => $filtros,
            'categorias' => $this->movimientos->categorias(),
            'registros' => $sucursal ? $this->service->listar($sucursal, $filtros) : collect(),
            'puedeCrear' => $sucursal && $this->acceso->permite($request->user(), 'inventario', 'w', $sucursal->id),
            'seccion' => 'stock',
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('module', ['inventario', 'w']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        return view('inventario-almacen.mermas.form', [
            'sucursal' => $sucursal,
            'lotes' => $this->service->lotesDisponibles($sucursal),
        ]);
    }

    public function store(GuardarMermaRequest $request): RedirectResponse
    {
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $id = $this->service->crear($request->validated(), $sucursal, $request->user());
        return redirect()->route('inventario-almacen.mermas.show', $id)->with('status', 'Merma registrada (pendiente).')->with('status_type', 'success');
    }

    public function show(Request $request, int $id): View
    {
        Gate::authorize('module', ['inventario']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $merma = $this->service->obtener($sucursal, $id);
        return view('inventario-almacen.mermas.show', [
            'sucursal' => $sucursal,
            'merma' => $merma,
            'detalles' => $this->service->detalles($id),
            'puedeConfirmar' => $merma->estado === 'pendiente' && $this->acceso->permite($request->user(), 'inventario', 'u', $sucursal->id),
            'puedeAnular' => in_array($merma->estado, ['pendiente', 'confirmada'], true) && $this->acceso->permite($request->user(), 'inventario', 'd', $sucursal->id),
        ]);
    }

    public function confirmar(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('module', ['inventario', 'u']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $this->service->confirmar($id, $sucursal, $request->user());
        return redirect()->route('inventario-almacen.mermas.show', $id)->with('status', 'Merma confirmada y ajuste de salida aplicado.')->with('status_type', 'success');
    }

    public function anular(AnularDocumentoRequest $request, int $id): RedirectResponse
    {
        Gate::authorize('module', ['inventario', 'd']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $this->service->anular($id, $sucursal, $request->user(), $request->validated('motivo'));
        return redirect()->route('inventario-almacen.mermas.show', $id)->with('status', 'Merma anulada.')->with('status_type', 'success');
    }

    private function sucursal(Request $request): ?Sucursal
    {
        $id = (int) $request->session()->get('sucursal_id');
        if (! $id || ! $this->acceso->pertenece($request->user(), $id)) return null;
        return Sucursal::query()->whereKey($id)->where('activo', true)->first();
    }
}
