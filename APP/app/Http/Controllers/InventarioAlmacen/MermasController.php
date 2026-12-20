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
            'id_categoria' => ['nullable', 'integer', 'min:1'],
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
        $sucursal = $this->sucursalOrFail($request);
        return view('inventario-almacen.mermas.form', [
            'sucursal' => $sucursal,
            'lotes' => $this->service->lotesDisponibles($sucursal),
            'clave' => (string) \Illuminate\Support\Str::uuid(),
        ]);
    }

    public function store(GuardarMermaRequest $request): RedirectResponse
    {
        $sucursal = $this->sucursalOrFail($request);
        $id = $this->service->crearBorrador($request->validated(), $sucursal, $request->user());
        return redirect()->route('inventario-almacen.mermas.show', $id)->with('status', 'Merma registrada como pendiente.')->with('status_type', 'success');
    }

    public function show(Request $request, int $id): View
    {
        Gate::authorize('module', ['inventario']);
        $sucursal = $this->sucursalOrFail($request);
        $merma = $this->service->obtener($sucursal, $id);
        return view('inventario-almacen.mermas.show', [
            'sucursal' => $sucursal,
            'merma' => $merma,
            'detalles' => $this->service->detalles($id),
            'puedeConfirmar' => $merma->estado === 'pendiente' && $this->acceso->permite($request->user(), 'inventario', 'u', $sucursal->id),
            'puedeAnular' => in_array($merma->estado, ['pendiente', 'confirmada'], true) && $this->acceso->permite($request->user(), 'inventario', 'd', $sucursal->id),
            'puedeVerCostos' => $this->puedeVerCostos($request, (int) ($merma->solicitado_por ?? 0)),
        ]);
    }

    public function confirmar(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('module', ['inventario', 'u']);
        $sucursal = $this->sucursalOrFail($request);
        $this->service->confirmar($id, $sucursal, $request->user());
        return redirect()->route('inventario-almacen.mermas.show', $id)->with('status', 'Merma confirmada y ajuste de salida aplicado.')->with('status_type', 'success');
    }

    public function anular(AnularDocumentoRequest $request, int $id): RedirectResponse
    {
        Gate::authorize('module', ['inventario', 'd']);
        $sucursal = $this->sucursalOrFail($request);
        $this->service->anular($id, $sucursal, $request->user(), $request->validated('motivo'));
        return redirect()->route('inventario-almacen.mermas.show', $id)->with('status', 'Merma anulada.')->with('status_type', 'success');
    }

    private function sucursal(Request $request): ?Sucursal
    {
        $id = (int) $request->session()->get('sucursal_id');
        if (! $id || ! $this->acceso->pertenece($request->user(), $id)) return null;
        return Sucursal::query()->whereKey($id)->where('activo', true)->first();
    }

    private function sucursalOrFail(Request $request): Sucursal
    {
        $s = $this->sucursal($request);
        if (! $s) abort(403, 'Selecciona una sucursal autorizada.');
        return $s;
    }

    private function puedeVerCostos(Request $request, ?int $owner = null): bool
    {
        $sucursalId = (int) $request->session()->get('sucursal_id');
        $alcance = $this->acceso->alcance($request->user(), 'inventario', 'r', $sucursalId);
        return $alcance === 'global' || ($alcance === 'propio' && $owner && (int) $owner === (int) $request->user()->getKey());
    }
}