<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\CatalogoProductos;
use App\Services\ConsultaCatalogoInventario;
use App\Services\Parametros;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogoProductosController extends Controller
{
    private const MODULO = 'catalogo-productos';

    private const INVENTARIO = ['stock' => 'Existencias', 'lotes' => 'Lotes', 'kardex' => 'Kardex'];

    public function __construct(
        private CatalogoProductos $catalogo,
        private ConsultaCatalogoInventario $inventario,
        private AccesoUsuario $acceso,
        private Parametros $parametros,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('module', [self::MODULO]);
        $seccion = $request->query('seccion', 'productos');
        $entidades = array_map(fn ($definicion) => $definicion[2], CatalogoProductos::ENTIDADES);
        $secciones = $entidades + self::INVENTARIO;
        abort_unless(is_string($seccion) && isset($secciones[$seccion]), 404);
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'estado' => ['nullable', Rule::in(['activo', 'inactivo'])],
            'producto' => ['nullable', 'integer', 'min:1'],
            'categoria' => ['nullable', 'integer', 'min:1'],
            'tipo' => ['nullable', Rule::in(array_keys(ConsultaCatalogoInventario::TIPOS))],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', ...($request->filled('desde') ? ['after_or_equal:desde'] : [])],
        ]);
        $esCatalogo = isset($entidades[$seccion]);
        $sucursal = null;
        if (! $esCatalogo) {
            abort_if($this->acceso->alcance($request->user(), self::MODULO) === 'propio', 403);
            $id = (int) $request->session()->get('sucursal_id');
            if ($id && $this->acceso->pertenece($request->user(), $id)) {
                $sucursal = Sucursal::find($id);
            }
        }
        $registros = $esCatalogo
            ? $this->catalogo->listado($seccion, $filtros)
            : ($sucursal ? $this->inventario->listado($seccion, $sucursal, $filtros) : null);

        return view('catalogo.index', [
            'entidades' => $entidades, 'secciones' => $secciones, 'seccion' => $seccion, 'esCatalogo' => $esCatalogo,
            'sucursal' => $sucursal, 'registros' => $registros, 'filtros' => $filtros,
            'categorias' => $seccion === 'productos' ? $this->catalogo->opciones('categorias', 'id_categoria', $filtros['categoria'] ?? null) : [],
            'productoFiltrado' => $seccion === 'presentaciones' && isset($filtros['producto'])
                ? $this->catalogo->consulta('productos')->where('id_producto', $filtros['producto'])->value('nombre') : null,
            'tiposMovimiento' => ConsultaCatalogoInventario::TIPOS,
            'puedeCrear' => $this->acceso->alcance($request->user(), self::MODULO, 'w') === 'global',
            'puedeEditar' => $this->acceso->alcance($request->user(), self::MODULO, 'u') === 'global',
            'puedeDesactivar' => $this->acceso->alcance($request->user(), self::MODULO, 'd') === 'global',
            'commercialTheme' => $this->tema(),
        ]);
    }

    public function form(Request $request, string $entidad, ?int $id = null): View
    {
        $this->autorizar($request, $id ? 'u' : 'w');
        $registro = $id ? $this->catalogo->registro($entidad, $id) : null;
        $producto = null;
        if ($entidad === 'presentaciones' && ($registro || $request->filled('producto'))) {
            $consulta = $registro ? [] : $request->validate(['producto' => ['required', 'integer', 'min:1']]);
            $producto = $this->catalogo->registro('productos', (int) ($registro->id_producto ?? $consulta['producto']));
        }
        $opciones = $entidad === 'productos' ? [
            'id_categoria' => $this->catalogo->opciones('categorias', 'id_categoria', $registro->id_categoria ?? null),
            'id_proveedor_preferente' => $this->catalogo->opciones('proveedores', 'id_proveedor', $registro->id_proveedor_preferente ?? null),
            'unidad_base' => $this->catalogo->opciones('unidades', 'codigo', $registro->unidad_base ?? null),
        ] : [];
        if ($entidad === 'presentaciones' && ! $registro) {
            $opciones['id_producto'] = $this->catalogo->opciones('productos', 'id_producto');
        }

        return view('catalogo.form', [
            'entidad' => $entidad, 'registro' => $registro, 'id' => $id, 'producto' => $producto, 'opciones' => $opciones,
            'unidadFija' => $entidad === 'productos' && $id && $this->catalogo->tieneHistorial($id),
            'titulo' => CatalogoProductos::ENTIDADES[$entidad][3], 'commercialTheme' => $this->tema(),
        ]);
    }

    public function save(Request $request, string $entidad, ?int $id = null): RedirectResponse
    {
        $this->autorizar($request, $id ? 'u' : 'w');
        $registro = $id ? $this->catalogo->registro($entidad, $id) : null;
        $datos = $request->validate($this->catalogo->reglas($entidad, $registro));
        $this->catalogo->guardar($entidad, $datos, $id);

        return $this->redirigir($entidad, 'Cambios guardados.', $registro->id_producto ?? $datos['id_producto'] ?? null);
    }

    public function estado(Request $request, string $entidad, int $id): RedirectResponse
    {
        Gate::authorize('module', [self::MODULO]);
        $input = $request->validate(['activo' => ['required', 'boolean']]);
        $activo = (bool) $input['activo'];
        $this->autorizar($request, $activo ? 'u' : 'd');
        $this->catalogo->cambiarEstado($entidad, $id, $activo);

        return $this->redirigir($entidad, $activo ? 'Registro activado.' : 'Registro desactivado.');
    }

    private function autorizar(Request $request, string $permiso): void
    {
        Gate::authorize('module', [self::MODULO]);
        abort_unless($this->acceso->alcance($request->user(), self::MODULO, $permiso) === 'global', 403);
    }

    private function redirigir(string $seccion, string $mensaje, ?int $producto = null): RedirectResponse
    {
        $parametros = ['seccion' => $seccion];
        if ($seccion === 'presentaciones' && $producto) {
            $parametros['producto'] = $producto;
        }

        return redirect()->route('catalogo-productos.index', $parametros)->with('status', $mensaje)->with('status_type', 'success');
    }

    private function tema(): string
    {
        return $this->parametros->valor('interfaz.tema_comercial') === 'naraservices' ? 'naraservices' : 'original';
    }
}
