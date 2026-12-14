<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;

class CatalogoProductos
{
    public const ENTIDADES = [
        'productos' => ['producto', 'id_producto', 'Productos', 'Producto', 'nombre', true],
        'categorias' => ['categoria', 'id_categoria', 'Categorías', 'Categoría', 'nombre', true],
        'unidades' => ['unidad_medida', 'id_unidad', 'Unidades', 'Unidad de medida', 'nombre', false],
        'proveedores' => ['proveedor', 'id_proveedor', 'Proveedores', 'Proveedor', 'razon_social', true],
        'presentaciones' => ['producto_presentacion', 'id', 'Presentaciones', 'Presentación', 'nombre', false],
    ];

    public const MODULOS_INDEPENDIENTES = [
        'categorias' => 'catalogo-categorias',
        'presentaciones' => 'catalogo-presentaciones',
        'unidades' => 'catalogo-unidades',
    ];

    public function __construct(
        private Auditoria $auditoria,
        private FotoProducto $fotos,
        private HistorialPrecioCatalogo $historialPrecios,
    ) {}

    public function consulta(string $tipo): Builder
    {
        [$tabla, , , , , $borrado] = self::ENTIDADES[$tipo];

        return DB::table($tabla)->when($borrado, fn ($query) => $query->whereNull($tabla.'.eliminado_en'));
    }

    public function registro(string $tipo, int $id, bool $lock = false): stdClass
    {
        [, $clave] = self::ENTIDADES[$tipo];

        return $this->consulta($tipo)->where($clave, $id)->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
    }

    private function consultaProductos(): Builder
    {
        return $this->consulta('productos')
            ->join('categoria as c', 'c.id_categoria', '=', 'producto.id_categoria')
            ->select('producto.*', 'c.nombre as categoria');
    }

    private function productosDeSucursal(?int $sucursal): Builder
    {
        return DB::table('stock_actual')->where('id_sucursal', $sucursal)->select('id_producto');
    }

    public function resumenProductos(?int $sucursal, ?Builder $stock = null, bool $verPresentaciones = false): array
    {
        $productos = $this->consulta('productos')->whereIn('producto.id_producto', $this->productosDeSucursal($sucursal));
        $resumen = $productos->selectRaw(
            "COUNT(*) as total,
            COUNT(CASE WHEN activo = ? THEN 1 END) as activos,
            COUNT(CASE WHEN imagen_path IS NULL OR imagen_path = '' THEN 1 END) as sin_foto",
            [true],
        )->first();

        return [
            'total' => (int) $resumen->total,
            'activos' => (int) $resumen->activos,
            'inactivos' => (int) $resumen->total - (int) $resumen->activos,
            'sin_foto' => (int) $resumen->sin_foto,
            'bajo_stock' => $stock ? DB::query()->fromSub($stock, 'stock')->where('bajo_stock', 1)->count() : null,
            'presentaciones' => $verPresentaciones
                ? $this->consulta('presentaciones')->join('producto', 'producto.id_producto', '=', 'producto_presentacion.id_producto')
                    ->whereIn('producto.id_producto', $this->productosDeSucursal($sucursal))
                    ->whereNull('producto.eliminado_en')->where('producto_presentacion.activo', true)->count()
                : null,
        ];
    }

    public function fichaProducto(int $id): stdClass
    {
        return $this->consultaProductos()->where('producto.id_producto', $id)->firstOrFail();
    }

    public function presentacionesProducto(int $id): Collection
    {
        return $this->consulta('presentaciones')->where('id_producto', $id)->orderBy('nombre')->orderBy('id')->get();
    }

    public function presentacionesActivasDeProductos(array $productos): Collection
    {
        return $this->consulta('presentaciones')->whereIn('id_producto', $productos)->where('activo', true)
            ->orderBy('nombre')->get(['id_producto', 'nombre'])->groupBy('id_producto');
    }

    public function listado(string $tipo, array $filtros, ?int $sucursal = null, ?Builder $stock = null)
    {
        $porPagina = $tipo === 'productos' ? (int) ($filtros['por_pagina'] ?? 20) : 20;
        $registros = $this->consultaListado($tipo, $filtros, $sucursal, $stock)->paginate($porPagina);

        return $tipo === 'productos' ? $registros->appends(Arr::only($filtros, ['q', 'estado', 'categoria', 'foto', 'stock', 'por_pagina']))
            : $registros->withQueryString();
    }

    public function consultaListado(string $tipo, array $filtros, ?int $sucursal = null, ?Builder $stock = null): Builder
    {
        [$tabla, $clave, , , $etiqueta] = self::ENTIDADES[$tipo];
        $query = $tipo === 'productos' ? $this->consultaProductos() : $this->consulta($tipo)->select($tabla.'.*');
        if ($tipo === 'presentaciones') {
            $query->join('producto as p', 'p.id_producto', '=', 'producto_presentacion.id_producto')
                ->whereNull('p.eliminado_en')->addSelect('p.nombre as producto', 'p.unidad_base');
        }

        $buscar = $filtros['q'] ?? null;
        if (filled($buscar)) {
            $query->where(function ($options) use ($tabla, $etiqueta, $tipo, $buscar) {
                $options->where($tabla.'.'.$etiqueta, 'like', '%'.$buscar.'%');
                $otros = match ($tipo) {
                    'productos' => ['producto.codigo_barras'],

                    'proveedores' => ['proveedor.ruc', 'proveedor.nombre_contacto'],
                    'unidades' => ['unidad_medida.codigo', 'unidad_medida.simbolo'],
                    'presentaciones' => ['p.nombre', 'producto_presentacion.codigo_barras'],
                    default => [],
                };
                foreach ($otros as $columna) {
                    $options->orWhere($columna, 'like', '%'.$buscar.'%');
                }
            });
        }
        if (isset($filtros['estado'])) {
            $query->where($tabla.'.activo', $filtros['estado'] === 'activo');
        }
        if ($tipo === 'presentaciones' && isset($filtros['producto'])) {
            $query->where($tabla.'.id_producto', $filtros['producto']);
        }
        if ($tipo === 'productos') {
            if ($stock) {
                $query->joinSub($stock, 'stock', 'stock.id_producto', '=', 'producto.id_producto')
                    ->addSelect('stock.vendible', 'stock.bajo_stock')
                    ->when(($filtros['stock'] ?? null) === 'bajo', fn (Builder $consulta) => $consulta->where('stock.bajo_stock', 1));
            } else {
                $query->whereIn('producto.id_producto', $this->productosDeSucursal($sucursal));
            }
            if (isset($filtros['categoria'])) {
                $query->where('producto.id_categoria', $filtros['categoria']);
            }
            match ($filtros['foto'] ?? null) {
                'con' => $query->whereNotNull('producto.imagen_path')->where('producto.imagen_path', '<>', ''),
                'sin' => $query->where(fn (Builder $fotos) => $fotos->whereNull('producto.imagen_path')->orWhere('producto.imagen_path', '')),
                default => null,
            };
        }

        return $query->orderBy($tabla.'.'.$etiqueta)->orderBy($tabla.'.'.$clave);
    }

    public function opciones(string $tipo, string $clave, ?string $actual = null, bool $soloActivos = true): array
    {
        [, , , , $label] = self::ENTIDADES[$tipo];

        return $this->consulta($tipo)
            ->when($soloActivos, fn ($consulta) => $consulta->where(fn ($query) => $query->where('activo', true)->when(
                $actual !== null, fn ($options) => $options->orWhere($clave, $actual),
            )))->orderBy($label)->pluck($label, $clave)->all();
    }

    public function reglas(string $tipo, ?stdClass $registro): array
    {
        [$tabla, $id] = self::ENTIDADES[$tipo];
        $unique = fn (string $campo) => Rule::unique($tabla, $campo)->ignore($registro?->{$id}, $id);
        $decimal = fn (int $precision, string $rango) => ['numeric', 'decimal:0,'.$precision, 'between:'.$rango];
        $importe = $decimal(2, '0,9999999999.99');
        $cantidad = $decimal(3, '0.001,999999999999.999');
        $codigoBarras = fn (string $referencia) => ['nullable', 'string', 'max:50',
            Rule::unique('codigo_barra_catalogo', 'codigo')->where(fn (Builder $codigos) => $codigos->when(
                $registro, fn (Builder $asignados) => $asignados->where(
                    fn (Builder $otros) => $otros->whereNull($referencia)->orWhere($referencia, '<>', $registro->{$id}),
                ),
            )),
        ];
        $nombre = ['required', 'string', 'max:100'];
        $descripcion = ['nullable', 'string', 'max:2000'];

        return match ($tipo) {
            'categorias' => ['nombre' => [...$nombre, $unique('nombre')], 'descripcion' => $descripcion],
            'unidades' => [
                'codigo' => $registro ? ['prohibited'] : ['required', 'alpha_dash:ascii', 'lowercase', 'max:24', $unique('codigo')],
                'nombre' => ['required', 'string', 'max:80'], 'simbolo' => ['required', 'string', 'max:24'],
            ],
            'proveedores' => [
                'ruc' => ['required', 'string', 'max:20', $unique('ruc')],
                'razon_social' => ['required', 'string', 'max:200'],
                'nombre_contacto' => ['nullable', 'string', 'max:100'],
                'telefono' => ['nullable', 'string', 'max:20'],
                'correo' => ['nullable', 'email', 'max:100'], 'direccion' => $descripcion,
            ],
            'productos' => [
                'nombre' => ['required', 'string', 'max:150'], 'descripcion' => $descripcion,
                'codigo_barras' => $codigoBarras('id_producto'),
                'id_categoria' => ['required', 'integer', 'min:1'],
                'id_proveedor_preferente' => ['nullable', 'integer', 'min:1'],
                'unidad_base' => ['required', 'string', 'max:24'],
                'precio_compra' => ['required', ...$importe], 'precio_venta' => ['required', ...$importe],
                'requiere_lote' => ['required', 'boolean'], 'requiere_vencimiento' => ['required', 'boolean'],
                'publicado_web' => ['required', 'boolean'],
                'foto' => ['bail', 'nullable', 'prohibited_if:quitar_foto,1,true', 'file', 'image',
                    'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048',
                    'dimensions:max_width=4096,max_height=4096'],
                'quitar_foto' => ['nullable', 'boolean'],
            ],
            'presentaciones' => [
                'id_producto' => $registro ? ['prohibited'] : ['required', 'integer', 'min:1'],
                'nombre' => $nombre, 'unidades_por_presentacion' => ['required', ...$cantidad],
                'codigo_barras' => $codigoBarras('id_presentacion'),
                'modo' => ['required', Rule::in(['automatico', 'independiente', 'volumen'])],
                'precio' => ['exclude_unless:modo,independiente', 'required', ...$importe],
                'umbral' => ['exclude_unless:modo,volumen', 'required', ...$cantidad],
                'descuento_pct' => ['exclude_unless:modo,volumen', 'required', ...$decimal(2, '0.01,100')],
            ],
        };
    }

    public function guardar(string $tipo, array $datos, ?int $id, ?UploadedFile $foto = null, bool $quitarFoto = false, ?int $sucursalAlta = null): int
    {
        $fotoNueva = $tipo === 'productos' && $foto ? $this->fotos->guardar($foto) : null;

        try {
            return $this->guardarRegistro($tipo, $datos, $id, $fotoNueva, $quitarFoto, $sucursalAlta);
        } catch (\Throwable $exception) {
            $this->fotos->retirar($fotoNueva);
            if ($exception instanceof UniqueConstraintViolationException && filled($datos['codigo_barras'] ?? null)) {
                $referencia = $tipo === 'productos' ? 'id_producto' : 'id_presentacion';
                $asignado = DB::table('codigo_barra_catalogo')->where('codigo', $datos['codigo_barras'])->first();
                if ($asignado && ($id === null || (int) $asignado->{$referencia} !== $id)) {
                    $this->invalido('codigo_barras', 'Este código ya está asignado a un producto o presentación.');
                }
            }
            throw $exception;
        }
    }

    private function guardarRegistro(string $tipo, array $datos, ?int $id, ?string $fotoNueva, bool $quitarFoto, ?int $sucursalAlta): int
    {
        [$tabla, $clave] = self::ENTIDADES[$tipo];

        return DB::transaction(function () use ($tipo, $datos, $id, $tabla, $clave, $fotoNueva, $quitarFoto, $sucursalAlta): int {
            $previo = $id ? $this->registro($tipo, $id, true) : null;
            if ($tipo === 'productos') {
                $this->validarFichaProducto($datos, $previo, bloquear: true);
                $datos['requiere_lote'] = (bool) $datos['requiere_lote'] || (bool) $datos['requiere_vencimiento'];
                if ($fotoNueva !== null || $quitarFoto) {
                    $datos['imagen_path'] = $fotoNueva;
                }
            } elseif ($tipo === 'presentaciones') {
                $producto = (int) ($previo->id_producto ?? $datos['id_producto']);
                $this->referencia('productos', 'id_producto', $producto, $previo?->activo ?? true);
                $duplicate = $this->consulta('presentaciones')->where('id_producto', $producto)->where('nombre', $datos['nombre'])
                    ->when($id, fn ($query) => $query->where('id', '<>', $id))->exists();
                if ($duplicate) {
                    $this->invalido('nombre', 'Ya existe una presentación con ese nombre para este producto.');
                }
                $datos['precio'] ??= null;
                $datos['umbral'] ??= null;
                $datos['descuento_pct'] ??= 0;
            }

            $datos['updated_at'] = now();
            if ($previo) {
                $this->consulta($tipo)->where($clave, $id)->update($datos);
            } else {
                $id = (int) DB::table($tabla)->insertGetId($datos + ['created_at' => now()], $clave);
                if ($tipo === 'productos' && $sucursalAlta !== null) {
                    DB::table('stock_actual')->insert(['id_producto' => $id, 'id_sucursal' => $sucursalAlta]);
                }
            }
            if (array_intersect_key($datos, array_flip(HistorialPrecioCatalogo::CAMPOS[$tipo] ?? []))) {
                $this->historialPrecios->registrar($tipo, $previo, $this->registro($tipo, $id));
            }
            $auditoria = ['campos' => array_keys(Arr::except($datos, ['updated_at']))];
            $fotoAnterior = $previo->imagen_path ?? null;
            if (array_key_exists('imagen_path', $datos) && $fotoAnterior !== $fotoNueva) {
                $auditoria['foto'] = $fotoNueva ? ($fotoAnterior ? 'reemplazada' : 'cargada') : 'retirada';
                DB::afterCommit(fn () => $this->fotos->retirar($fotoAnterior));
            }
            $this->auditoria->registrar('catalogo.'.($previo ? 'actualizar' : 'crear'), $tabla.':'.$id, $auditoria);

            return $id;
        }, 3);
    }

    public function cambiarEstado(string $tipo, int $id, bool $activo): void
    {
        [$tabla, $clave] = self::ENTIDADES[$tipo];
        DB::transaction(function () use ($tipo, $id, $activo, $tabla, $clave): void {
            $previo = $this->registro($tipo, $id, true);
            if ((bool) $previo->activo === $activo) {
                return;
            }
            $dependencia = match ($tipo) {
                'categorias' => ['id_categoria', $id],
                'unidades' => ['unidad_base', $previo->codigo],
                'proveedores' => ['id_proveedor_preferente', $id],
                default => null,
            };
            if (! $activo && $dependencia && $this->consulta('productos')->where($dependencia[0], $dependencia[1])->where('activo', true)->exists()) {
                $this->invalido('activo', 'El registro está asignado a productos activos. Reasígnalos o desactívalos primero.');
            }
            if ($activo && $tipo === 'productos') {
                $this->referenciasProducto((array) $previo, null, true);
            } elseif ($activo && $tipo === 'presentaciones') {
                $this->referencia('productos', 'id_producto', $previo->id_producto, true);
            }
            $this->consulta($tipo)->where($clave, $id)->update(['activo' => $activo, 'updated_at' => now()]);
            $this->auditoria->registrar('catalogo.'.($activo ? 'activar' : 'desactivar'), $tabla.':'.$id, ['activo' => $activo]);
        }, 3);
    }

    public function tieneHistorial(int $producto): bool
    {
        foreach (['lote_inventario', 'detalle_entrada_inventario', 'detalle_venta', 'detalle_pedido', 'detalle_compra'] as $tabla) {
            if (DB::table($tabla)->where('id_producto', $producto)->exists()) {
                return true;
            }
        }

        return false;
    }

    public function validarFichaProducto(array $datos, ?stdClass $previo, bool $bloquear = false): void
    {
        if (BigDecimal::of((string) $datos['precio_venta'])->isLessThan((string) $datos['precio_compra'])) {
            $this->invalido('precio_venta', 'El precio de venta debe ser igual o mayor al costo referencial.');
        }

        $this->referenciasProducto($datos, $previo, $previo?->activo ?? true, $bloquear);
        if ($previo && $datos['unidad_base'] !== $previo->unidad_base && $this->tieneHistorial($previo->id_producto)) {
            $this->invalido('unidad_base', 'La unidad base se conserva porque el producto ya tiene historial operativo.');
        }
    }

    private function referenciasProducto(array $datos, ?stdClass $previo, bool $activo, bool $bloquear = true): void
    {
        $this->referencia('categorias', 'id_categoria', $datos['id_categoria'], $activo || ($previo?->id_categoria != $datos['id_categoria']), bloquear: $bloquear);
        $this->referencia('unidades', 'codigo', $datos['unidad_base'], $activo || ($previo?->unidad_base !== $datos['unidad_base']), 'unidad_base', $bloquear);
        if (! empty($datos['id_proveedor_preferente'])) {
            $this->referencia('proveedores', 'id_proveedor', $datos['id_proveedor_preferente'],
                $activo || ($previo?->id_proveedor_preferente != $datos['id_proveedor_preferente']), 'id_proveedor_preferente', $bloquear);
        }
    }

    private function referencia(string $tipo, string $clave, string|int $valor, bool $activa, ?string $campo = null, bool $bloquear = true): void
    {
        $fila = $this->consulta($tipo)->where($clave, $valor)
            ->when($bloquear, fn (Builder $consulta) => $consulta->lockForUpdate())->first();
        if (! $fila || ($activa && ! $fila->activo)) {
            $this->invalido($campo ?? $clave, 'Selecciona un registro disponible del catálogo.');
        }
    }

    private function invalido(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
