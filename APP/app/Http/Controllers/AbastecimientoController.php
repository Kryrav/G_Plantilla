<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Services\Abastecimiento;
use App\Services\AccesoUsuario;
use App\Services\Parametros;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AbastecimientoController extends Controller
{
    private const SECCIONES = ['compras' => 'Compras', 'recepciones' => 'Recepciones de inventario'];

    public function __construct(
        private Abastecimiento $abastecimiento,
        private AccesoUsuario $acceso,
        private Parametros $parametros,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('module', [Abastecimiento::MODULO]);
        $tipo = $request->query('seccion', 'compras');
        abort_unless(is_string($tipo) && isset(self::SECCIONES[$tipo]), 404);
        $estados = $tipo === 'compras' ? Abastecimiento::ESTADOS : array_intersect_key(Abastecimiento::ESTADOS, array_flip(['registrada', 'anulada']));
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'estado' => ['nullable', Rule::in(array_keys($estados))],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', ...($request->filled('desde') ? ['after_or_equal:desde'] : [])],
        ]);
        $sucursal = $this->sucursal($request);
        $alcance = $this->acceso->alcance($request->user(), Abastecimiento::MODULO);

        return view('abastecimiento.index', [
            'tipo' => $tipo, 'secciones' => self::SECCIONES, 'filtros' => $filtros, 'sucursal' => $sucursal, 'estados' => $estados,
            'documentos' => $sucursal ? $this->abastecimiento->listado($tipo, $sucursal, $request->user(), $alcance, $filtros) : null,
            'puedeCrear' => $sucursal && $this->acceso->alcance($request->user(), Abastecimiento::MODULO, 'w'),
            'puedeConsultarExistencias' => in_array($this->acceso->alcance($request->user(), 'catalogo-productos'), ['sucursal', 'global'], true),
            'commercialTheme' => $this->tema(),
        ]);
    }

    public function show(Request $request, string $tipo, int $id): View
    {
        [$sucursal, $alcance] = $this->autorizar($request);
        $documento = $this->abastecimiento->documento($tipo, $id, $sucursal, $request->user(), $alcance);
        $esCompra = $tipo === 'compras';
        $lineas = $esCompra ? $this->abastecimiento->lineasCompra($id) : $this->abastecimiento->lineasRecepcion($id);
        $recepciones = $esCompra ? $this->abastecimiento->consulta('recepciones', $sucursal, $request->user(), $alcance)
            ->where('d.id_compra', $id)->orderByDesc('d.fecha_entrada')->orderByDesc('d.id_entrada')->paginate(20) : null;
        $compra = ! $esCompra && $documento->id_compra
            ? $this->abastecimiento->consulta('compras', $sucursal, $request->user(), $alcance)->where('d.id_compra', $documento->id_compra)->first()
            : null;

        return view('abastecimiento.show', [
            'tipo' => $tipo, 'documento' => $documento, 'id' => $id, 'sucursal' => $sucursal, 'lineas' => $lineas,
            'recepciones' => $recepciones, 'compra' => $compra, 'estados' => Abastecimiento::ESTADOS,
            'puedeRecibir' => $esCompra && in_array($documento->estado, ['registrada', 'parcial'], true)
                && $this->permite($request, 'w', $documento->registrado_por),
            'puedeAnular' => $documento->estado !== 'anulada'
                && $this->permite($request, 'd', $esCompra ? $documento->registrado_por : $documento->id_persona),
            'commercialTheme' => $this->tema(),
        ]);
    }

    public function create(Request $request, string $tipo): View
    {
        [$sucursal, $alcance] = $this->autorizar($request, 'w');
        $filtros = $request->validate(['compra' => ['nullable', 'integer', 'min:1']]);
        $compra = $tipo === 'recepciones' && isset($filtros['compra'])
            ? $this->abastecimiento->documento('compras', (int) $filtros['compra'], $sucursal, $request->user(), $alcance)
            : null;
        abort_if($compra && ! in_array($compra->estado, ['registrada', 'parcial'], true), 409, 'La compra ya fue recibida o anulada.');
        $presentaciones = $this->abastecimiento->presentaciones();
        $pendientes = collect();
        if ($compra) {
            $pendientes = $this->abastecimiento->lineasCompra($compra->id_compra)->filter(fn (object $linea) => $linea->pendiente->isPositive());
            $presentaciones->whereIn('pp.id', $pendientes->pluck('id_producto_presentacion'));
        }

        return view('abastecimiento.form', [
            'tipo' => $tipo, 'sucursal' => $sucursal, 'compra' => $compra, 'pendientes' => $pendientes,
            'proveedores' => $compra ? collect() : $this->abastecimiento->proveedores()->orderBy('razon_social')->get(['id_proveedor', 'razon_social', 'ruc']),
            'presentaciones' => $presentaciones->orderBy('p.nombre')->orderBy('pp.nombre')->get()->keyBy('id'),
            'clave' => (string) Str::uuid(), 'hoy' => now($sucursal->zona_horaria)->toDateString(), 'commercialTheme' => $this->tema(),
        ]);
    }

    public function store(Request $request, string $tipo): RedirectResponse
    {
        [$sucursal, $alcance] = $this->autorizar($request, 'w');
        $esRecepcion = $tipo === 'recepciones';
        $vinculada = $esRecepcion && $request->filled('id_compra');
        $reglas = [
            'sucursal' => ['required', 'integer', Rule::in([$sucursal->id])],
            'clave' => ['required', 'uuid'],
            'id_compra' => [$vinculada ? 'required' : 'prohibited', 'integer', 'min:1'],
            'id_proveedor' => [$vinculada ? 'prohibited' : 'required', 'integer', 'min:1'],
            'numero_documento' => ['nullable', 'string', 'max:50'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'lineas' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'lineas.*' => ['required', $vinculada ? 'array:id_detalle_compra,cantidad,lote,vencimiento'
                : ($esRecepcion ? 'array:id_presentacion,cantidad,costo,lote,vencimiento' : 'array:id_presentacion,cantidad,costo')],
            'lineas.*.cantidad' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:999999999999.999'],
        ];
        if ($vinculada) {
            $reglas['lineas.*.id_detalle_compra'] = ['required', 'integer', 'min:1'];
        } else {
            $reglas['lineas.*.id_presentacion'] = ['required', 'integer', 'min:1', ...($esRecepcion ? [] : ['distinct'])];
            $reglas['lineas.*.costo'] = ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'];
        }
        if ($esRecepcion) {
            $reglas['lineas.*.lote'] = ['nullable', 'string', 'max:50'];
            $reglas['lineas.*.vencimiento'] = ['nullable', 'date_format:Y-m-d'];
        }
        $datos = $request->validate($reglas, [
            'sucursal.in' => 'La sucursal activa cambió. Abre un formulario nuevo para registrarlo.',
            'lineas.*.id_presentacion.distinct' => 'Consolida la cantidad de la misma presentación en un solo renglón de compra.',
        ], [
            'id_proveedor' => 'proveedor', 'lineas.*.id_presentacion' => 'presentación', 'lineas.*.cantidad' => 'cantidad',
            'lineas.*.id_detalle_compra' => 'renglón de compra', 'lineas.*.costo' => 'costo por presentación',
            'lineas.*.lote' => 'lote', 'lineas.*.vencimiento' => 'fecha de vencimiento',
        ]);
        $id = $this->abastecimiento->registrar($tipo, $datos, $sucursal, $request->user(), $alcance);

        return redirect()->route('abastecimiento.show', [$tipo, $id])
            ->with('status', $esRecepcion ? 'Recepción aplicada al inventario.' : 'Compra registrada. Ya puedes recibir su mercadería.')
            ->with('status_type', 'success');
    }

    public function destroy(Request $request, string $tipo, int $id): RedirectResponse
    {
        [$sucursal, $alcance] = $this->autorizar($request, 'd');
        $datos = $request->validate([
            'sucursal' => ['required', 'integer', Rule::in([$sucursal->id])],
            'motivo' => ['required', 'string', 'min:3', 'max:250'],
        ]);
        $this->abastecimiento->anular($tipo, $id, $datos['motivo'], $sucursal, $request->user(), $alcance);

        return redirect()->route('abastecimiento.show', [$tipo, $id])->with('status', 'Documento anulado.')->with('status_type', 'success');
    }

    private function autorizar(Request $request, string $permiso = 'r'): array
    {
        Gate::authorize('module', [Abastecimiento::MODULO]);
        $alcance = $this->acceso->alcance($request->user(), Abastecimiento::MODULO, $permiso);
        abort_unless($alcance, 403);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');

        return [$sucursal, $alcance];
    }

    private function permite(Request $request, string $permiso, int $registradoPor): bool
    {
        $alcance = $this->acceso->alcance($request->user(), Abastecimiento::MODULO, $permiso);

        return $alcance && ($alcance !== 'propio' || (int) $request->user()->getKey() === $registradoPor);
    }

    private function sucursal(Request $request): ?Sucursal
    {
        $id = (int) $request->session()->get('sucursal_id');

        return $id && $this->acceso->pertenece($request->user(), $id) ? Sucursal::whereKey($id)->where('activo', true)->first() : null;
    }

    private function tema(): string
    {
        return $this->parametros->valor('interfaz.tema_comercial') === 'naraservices' ? 'naraservices' : 'original';
    }
}
