<?php

namespace App\Http\Controllers;

use App\Models\UnidadMedida;
use App\Services\AccesoUsuario;
use App\Services\CatalogoUnidades;
use App\Services\Parametros;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CatalogoUnidadesController extends Controller
{
    private const MODULO = 'catalogo-unidades';

    public function __construct(private CatalogoUnidades $unidades, private AccesoUsuario $acceso, private Parametros $parametros) {}

    public function index(Request $request): View
    {
        Gate::authorize('module', [self::MODULO]);
        $filtros = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'estado' => ['nullable', 'in:activo,inactivo']]);

        return view('catalogo.index', $this->datosVista() + [
            'tituloArea' => 'Unidades de medida', 'secciones' => ['unidades' => 'Unidades de medida'],
            'seccion' => 'unidades', 'esCatalogo' => true, 'clave' => 'id_unidad', 'sucursal' => null,
            'registros' => $this->unidades->listado($filtros)->withPath(route(self::MODULO.'.index')),
            'filtros' => $filtros, 'puedeCrear' => $this->puede($request, 'w'),
            'puedeEditar' => $this->puede($request, 'u'), 'puedeDesactivar' => $this->puede($request, 'd'),
        ]);
    }

    public function form(Request $request, ?int $id = null): View
    {
        $this->autorizar($request, $id === null ? 'w' : 'u');

        return view('catalogo.form', $this->datosVista() + [
            'entidad' => 'unidades', 'titulo' => 'Unidad de medida',
            'id' => $id, 'registro' => $id === null ? null : UnidadMedida::findOrFail($id),
        ]);
    }

    public function save(Request $request, ?int $id = null): RedirectResponse
    {
        $this->autorizar($request, $id === null ? 'w' : 'u');
        $unidad = $id === null ? null : UnidadMedida::findOrFail($id);
        $this->unidades->guardar($request->validate($this->unidades->reglas($unidad)), $id);

        return redirect()->route(self::MODULO.'.index')->with('status', 'Cambios guardados.')->with('status_type', 'success');
    }

    public function estado(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('module', [self::MODULO]);
        $activo = (bool) $request->validate(['activo' => ['required', 'boolean']])['activo'];
        $this->autorizar($request, $activo ? 'u' : 'd');
        $this->unidades->cambiarEstado($id, $activo);

        return redirect()->route(self::MODULO.'.index')->with('status', $activo ? 'Registro activado.' : 'Registro desactivado.')
            ->with('status_type', 'success');
    }

    private function datosVista(): array
    {
        return [
            'rutaIndice' => self::MODULO.'.index', 'rutaRecurso' => self::MODULO,
            'parametrosRecurso' => [], 'moduloNavegacion' => self::MODULO, 'unidadFija' => false,
            'commercialTheme' => $this->parametros->valor('interfaz.tema_comercial') === 'naraservices' ? 'naraservices' : 'original',
        ];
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
