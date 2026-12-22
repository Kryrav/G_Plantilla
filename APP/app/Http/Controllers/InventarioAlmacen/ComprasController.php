<?php

namespace App\Http\Controllers\InventarioAlmacen;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventarioAlmacen\AnularDocumentoRequest;
use App\Http\Requests\InventarioAlmacen\GuardarCompraRequest;
use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\InventarioAlmacen\CompraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ComprasController extends Controller
{
    public function __construct(private CompraService $service, private AccesoUsuario $acceso) {}

    public function index(Request $request): View
    {
        Gate::authorize('module', ['abastecimiento']);
        $sucursal = $this->sucursal($request);
        $alcance = $sucursal ? ($this->acceso->alcance($request->user(), 'abastecimiento') ?? 'sucursal') : null;
        $filtros = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'estado' => ['nullable', 'in:registrada,parcial,recibida,anulada']]);
        return view('inventario-almacen.compras.index', [
            'sucursal' => $sucursal,
            'compras' => $sucursal ? $this->service->listar($sucursal, $filtros, $request->user(), $alcance) : collect(),
            'filtros' => $filtros,
            'puedeCrear' => $sucursal && $this->acceso->permite($request->user(), 'abastecimiento', 'w', $sucursal->id),
            'puedeAnular' => $sucursal && $this->acceso->permite($request->user(), 'abastecimiento', 'd', $sucursal->id),
            'puedeVerCostos' => $sucursal ? $this->puedeVerCostos($request) : false,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('module', ['abastecimiento', 'w']);
        $sucursal = $this->sucursalOrFail($request);
        if (! $this->acceso->permite($request->user(), 'abastecimiento', 'w', $sucursal->id)) {
            abort(403);
        }
        $proveedorId = $request->integer('id_proveedor') ?: null;
        $presentaciones = $this->service->presentacionesActivas();
        $presentacionesJs = $presentaciones->map(fn ($pr) => [
            'id' => (int) $pr->id,
            'id_producto' => (int) $pr->id_producto,
            'producto' => $pr->producto,
            'presentacion' => $pr->presentacion,
            'unidades_por_presentacion' => (string) $pr->unidades_por_presentacion,
            'unidad_base' => $pr->unidad_base,
            'requiere_lote' => (bool) $pr->requiere_lote,
            'requiere_vencimiento' => (bool) $pr->requiere_vencimiento,
            'costo_referencial' => $pr->costo_referencial !== null ? (string) $pr->costo_referencial : null,
        ])->values();
        return view('inventario-almacen.compras.form', [
            'sucursal' => $sucursal,
            'compra' => null,
            'detalles' => collect(),
            'proveedores' => $this->service->proveedoresActivos(),
            'presentaciones' => $presentaciones,
            'presentacionesJs' => $presentacionesJs,
            'datosProveedor' => $proveedorId ? $this->service->datosProveedor($proveedorId) : null,
            'proveedorId' => $proveedorId,
            'hoy' => now($sucursal->zona_horaria ?? config('app.timezone'))->format('Y-m-d'),
            'clave' => (string) Str::uuid(),
        ]);
    }

    public function datosProveedor(Request $request): \Illuminate\Http\JsonResponse
    {
        Gate::authorize('module', ['abastecimiento']);
        $id = $request->integer('proveedor');
        if (! $id) return response()->json(['presentaciones'=>[], 'habituales'=>[], 'costos'=>[], 'productos_proveedor'=>[]]);
        return response()->json($this->service->datosProveedor($id));
    }

    public function store(GuardarCompraRequest $request): RedirectResponse
    {
        $sucursal = $this->sucursalOrFail($request);
        if (! $this->acceso->permite($request->user(), 'abastecimiento', 'w', $sucursal->id)) {
            abort(403);
        }
        $id = $this->service->crear($request->validated(), $sucursal, $request->user());
        return redirect()->route('inventario-almacen.compras.show', $id)
            ->with('status', 'Compra registrada correctamente.')
            ->with('status_type', 'success');
    }

    public function show(Request $request, int $id): View
    {
        Gate::authorize('module', ['abastecimiento']);
        $sucursal = $this->sucursalOrFail($request);
        $alcance = $this->acceso->alcance($request->user(), 'abastecimiento') ?? 'sucursal';
        $compra = $this->service->obtener($sucursal, $id, $request->user(), $alcance);
        $puedeAnular = $compra->estado !== 'anulada'
            && $this->acceso->permite($request->user(), 'abastecimiento', 'd', $sucursal->id, (int) $compra->registrado_por);
        $puedeRecibir = in_array($compra->estado, ['registrada', 'parcial'], true)
            && $this->acceso->permite($request->user(), 'abastecimiento', 'w', $sucursal->id);
        return view('inventario-almacen.compras.show', [
            'sucursal' => $sucursal,
            'compra' => $compra,
            'detalles' => $this->service->detalles($id),
            'puedeAnular' => $puedeAnular,
            'puedeRecibir' => $puedeRecibir,
            'puedeVerCostos' => $this->puedeVerCostos($request, (int) $compra->registrado_por),
        ]);
    }

    public function anular(AnularDocumentoRequest $request, int $id): RedirectResponse
    {
        $sucursal = $this->sucursalOrFail($request);
        $alcance = $this->acceso->alcance($request->user(), 'abastecimiento', 'd') ?? 'sucursal';
        $compra = $this->service->obtener($sucursal, $id, $request->user(), $alcance);
        if (! $this->acceso->permite($request->user(), 'abastecimiento', 'd', $sucursal->id, (int) $compra->registrado_por)) {
            abort(403);
        }
        $this->service->anular($id, $sucursal, $request->user(), $request->validated('motivo'), $alcance);
        return redirect()->route('inventario-almacen.compras.show', $id)
            ->with('status', 'Compra anulada.')
            ->with('status_type', 'success');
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
        $alcance = $this->acceso->alcance($request->user(), 'abastecimiento');
        return in_array($alcance, ['sucursal', 'global'], true)
            || ($alcance === 'propio' && $owner !== null && (int) $request->user()->getKey() === $owner);
    }
}