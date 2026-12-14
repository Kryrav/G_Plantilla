<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\AccesoUsuario;
use App\Services\Auditoria;
use App\Services\Parametros;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProveedoresController extends Controller
{
    public function __construct(private AccesoUsuario $acceso, private Auditoria $auditoria, private Parametros $parametros) {}

    public function index(Request $request): View
    {
        Gate::authorize('module', ['proveedores']);
        $filtros = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'estado' => ['nullable', 'in:activo,inactivo']]);
        $buscar = $filtros['q'] ?? null;
        $registros = Proveedor::query()
            ->when(filled($buscar), fn (Builder $consulta) => $consulta->where(fn (Builder $campos) => $campos
                ->where('razon_social', 'like', '%'.$buscar.'%')->orWhere('ruc', 'like', '%'.$buscar.'%')->orWhere('nombre_contacto', 'like', '%'.$buscar.'%')))
            ->when(isset($filtros['estado']), fn (Builder $consulta) => $consulta->where('activo', $filtros['estado'] === 'activo'))
            ->orderBy('razon_social')->orderBy('id_proveedor')->paginate(20)->withPath(route('proveedores.index'))->withQueryString();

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

    public function save(Request $request, ?int $id = null): RedirectResponse
    {
        $this->autorizar($request, $id === null ? 'w' : 'u');
        if ($id !== null) {
            Proveedor::findOrFail($id);
        }
        $datos = $request->validate([
            'ruc' => ['required', 'string', 'max:20', Rule::unique(Proveedor::class, 'ruc')->ignore($id, 'id_proveedor')],
            'razon_social' => ['required', 'string', 'max:200'], 'nombre_contacto' => ['nullable', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:20'], 'correo' => ['nullable', 'email', 'max:100'],
            'direccion' => ['nullable', 'string', 'max:2000'],
        ]);
        DB::transaction(function () use ($id, $datos): void {
            $proveedor = $id === null ? new Proveedor : Proveedor::query()->lockForUpdate()->findOrFail($id);
            $proveedor->fill($datos)->save();
            $this->auditoria->registrar('catalogo.'.($id === null ? 'crear' : 'actualizar'),
                'proveedor:'.$proveedor->getKey(), ['campos' => array_keys($datos)]);
        }, 3);

        return redirect()->route('proveedores.index')->with('status', 'Cambios guardados.')->with('status_type', 'success');
    }

    public function estado(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('module', ['proveedores']);
        $activo = (bool) $request->validate(['activo' => ['required', 'boolean']])['activo'];
        $this->autorizar($request, $activo ? 'u' : 'd');
        DB::transaction(function () use ($id, $activo): void {
            $proveedor = Proveedor::query()->lockForUpdate()->findOrFail($id);
            if ($proveedor->activo === $activo) {
                return;
            }
            if (! $activo && Producto::where('id_proveedor_preferente', $id)->where('activo', true)->exists()) {
                throw ValidationException::withMessages(['activo' => 'El registro está asignado a productos activos. Reasígnalos o desactívalos primero.']);
            }
            $proveedor->update(['activo' => $activo]);
            $this->auditoria->registrar('catalogo.'.($activo ? 'activar' : 'desactivar'), 'proveedor:'.$id, ['activo' => $activo]);
        }, 3);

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
        Gate::authorize('module', ['proveedores']);
        abort_unless($this->puede($request, $permiso), 403);
    }

    private function puede(Request $request, string $permiso): bool
    {
        return $this->acceso->alcance($request->user(), 'proveedores', $permiso) === 'global';
    }
}
