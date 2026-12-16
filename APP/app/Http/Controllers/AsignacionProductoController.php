<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\AsignacionesCatalogo;
use App\Services\Parametros;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AsignacionProductoController extends Controller
{
    public function __construct(private AccesoUsuario $acceso, private AsignacionesCatalogo $asignaciones) {}

    public function index(Request $request, Parametros $parametros): View
    {
        $sucursal = $this->sucursalAutorizada($request);
        $filtros = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $verSaldo = Gate::allows('module', ['inventario']);

        return view('catalogo.productos.asignaciones', [
            'sucursal' => $sucursal,
            'registros' => $this->asignaciones->listado($sucursal, $filtros['q'] ?? null),
            'resumen' => $this->asignaciones->resumen($sucursal),
            'buscar' => $filtros['q'] ?? null,
            'verSaldo' => $verSaldo,
            'moduloNavegacion' => 'catalogo-productos',
            'commercialTheme' => $parametros->valor('interfaz.tema_comercial') === 'naraservices' ? 'naraservices' : 'original',
        ]);
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        $sucursal = $this->sucursalAutorizada($request);
        $request->validate([
            'sucursal' => ['required', 'integer', 'in:'.$sucursal->id],
            'q' => ['nullable', 'string', 'max:150'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $creada = $this->asignaciones->asignar($sucursal, $id);

        return redirect()->route('catalogo-productos.asignaciones', array_filter($request->only(['q', 'page'])))
            ->with('status', $creada ? 'Producto asignado a la sucursal.' : 'El producto ya está asignado a la sucursal.')
            ->with('status_type', 'success');
    }

    private function sucursalAutorizada(Request $request): Sucursal
    {
        $actor = $request->user();
        $id = (int) $request->session()->get('sucursal_id');
        Gate::authorize('module', ['catalogo-productos']);
        abort_unless($this->acceso->alcance($actor, 'catalogo-productos', 'u') === 'global'
            && $id && $this->acceso->pertenece($actor, $id), 403);

        return Sucursal::findOrFail($id);
    }
}
