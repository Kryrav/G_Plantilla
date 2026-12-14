<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\CatalogoProductos;
use App\Services\ConsultaCatalogoInventario;
use App\Services\FotoProducto;
use App\Services\HistorialPrecioCatalogo;
use App\Services\Parametros;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CatalogoProductosController extends Controller
{
    private const MODULO = 'catalogo-productos';

    public const FILTROS_LISTADO = [
        'q' => ['nullable', 'string', 'max:150'],
        'estado' => ['nullable', 'in:activo,inactivo'],
        'categoria' => ['nullable', 'integer', 'min:1'],
        'foto' => ['nullable', 'in:con,sin'],
        'stock' => ['nullable', 'in:bajo'],
        'por_pagina' => ['nullable', 'in:10,20,50'],
    ];

    private const INVENTARIO = ['stock' => 'Existencias', 'lotes' => 'Lotes', 'kardex' => 'Kardex'];

    public function __construct(
        private CatalogoProductos $catalogo,
        private ConsultaCatalogoInventario $inventario,
        private AccesoUsuario $acceso,
        private Parametros $parametros,
        private FotoProducto $fotos,
        private HistorialPrecioCatalogo $historialPrecios,
    ) {}

    public function index(Request $request, string $inicio = 'productos'): View
    {
        $altaDirecta = $request->routeIs(self::MODULO.'.create') && $request->route('entidad') === 'productos';
        $seccion = match (true) {
            $altaDirecta => 'productos',
            in_array($inicio, ['productos', 'stock'], true) => $request->query('seccion', $inicio),
            default => $inicio,
        };
        $entidades = array_map(fn ($definicion) => $definicion[2], CatalogoProductos::ENTIDADES);
        abort_unless(is_string($seccion) && isset(($entidades + self::INVENTARIO)[$seccion]), 404);
        abort_if($inicio === 'stock' && ! isset(self::INVENTARIO[$seccion]), 404);
        if ($seccion === 'categorias') {
            return app(CatalogoCategoriasController::class)->index($request);
        }

        $modulo = $this->modulo($seccion);
        Gate::authorize('module', [$modulo]);
        $esCatalogo = isset($entidades[$seccion]);
        $secciones = $esCatalogo ? [$seccion => $entidades[$seccion]] : self::INVENTARIO;
        $tituloArea = match ($modulo) {
            'inventario' => 'Control de inventario',
            'catalogo-unidades' => 'Unidades de medida',
            default => $secciones[$seccion],
        };
        $filtros = $request->validate([
            ...($seccion === 'productos' ? self::FILTROS_LISTADO : Arr::only(self::FILTROS_LISTADO, ['q', 'estado', 'categoria'])),
            'producto' => ['nullable', 'integer', 'min:1'],
            'tipo' => ['nullable', Rule::in(array_keys(ConsultaCatalogoInventario::TIPOS))],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', ...($request->filled('desde') ? ['after_or_equal:desde'] : [])],
        ]);
        $sucursal = $esCatalogo ? null : $this->sucursalInventario($request);
        $sucursalCatalogo = $seccion === 'productos' ? $this->sucursalInventario($request) : null;
        $stock = $sucursalCatalogo && Gate::allows('module', ['inventario'])
            ? $this->inventario->stockCatalogo($sucursalCatalogo) : null;
        abort_if(isset($filtros['stock']) && ! $stock, 403);

        $verPresentaciones = $seccion === 'productos' && Gate::allows('module', ['catalogo-presentaciones']);
        $registros = $esCatalogo
            ? $this->catalogo->listado($seccion, $filtros, $sucursalCatalogo?->id, $stock)
            : ($sucursal ? $this->inventario->listado($seccion, $sucursal, $filtros) : null);

        if ($seccion === 'productos') {
            $registros->through(function (object $producto): object {
                $producto->foto_url = $this->urlFoto($producto);

                return $producto;
            });
        }

        $puedeCrear = $esCatalogo && $this->acceso->alcance($request->user(), $modulo, 'w') === 'global';



        return view('catalogo.index', [
            'secciones' => $secciones, 'seccion' => $seccion, 'esCatalogo' => $esCatalogo,
            'tituloArea' => $tituloArea, 'moduloNavegacion' => $modulo, 'rutaIndice' => $modulo.'.index',
            ...($esCatalogo ? $this->rutasRecurso($seccion) : []),
            'sucursal' => $sucursal, 'registros' => $registros, 'filtros' => $filtros,
            'resumenProductos' => $seccion === 'productos' ? $this->catalogo->resumenProductos(
                $sucursalCatalogo?->id,
                $stock,
                $verPresentaciones,
            ) : [],
            'sucursalCatalogo' => $sucursalCatalogo,
            'verStockCatalogo' => $stock !== null,
            'verPresentaciones' => $verPresentaciones,
            'presentacionesPorProducto' => $verPresentaciones
                ? $this->catalogo->presentacionesActivasDeProductos($registros->pluck('id_producto')->all()) : collect(),
            'categorias' => $seccion === 'productos' ? $this->catalogo->opciones('categorias', 'id_categoria', soloActivos: false) : [],
            'filtrosFicha' => $seccion === 'productos' ? array_filter(
                Arr::only($filtros, array_keys(self::FILTROS_LISTADO))
                + ($registros->currentPage() > 1 ? ['page' => $registros->currentPage()] : []),
                fn ($valor) => filled($valor),
            ) : [],
            'productoFiltrado' => $seccion === 'presentaciones' && isset($filtros['producto'])
                ? $this->catalogo->consulta('productos')->where('id_producto', $filtros['producto'])->value('nombre') : null,
            'tiposMovimiento' => ConsultaCatalogoInventario::TIPOS,
            'puedeCrear' => $puedeCrear,
            'altaDirecta' => $altaDirecta,
            'modalProducto' => $seccion === 'productos' && $puedeCrear ? [
                'entidad' => 'productos', 'registro' => null, 'id' => null, 'producto' => null,
                'opciones' => $this->opcionesProducto(), 'fotoUrl' => null, 'unidadFija' => false,
            ] : null,
            'puedeEditar' => $esCatalogo && $this->acceso->alcance($request->user(), $modulo, 'u') === 'global',
            'puedeDesactivar' => $esCatalogo && $this->acceso->alcance($request->user(), $modulo, 'd') === 'global',

            'commercialTheme' => $this->tema(),
        ]);
    }

    public function form(Request $request): View
    {
        $entidad = $request->route('entidad');
        $id = $request->route('id');
        $this->autorizar($request, $entidad, $id === null ? 'w' : 'u');
        if ($entidad === 'productos' && $id === null) {
            return $this->index($request);
        }

        $registro = $id === null ? null : $this->catalogo->registro($entidad, $id);

        $producto = null;
        if ($entidad === 'presentaciones' && ($registro || $request->filled('producto'))) {
            $consulta = $registro ? [] : $request->validate(['producto' => ['required', 'integer', 'min:1']]);
            $producto = $this->catalogo->registro('productos', (int) ($registro->id_producto ?? $consulta['producto']));
        }
        $opciones = $entidad === 'productos' ? $this->opcionesProducto($registro) : [];
        if ($entidad === 'presentaciones' && ! $registro) {
            $opciones['id_producto'] = $this->catalogo->opciones('productos', 'id_producto');
        }

        return view('catalogo.form', [
            'entidad' => $entidad, 'registro' => $registro, 'id' => $id, 'producto' => $producto, 'opciones' => $opciones,
            'fotoUrl' => $entidad === 'productos' ? $this->urlFoto($registro) : null,
            'unidadFija' => $entidad === 'productos' && $id && $this->catalogo->tieneHistorial($id),
            'titulo' => CatalogoProductos::ENTIDADES[$entidad][3], 'commercialTheme' => $this->tema(),
            'moduloNavegacion' => $this->modulo($entidad), 'rutaIndice' => $this->modulo($entidad).'.index',
            ...$this->rutasRecurso($entidad),
        ]);
    }

    private function opcionesProducto(?object $registro = null): array
    {
        return [
            'id_categoria' => $this->catalogo->opciones('categorias', 'id_categoria', $registro->id_categoria ?? null),
            'id_proveedor_preferente' => $this->catalogo->opciones('proveedores', 'id_proveedor', $registro->id_proveedor_preferente ?? null),
            'unidad_base' => $this->catalogo->opciones('unidades', 'codigo', $registro->unidad_base ?? null),
        ];
    }

    public function save(Request $request): RedirectResponse
    {
        $entidad = $request->route('entidad');
        $id = $request->route('id');
        $this->autorizar($request, $entidad, $id === null ? 'w' : 'u');
        $registro = $id === null ? null : $this->catalogo->registro($entidad, $id);

        $datos = $request->validate($this->catalogo->reglas($entidad, $registro), [

            'codigo_barras.unique' => 'Este código ya está asignado a un producto o presentación.',
            'foto.prohibited_if' => 'Elige una foto nueva o marca Quitar foto actual.',
            'foto.image' => 'Selecciona una foto JPG, PNG o WebP válida.',
            'foto.mimes' => 'Selecciona una foto JPG, PNG o WebP válida.',
            'foto.extensions' => 'Usa un archivo con extensión JPG, JPEG, PNG o WebP.',
            'foto.max' => 'La foto puede pesar hasta 2 MB.',
            'foto.dimensions' => 'La foto debe medir como máximo 4096 píxeles por lado.',
        ]);
        $nuevoProducto = $entidad === 'productos' && $id === null;
        $sucursal = $nuevoProducto ? $this->sucursalInventario($request) : null;
        $guardado = $this->catalogo->guardar($entidad, Arr::except($datos, ['foto', 'quitar_foto']), $id,
            $datos['foto'] ?? null, (bool) ($datos['quitar_foto'] ?? false), $sucursal?->id);

        if ($nuevoProducto && ! $sucursal) {
            return redirect()->route(self::MODULO.'.show', $guardado)->with('status', 'Producto guardado.')->with('status_type', 'success');
        }

        return $this->redirigir($entidad, 'Cambios guardados.', $registro->id_producto ?? $datos['id_producto'] ?? null);
    }

    public function ficha(Request $request, int $id): View
    {
        Gate::authorize('module', [self::MODULO]);
        $producto = $this->catalogo->fichaProducto($id);
        $filtros = $this->filtrosFicha($request);
        $sucursal = Gate::allows('module', ['inventario']) ? $this->sucursalInventario($request) : null;

        return view('catalogo.producto-ficha', [
            'producto' => $producto,
            'fotoUrl' => $this->urlFoto($producto),
            'presentaciones' => Gate::allows('module', ['catalogo-presentaciones'])
                ? $this->catalogo->presentacionesProducto($id) : null,
            'puedeEditar' => $this->acceso->alcance($request->user(), self::MODULO, 'u') === 'global',
            'urlListado' => route(self::MODULO.'.index', $filtros),
            'urlHistorial' => route(self::MODULO.'.historial', ['id' => $id] + $filtros),
            'sucursalInventario' => $sucursal,
            'resumenInventario' => $sucursal ? $this->inventario->resumenProducto($sucursal, $id) : null,
            'moduloNavegacion' => self::MODULO,
            'commercialTheme' => $this->tema(),
        ]);
    }

    public function historial(Request $request, int $id): View
    {
        Gate::authorize('module', [self::MODULO]);
        $producto = $this->catalogo->fichaProducto($id);
        $filtros = $this->filtrosFicha($request);
        $verPresentaciones = Gate::allows('module', ['catalogo-presentaciones']);
        $presentaciones = $verPresentaciones ? $this->catalogo->presentacionesProducto($id)->pluck('nombre', 'id') : collect();
        $opciones = ['base' => 'Producto base'] + $presentaciones->all();
        $seleccion = $request->validate(['presentacion' => ['nullable', Rule::in(array_keys($opciones))]]);
        $presentacion = $seleccion['presentacion'] ?? null;
        $verCosto = $this->acceso->alcance($request->user(), self::MODULO, 'u') === 'global';

        return view('catalogo.producto-historial', [
            'producto' => $producto, 'presentacion' => $presentacion, 'opciones' => $opciones,
            'filtrosFicha' => $filtros,
            'historial' => $this->historialPrecios->listado($id, $presentacion, $verPresentaciones, $verCosto),
            'moduloNavegacion' => self::MODULO, 'commercialTheme' => $this->tema(),
        ]);
    }

    private function filtrosFicha(Request $request): array
    {
        return array_filter(
            $request->validate(self::FILTROS_LISTADO + ['page' => ['nullable', 'integer', 'min:1']]),
            fn ($valor) => filled($valor),
        );
    }

    private function sucursalInventario(Request $request): ?Sucursal
    {
        $id = (int) $request->session()->get('sucursal_id');

        return $id && $this->acceso->pertenece($request->user(), $id) ? Sucursal::find($id) : null;
    }

    public function foto(int $id): BinaryFileResponse
    {
        Gate::authorize('module', [self::MODULO]);

        return $this->fotos->respuesta($this->catalogo->registro('productos', $id)->imagen_path);
    }

    public function estado(Request $request): RedirectResponse
    {
        $entidad = $request->route('entidad');
        $id = $request->route('id');
        Gate::authorize('module', [$this->modulo($entidad)]);
        $input = $request->validate(['activo' => ['required', 'boolean']]);
        $activo = (bool) $input['activo'];
        $this->autorizar($request, $entidad, $activo ? 'u' : 'd');

        $this->catalogo->cambiarEstado($entidad, $id, $activo);

        return $this->redirigir($entidad, $activo ? 'Registro activado.' : 'Registro desactivado.');
    }

    private function autorizar(Request $request, string $entidad, string $permiso): void
    {
        $modulo = $this->modulo($entidad);
        Gate::authorize('module', [$modulo]);
        abort_unless($this->acceso->alcance($request->user(), $modulo, $permiso) === 'global', 403);
    }

    private function modulo(string $seccion): string
    {
        return match (true) {
            $seccion === 'proveedores' => 'proveedores',
            isset(self::INVENTARIO[$seccion]) => 'inventario',
            default => CatalogoProductos::MODULOS_INDEPENDIENTES[$seccion] ?? self::MODULO,
        };
    }

    private function rutasRecurso(string $entidad): array
    {
        $modulo = CatalogoProductos::MODULOS_INDEPENDIENTES[$entidad] ?? null;

        return ['rutaRecurso' => $modulo ?? self::MODULO, 'parametrosRecurso' => $modulo ? [] : ['entidad' => $entidad]];
    }

    private function redirigir(string $seccion, string $mensaje, ?int $producto = null): RedirectResponse
    {
        $parametros = [];
        if ($seccion === 'presentaciones' && $producto) {
            $parametros['producto'] = $producto;
        }

        return redirect()->route($this->modulo($seccion).'.index', $parametros)->with('status', $mensaje)->with('status_type', 'success');
    }

    private function urlFoto(?object $producto): ?string
    {
        return $producto && $this->fotos->existe($producto->imagen_path)
            ? route('catalogo-productos.foto', ['id' => $producto->id_producto])
            : null;
    }

    private function tema(): string
    {
        return $this->parametros->valor('interfaz.tema_comercial') === 'naraservices' ? 'naraservices' : 'original';
    }
}
