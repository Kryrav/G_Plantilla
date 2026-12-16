<?php

namespace App\Http\Controllers\InventarioAlmacen;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventarioAlmacen\AnularDocumentoRequest;
use App\Http\Requests\InventarioAlmacen\GuardarRecepcionRequest;
use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\InventarioAlmacen\RecepcionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RecepcionesController extends Controller
{
    public function __construct(private RecepcionService $service, private AccesoUsuario $acceso) {}

    public function create(Request $request): View
    {
        Gate::authorize('module', ['almacen', 'w']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $compraId = $request->integer('compra') ?: null;
        $compra = null; $lineasCompra = collect();
        if ($compraId) {
            $compra = \Illuminate\Support\Facades\DB::table('compra as c')->join('proveedor as p','p.id_proveedor','=','c.id_proveedor')
                ->where('c.id_compra',$compraId)->where('c.id_sucursal',$sucursal->id)
                ->select('c.*','p.razon_social as proveedor')->first();
            abort_unless($compra, 404);
            if (! in_array($compra->estado, ['registrada','parcial'], true)) abort(409, 'La compra ya fue recibida o anulada.');
            $lineasCompra = $this->service->lineasCompraPendientes($compraId)->filter(fn($l)=> (float)$l->cantidad_pendiente > 0)->values();
        }
        return view('inventario-almacen.recepciones.form', [
            'sucursal' => $sucursal,
            'compra' => $compra,
            'lineasCompra' => $lineasCompra,
            'comprasPendientes' => $this->service->comprasPendientes($sucursal),
            'proveedores' => $this->service->proveedoresActivos(),
            'presentaciones' => $this->service->presentacionesActivas(),
            'hoy' => now($sucursal->zona_horaria ?? config('app.timezone'))->toDateString(),
        ]);
    }

    public function store(GuardarRecepcionRequest $request): RedirectResponse
    {
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $id = $this->service->registrar($request->validated(), $sucursal, $request->user());
        return redirect()->route('inventario-almacen.recepciones.show', $id)->with('status', 'Recepción registrada y stock proyectado.')->with('status_type', 'success');
    }

    public function show(Request $request, int $id): View
    {
        Gate::authorize('module', ['almacen']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $doc = $this->service->obtener($sucursal, $id);
        return view('inventario-almacen.recepciones.show', [
            'sucursal' => $sucursal,
            'doc' => $doc,
            'detalles' => $this->service->detalles($id),
            'puedeAnular' => $doc->estado !== 'anulada' && $this->acceso->permite($request->user(), 'almacen', 'd', $sucursal->id),
        ]);
    }

    public function anular(AnularDocumentoRequest $request, int $id): RedirectResponse
    {
        Gate::authorize('module', ['almacen', 'd']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $this->service->anular($id, $sucursal, $request->user(), $request->validated('motivo'));
        return redirect()->route('inventario-almacen.recepciones.show', $id)->with('status', 'Recepción anulada (movimientos revertidos).')->with('status_type', 'success');
    }

    private function sucursal(Request $request): ?Sucursal
    {
        $id = (int) $request->session()->get('sucursal_id');
        if (! $id || ! $this->acceso->pertenece($request->user(), $id)) return null;
        return Sucursal::query()->whereKey($id)->where('activo', true)->first();
    }
}
