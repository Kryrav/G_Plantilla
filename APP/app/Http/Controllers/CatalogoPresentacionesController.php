<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\ProductoPresentacion;
use App\Services\AccesoUsuario;
use App\Services\CatalogoPresentaciones;
use App\Services\CodigoBarraCatalogo;
use App\Services\Parametros;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogoPresentacionesController extends Controller
{
    private const MODULO = 'catalogo-presentaciones';

    public function __construct(
        private CatalogoPresentaciones $presentaciones,
        private AccesoUsuario $acceso,
        private Parametros $parametros,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('module', [self::MODULO]);

        return $this->panel($request);
    }

    public function form(Request $request, ?int $id = null): View
    {
        $this->autorizar($request, $id === null ? 'w' : 'u');
        $registro = $id === null ? null : $this->presentaciones->registro($id);

        return $this->panel($request, ['registro' => $registro]);
    }

    public function save(Request $request, ?int $id = null): RedirectResponse
    {
        $this->autorizar($request, $id === null ? 'w' : 'u');
        $registro = $id === null ? null : $this->presentaciones->registro($id);
        $contexto = $this->contexto($request);
        $datos = $request->validate($this->presentaciones->reglas($registro), [
            'unidades_por_presentacion.between' => 'Ingresa una conversión entre 0,001 y 999.999.999.999,999.',
            'codigo_barras.unique' => CodigoBarraCatalogo::DUPLICADO,
        ]);
        $this->presentaciones->guardar($datos, $registro);
        $destino = $contexto ?: ['producto' => $registro->id_producto ?? $datos['id_producto']];

        return redirect()->route(self::MODULO.'.index', $destino)->with('status', 'Cambios guardados.')->with('status_type', 'success');
    }

    public function estado(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('module', [self::MODULO]);
        $activo = (bool) $request->validate(['activo' => ['required', 'boolean']])['activo'];
        $this->autorizar($request, $activo ? 'u' : 'd');
        $contexto = $this->contexto($request);
        $this->presentaciones->cambiarEstado($id, $activo);

        return redirect()->route(self::MODULO.'.index', $contexto)
            ->with('status', $activo ? 'Registro activado.' : 'Registro desactivado.')->with('status_type', 'success');
    }

    private function panel(Request $request, ?array $modal = null): View
    {
        $contexto = $this->contexto($request);
        $filtros = Arr::except($contexto, ['page']);
        $registros = $this->presentaciones->listado($filtros)->withPath(route(self::MODULO.'.index'));
        if ($modal !== null) {
            /** @var ?ProductoPresentacion $registro */
            $registro = $modal['registro'];
            $seleccion = $registro?->id_producto ?? ($filtros['producto'] ?? null);
            $modal['producto'] = $seleccion ? Producto::findOrFail($seleccion) : null;
            $modal['productos'] = $registro ? collect() : Producto::where('activo', true)->orderBy('nombre')
                ->get(['id_producto', 'nombre', 'unidad_base', 'precio_venta']);
        }
        $productoFiltrado = isset($filtros['producto']) && Gate::allows('module', ['catalogo-productos'])
            ? (int) $filtros['producto'] : null;

        return view('catalogo.presentaciones.index', [
            'registros' => $registros, 'resumen' => $this->presentaciones->resumen($filtros),
            'productosFiltro' => $this->presentaciones->productosFiltro($productoFiltrado),
            'contexto' => $contexto, 'filtros' => $filtros, 'modal' => $modal, 'modos' => CatalogoPresentaciones::MODOS,
            'puedeCrear' => $this->puede($request, 'w'),
            'puedeEditar' => $this->puede($request, 'u'),
            'puedeDesactivar' => $this->puede($request, 'd'),
            'moduloNavegacion' => self::MODULO,
            'commercialTheme' => $this->parametros->valor('interfaz.tema_comercial') === 'naraservices' ? 'naraservices' : 'original',
        ]);
    }

    private function contexto(Request $request): array
    {
        return array_filter(validator($request->query(), [
            'q' => ['nullable', 'string', 'max:150'],
            'estado' => ['nullable', 'in:activo,inactivo'],
            'producto' => ['nullable', 'integer', 'min:1'],
            'modo' => ['nullable', Rule::in(array_keys(CatalogoPresentaciones::MODOS))],
            'page' => ['nullable', 'integer', 'min:1'],
        ])->validate(), fn ($valor) => filled($valor));
    }

    private function autorizar(Request $request, string $permiso): void
    {
        Gate::authorize('module', [self::MODULO]);
        abort_unless($this->puede($request, $permiso), 403);
    }

    private function puede(Request $request, string $permiso): bool
    {
        return $this->acceso->alcance($request->user(), self::MODULO, $permiso) === 'global';
    }
}
