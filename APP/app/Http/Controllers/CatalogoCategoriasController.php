<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\CatalogoCategorias;
use App\Services\Parametros;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CatalogoCategoriasController extends Controller
{
    public const MODULO = 'catalogo-categorias';

    public function __construct(
        private CatalogoCategorias $categorias,
        private AccesoUsuario $acceso,
        private Parametros $parametros,
    ) {}

    public function index(Request $request): View
    {
        return $this->panel($request);
    }

    public function form(Request $request, ?int $id = null): View
    {
        $this->autorizar($request, $id === null ? 'w' : 'u');
        $registro = $id === null ? null : $this->categorias->registro($id);
        abort_if($id !== null && ! $registro, 404);

        return $this->panel($request, ['registro' => $registro]);
    }

    public function save(Request $request, ?int $id = null): RedirectResponse
    {
        $this->autorizar($request, $id === null ? 'w' : 'u');
        abort_if($id !== null && ! $this->categorias->registro($id), 404);
        $datos = $request->validate($this->categorias->reglas($id), ['nombre.unique' => 'Ya existe una categoría con ese nombre.']);
        $contexto = $this->contexto($request);
        $this->categorias->guardar($datos, $id);

        return redirect()->route(self::MODULO.'.index', $contexto)->with('status', 'Categoría guardada.')->with('status_type', 'success');
    }

    public function estado(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('module', [self::MODULO]);
        $activo = (bool) $request->validate(['activo' => ['required', 'boolean']])['activo'];
        $this->autorizar($request, $activo ? 'u' : 'd');
        $contexto = $this->contexto($request);
        $this->categorias->cambiarEstado($id, $activo);

        return redirect()->route(self::MODULO.'.index', $contexto)
            ->with('status', $activo ? 'Categoría activada.' : 'Categoría desactivada.')->with('status_type', 'success');
    }

    private function panel(Request $request, ?array $categoriaModal = null): View
    {
        Gate::authorize('module', [self::MODULO]);
        $contexto = $this->contexto($request);
        $filtros = Arr::except($contexto, ['page']);
        $registros = $this->categorias->consulta($filtros)->orderBy('nombre')->orderBy('id_categoria')->paginate(20)->appends($filtros);
        $ids = $registros->pluck('id_categoria')->all();
        $sucursalId = (int) $request->session()->get('sucursal_id');
        $sucursal = $sucursalId && Gate::allows('module', ['catalogo-productos']) && $this->acceso->pertenece($request->user(), $sucursalId)
            ? Sucursal::find($sucursalId) : null;
        $puedeDesactivar = $this->tienePermiso($request, 'd');

        return view('catalogo.categorias.index', [
            'tituloArea' => 'Categorías',
            'rutaIndice' => self::MODULO.'.index',
            'rutaRecurso' => self::MODULO,
            'moduloNavegacion' => self::MODULO,
            'filtros' => $filtros,
            'registros' => $registros,
            'resumenCategorias' => $this->categorias->resumen(),
            'contextoCategoria' => $contexto,
            'sucursalCategorias' => $sucursal,
            'productosPorCategoria' => $sucursal ? $this->categorias->productosPorCategoria($ids, $sucursal->id) : [],
            'categoriasEnUso' => $puedeDesactivar ? $this->categorias->categoriasConProductosActivos($ids) : [],
            'puedeCrear' => $this->tienePermiso($request, 'w'),
            'puedeEditar' => $this->tienePermiso($request, 'u'),
            'puedeDesactivar' => $puedeDesactivar,
            'categoriaModal' => $categoriaModal,
            'commercialTheme' => $this->parametros->valor('interfaz.tema_comercial') === 'naraservices' ? 'naraservices' : 'original',
        ]);
    }

    private function contexto(Request $request): array
    {
        return array_filter($request->validate(CatalogoCategorias::FILTROS + ['page' => ['nullable', 'integer', 'min:1']]),
            fn ($valor) => filled($valor));
    }

    private function autorizar(Request $request, string $permiso): void
    {
        Gate::authorize('module', [self::MODULO]);
        abort_unless($this->tienePermiso($request, $permiso), 403);
    }

    private function tienePermiso(Request $request, string $permiso): bool
    {
        return $this->acceso->alcance($request->user(), self::MODULO, $permiso) === 'global';
    }
}
