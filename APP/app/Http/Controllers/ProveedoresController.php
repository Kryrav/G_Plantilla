<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarProveedorRequest;
use App\Models\Proveedor;
use App\Services\AccesoUsuario;
use App\Services\CatalogoProveedores;
use App\Services\Parametros;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProveedoresController extends Controller
{
    public function __construct(private AccesoUsuario $acceso, private CatalogoProveedores $proveedores, private Parametros $parametros) {}

    public function index(Request $request): View
    {
        Gate::authorize('module', ['proveedores']);
        $filtros = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'estado' => ['nullable', 'in:activo,inactivo']]);
        $registros = $this->proveedores->listado($filtros)->withPath(route('proveedores.index'));

        return view('catalogo.index', $this->datosVista() + [
            'tituloArea' => 'Proveedores', 'secciones' => ['proveedores' => 'Proveedores'], 'seccion' => 'proveedores',
            'esCatalogo' => true, 'clave' => 'id_proveedor', 'sucursal' => null, 'registros' => $registros,
            'filtros' => $filtros, 'puedeCrear' => $this->puede($request, 'w'),
            'puedeEditar' => $this->puede($request, 'u'), 'puedeDesactivar' => $this->puede($request, 'd'),
        ]);
    }

    public function form(Request $request, ?int $id = null): View
    {
        $this->autorizar($request, $id === null ? 'w' : 'u');

        return view('catalogo.form', $this->datosVista() + [
            'entidad' => 'proveedores', 'titulo' => 'Proveedor', 'id' => $id,
            'registro' => $id === null ? null : Proveedor::findOrFail($id),
        ]);
    }

    public function save(GuardarProveedorRequest $request, ?int $id = null): RedirectResponse
    {
        $this->proveedores->guardar($request->validated(), $id);

        return redirect()->route('proveedores.index')->with('status', 'Cambios guardados.')->with('status_type', 'success');
    }

    public function estado(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('module', ['proveedores']);
        $activo = (bool) $request->validate(['activo' => ['required', 'boolean']])['activo'];
        $this->autorizar($request, $activo ? 'u' : 'd');
        $this->proveedores->cambiarEstado($id, $activo);

        return redirect()->route('proveedores.index')->with('status', $activo ? 'Registro activado.' : 'Registro desactivado.')
            ->with('status_type', 'success');
    }

    private function datosVista(): array
    {
        return [
            'rutaIndice' => 'proveedores.index', 'rutaRecurso' => 'proveedores', 'parametrosRecurso' => [],
            'moduloNavegacion' => 'proveedores', 'unidadFija' => false,
            'commercialTheme' => $this->parametros->valor('interfaz.tema_comercial') === 'naraservices' ? 'naraservices' : 'original',
        ];
    }

    private function autorizar(Request $request, string $permiso): void
    {
        abort_unless($this->puede($request, $permiso), 403);
    }

    private function puede(Request $request, string $permiso): bool
    {
        return $this->acceso->puedeMantenerGlobal($request->user(), 'proveedores', $permiso);
    }
}
