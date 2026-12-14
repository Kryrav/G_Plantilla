<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\CatalogoPresentaciones;
use App\Services\CatalogoProductos;
use App\Services\CodigoBarraCatalogo;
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

    public function __construct(
        private CatalogoProductos $catalogo,
        private CatalogoPresentaciones $presentaciones,
        private ConsultaCatalogoInventario $inventario,
        private AccesoUsuario $acceso,
        private Parametros $parametros,
        private FotoProducto $fotos,
        private HistorialPrecioCatalogo $historialPrecios,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('module', [self::MODULO]);
        $filtros = $request->validate(self::FILTROS_LISTADO);
        $sucursal = $this->sucursal($request);
        $stock = $sucursal && Gate::allows('module', ['inventario']) ? $this->inventario->stockCatalogo($sucursal) : null;
        abort_if(isset($filtros['stock']) && ! $stock, 403);
        $verPresentaciones = Gate::allows('module', ['catalogo-presentaciones']);
        $registros = $this->catalogo->listado($filtros, $sucursal?->id, $stock)->withPath(route(self::MODULO.'.index'))
            ->through(function (object $producto): object {
                $producto->foto_url = $this->urlFoto($producto);

                return $producto;
            });
        $puedeCrear = $this->puede($request, 'w');
        $resumen = $this->catalogo->resumen($sucursal?->id, $stock);
        $resumen['presentaciones'] = $verPresentaciones ? $this->presentaciones->cantidadActivaEnSucursal($sucursal?->id) : null;

        return view('catalogo.productos.index', [
            'tituloArea' => 'Productos', 'moduloNavegacion' => self::MODULO,
            'rutaIndice' => self::MODULO.'.index', ...$this->rutasRecurso(),
            'registros' => $registros, 'filtros' => $filtros, 'resumenProductos' => $resumen,
            'sucursalCatalogo' => $sucursal, 'verStockCatalogo' => $stock !== null,
            'verPresentaciones' => $verPresentaciones,
            'presentacionesPorProducto' => $verPresentaciones ? $this->presentaciones->activasPorProducto($registros->pluck('id_producto')->all()) : collect(),
            'categorias' => $this->catalogo->categorias(soloActivas: false),
            'filtrosFicha' => array_filter($filtros + ($registros->currentPage() > 1 ? ['page' => $registros->currentPage()] : []), fn ($valor) => filled($valor)),
            'puedeCrear' => $puedeCrear, 'altaDirecta' => $request->routeIs(self::MODULO.'.create'),
            'modalProducto' => $puedeCrear ? [
                'entidad' => 'productos', 'registro' => null, 'id' => null,
                'opciones' => $this->opciones(), 'fotoUrl' => null, 'unidadFija' => false,
            ] : null,
            'puedeEditar' => $this->puede($request, 'u'), 'puedeDesactivar' => $this->puede($request, 'd'),
            'commercialTheme' => $this->tema(),
        ]);
    }

    public function form(Request $request): View
    {
        $id = $request->route('id');
        $this->autorizar($request, $id === null ? 'w' : 'u');
        if ($id === null) {
            return $this->index($request);
        }
        $registro = $this->catalogo->registro($id);

        return view('catalogo.form', [
            'entidad' => 'productos', 'registro' => $registro, 'id' => $id,
            'opciones' => $this->opciones($registro), 'fotoUrl' => $this->urlFoto($registro),
            'unidadFija' => $this->catalogo->tieneHistorial($id), 'titulo' => 'Producto',
            'commercialTheme' => $this->tema(), 'moduloNavegacion' => self::MODULO,
            'rutaIndice' => self::MODULO.'.index', ...$this->rutasRecurso(),
        ]);
    }

    private function opciones(?object $registro = null): array
    {
        return [
            'id_categoria' => $this->catalogo->categorias($registro->id_categoria ?? null),
            'id_proveedor_preferente' => $this->catalogo->proveedores($registro->id_proveedor_preferente ?? null),
            'unidad_base' => $this->catalogo->unidades($registro->unidad_base ?? null),
        ];
    }

    public function save(Request $request): RedirectResponse
    {
        $id = $request->route('id');
        $this->autorizar($request, $id === null ? 'w' : 'u');
        $registro = $id === null ? null : $this->catalogo->registro($id);
        $datos = $request->validate($this->catalogo->reglas($registro), [
            'codigo_barras.unique' => CodigoBarraCatalogo::DUPLICADO,
            'foto.prohibited_if' => 'Elige una foto nueva o marca Quitar foto actual.',
            'foto.image' => 'Selecciona una foto JPG, PNG o WebP válida.',
            'foto.mimes' => 'Selecciona una foto JPG, PNG o WebP válida.',
            'foto.extensions' => 'Usa un archivo con extensión JPG, JPEG, PNG o WebP.',
            'foto.max' => 'La foto puede pesar hasta 2 MB.',
            'foto.dimensions' => 'La foto debe medir como máximo 4096 píxeles por lado.',
        ]);
        $sucursal = $id === null ? $this->sucursal($request) : null;
        $guardado = $this->catalogo->guardar(Arr::except($datos, ['foto', 'quitar_foto']), $id,
            $datos['foto'] ?? null, (bool) ($datos['quitar_foto'] ?? false), $sucursal?->id);
        if ($id === null && ! $sucursal) {
            return redirect()->route(self::MODULO.'.show', $guardado)->with('status', 'Producto guardado.')->with('status_type', 'success');
        }

        return redirect()->route(self::MODULO.'.index')->with('status', 'Cambios guardados.')->with('status_type', 'success');
    }

    public function ficha(Request $request, int $id): View
    {
        Gate::authorize('module', [self::MODULO]);
        $producto = $this->catalogo->ficha($id);
        $filtros = $this->filtrosFicha($request);
        $sucursal = Gate::allows('module', ['inventario']) ? $this->sucursal($request) : null;

        return view('catalogo.producto-ficha', [
            'producto' => $producto,
            'fotoUrl' => $this->urlFoto($producto),
            'presentaciones' => Gate::allows('module', ['catalogo-presentaciones']) ? $this->presentaciones->deProducto($id) : null,
            'puedeEditar' => $this->puede($request, 'u'),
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
        $producto = $this->catalogo->ficha($id);
        $filtros = $this->filtrosFicha($request);
        $verPresentaciones = Gate::allows('module', ['catalogo-presentaciones']);
        $presentaciones = $verPresentaciones ? $this->presentaciones->deProducto($id)->pluck('nombre', 'id')->all() : [];
        $opciones = ['base' => 'Producto base'] + $presentaciones;
        $seleccion = $request->validate(['presentacion' => ['nullable', Rule::in(array_keys($opciones))]]);
        $presentacion = $seleccion['presentacion'] ?? null;

        return view('catalogo.producto-historial', [
            'producto' => $producto, 'presentacion' => $presentacion, 'opciones' => $opciones,
            'filtrosFicha' => $filtros,
            'historial' => $this->historialPrecios->listado($id, $presentacion, $verPresentaciones, $this->puede($request, 'u')),
            'moduloNavegacion' => self::MODULO, 'commercialTheme' => $this->tema(),
        ]);
    }

    public function foto(int $id): BinaryFileResponse
    {
        Gate::authorize('module', [self::MODULO]);

        return $this->fotos->respuesta($this->catalogo->registro($id)->imagen_path);
    }

    public function estado(Request $request): RedirectResponse
    {
        Gate::authorize('module', [self::MODULO]);
        $activo = (bool) $request->validate(['activo' => ['required', 'boolean']])['activo'];
        $this->autorizar($request, $activo ? 'u' : 'd');
        $this->catalogo->cambiarEstado($request->route('id'), $activo);

        return redirect()->route(self::MODULO.'.index')->with('status', $activo ? 'Registro activado.' : 'Registro desactivado.')
            ->with('status_type', 'success');
    }

    private function filtrosFicha(Request $request): array
    {
        return array_filter(
            $request->validate(self::FILTROS_LISTADO + ['page' => ['nullable', 'integer', 'min:1']]),
            fn ($valor) => filled($valor),
        );
    }

    private function sucursal(Request $request): ?Sucursal
    {
        $id = (int) $request->session()->get('sucursal_id');

        return $id && $this->acceso->pertenece($request->user(), $id) ? Sucursal::find($id) : null;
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

    private function rutasRecurso(): array
    {
        return ['rutaRecurso' => self::MODULO, 'parametrosRecurso' => ['entidad' => 'productos']];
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
