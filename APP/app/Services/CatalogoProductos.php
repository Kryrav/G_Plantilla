<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\UnidadMedida;
use Brick\Math\BigDecimal;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatalogoProductos
{
    public function __construct(private Auditoria $auditoria, private FotoProducto $fotos, private HistorialPrecioCatalogo $historial) {}

    public function registro(int $id): Producto
    {
        return Producto::findOrFail($id);
    }

    private function consulta(): Builder
    {
        return Producto::query()->toBase();
    }

    private function productosDeSucursal(?int $sucursal): Builder
    {
        return DB::table('stock_actual')->where('id_sucursal', $sucursal)->select('id_producto');
    }

    public function resumen(?int $sucursal, ?Builder $stock = null): array
    {
        $resumen = $this->consulta()->whereIn('producto.id_producto', $this->productosDeSucursal($sucursal))->selectRaw(
            "COUNT(*) as total,
            COUNT(CASE WHEN activo = ? THEN 1 END) as activos,
            COUNT(CASE WHEN imagen_path IS NULL OR imagen_path = '' THEN 1 END) as sin_foto",
            [true],
        )->first();

        return [
            'total' => (int) $resumen->total, 'activos' => (int) $resumen->activos,
            'inactivos' => (int) $resumen->total - (int) $resumen->activos,
            'sin_foto' => (int) $resumen->sin_foto,
            'bajo_stock' => $stock ? DB::query()->fromSub($stock, 'stock')->where('stock.bajo_stock', 1)->count() : null,
        ];
    }

    public function ficha(int $id): object
    {
        return $this->consultaConCategoria()->where('producto.id_producto', $id)->firstOrFail();
    }

    private function consultaConCategoria(): Builder
    {
        return $this->consulta()->join('categoria as c', 'c.id_categoria', '=', 'producto.id_categoria')
            ->select('producto.*', 'c.nombre as categoria');
    }

    public function listado(array $filtros, ?int $sucursal, ?Builder $stock)
    {
        return $this->consultaListado($filtros, $sucursal, $stock)
            ->paginate((int) ($filtros['por_pagina'] ?? 20))
            ->appends(Arr::only($filtros, ['q', 'estado', 'categoria', 'foto', 'stock', 'por_pagina']));
    }

    public function consultaListado(array $filtros, ?int $sucursal, ?Builder $stock): Builder
    {
        $query = $this->consultaConCategoria();
        $buscar = $filtros['q'] ?? null;
        if (filled($buscar)) {
            $query->where(fn (Builder $campos) => $campos
                ->where('producto.nombre', 'like', '%'.$buscar.'%')->orWhere('producto.codigo_barras', 'like', '%'.$buscar.'%'));
        }
        if (isset($filtros['estado'])) {
            $query->where('producto.activo', $filtros['estado'] === 'activo');
        }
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

        return $query->orderBy('producto.nombre')->orderBy('producto.id_producto');
    }

    public function categorias(?int $actual = null, bool $soloActivas = true): array
    {
        return $this->opciones(Categoria::query()->toBase(), 'id_categoria', $actual, $soloActivas);
    }

    public function unidades(?string $actual = null): array
    {
        return $this->opciones(UnidadMedida::query()->toBase(), 'codigo', $actual);
    }

    public function proveedores(?int $actual = null): array
    {
        return $this->opciones(Proveedor::query()->toBase(), 'id_proveedor', $actual, etiqueta: 'razon_social');
    }

    private function opciones(Builder $consulta, string $clave, string|int|null $actual, bool $soloActivos = true, string $etiqueta = 'nombre'): array
    {
        return $consulta->when($soloActivos, fn (Builder $consulta) => $consulta->where(fn (Builder $opciones) => $opciones
            ->where('activo', true)->when($actual !== null, fn (Builder $opciones) => $opciones->orWhere($clave, $actual))))
            ->orderBy($etiqueta)->pluck($etiqueta, $clave)->all();
    }

    public function reglas(?object $registro): array
    {
        $importe = ['numeric', 'decimal:0,2', 'between:0,9999999999.99'];

        return [
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'codigo_barras' => CodigoBarraCatalogo::reglas('id_producto', $registro?->id_producto),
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
        ];
    }

    public function guardar(array $datos, ?int $id, ?UploadedFile $foto = null, bool $quitarFoto = false, ?int $sucursalAlta = null): int
    {
        $fotoNueva = $foto ? $this->fotos->guardar($foto) : null;
        try {
            return DB::transaction(function () use ($datos, $id, $fotoNueva, $quitarFoto, $sucursalAlta): int {
                $previo = $id === null ? null : Producto::query()->lockForUpdate()->findOrFail($id);
                $this->validarFichaProducto($datos, $previo, bloquear: true);
                $datos['requiere_lote'] = (bool) $datos['requiere_lote'] || (bool) $datos['requiere_vencimiento'];
                if ($fotoNueva !== null || $quitarFoto) {
                    $datos['imagen_path'] = $fotoNueva;
                }
                $producto = $previo ? clone $previo : new Producto;
                $producto->fill($datos)->save();
                $id = $producto->getKey();
                if ($previo === null && $sucursalAlta !== null) {
                    DB::table('stock_actual')->insert(['id_producto' => $id, 'id_sucursal' => $sucursalAlta]);
                }
                $this->historial->registrar('productos', $previo, $producto->refresh());
                $auditoria = ['campos' => array_keys($datos)];
                $fotoAnterior = $previo->imagen_path ?? null;
                if (array_key_exists('imagen_path', $datos) && $fotoAnterior !== $fotoNueva) {
                    $auditoria['foto'] = $fotoNueva ? ($fotoAnterior ? 'reemplazada' : 'cargada') : 'retirada';
                    DB::afterCommit(fn () => $this->fotos->retirar($fotoAnterior));
                }
                $this->auditoria->registrar('catalogo.'.($previo ? 'actualizar' : 'crear'), 'producto:'.$id, $auditoria);

                return $id;
            }, 3);
        } catch (\Throwable $error) {
            $this->fotos->retirar($fotoNueva);
            if ($error instanceof UniqueConstraintViolationException) {
                CodigoBarraCatalogo::verificarConflicto('id_producto', $id, $datos['codigo_barras'] ?? null);
            }
            throw $error;
        }
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        DB::transaction(function () use ($id, $activo): void {
            $producto = Producto::query()->lockForUpdate()->findOrFail($id);
            if ($producto->activo === $activo) {
                return;
            }
            if ($activo) {
                $this->referenciasProducto($producto->getAttributes(), null, true, true);
            }
            $producto->update(['activo' => $activo]);
            $this->auditoria->registrar('catalogo.'.($activo ? 'activar' : 'desactivar'), 'producto:'.$id, ['activo' => $activo]);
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

    public function validarFichaProducto(array $datos, ?object $previo, bool $bloquear = false): void
    {
        if (BigDecimal::of((string) $datos['precio_venta'])->isLessThan((string) $datos['precio_compra'])) {
            throw ValidationException::withMessages(['precio_venta' => 'El precio de venta debe ser igual o mayor al costo referencial.']);
        }
        $this->referenciasProducto($datos, $previo, (bool) ($previo->activo ?? true), $bloquear);
        if ($previo && $previo->unidad_base !== $datos['unidad_base'] && $this->tieneHistorial($previo->id_producto)) {
            throw ValidationException::withMessages(['unidad_base' => 'La unidad base se conserva porque el producto ya tiene historial operativo.']);
        }
    }

    private function referenciasProducto(array $datos, ?object $previo, bool $activo, bool $bloquear): void
    {
        $categoria = Categoria::query()->toBase()->where('id_categoria', $datos['id_categoria']);
        $this->referencia($categoria, 'id_categoria', $activo || $previo?->id_categoria != $datos['id_categoria'], $bloquear);
        $unidad = UnidadMedida::query()->toBase()->where('codigo', $datos['unidad_base']);
        $this->referencia($unidad, 'unidad_base', $activo || $previo?->unidad_base !== $datos['unidad_base'], $bloquear);
        if (! empty($datos['id_proveedor_preferente'])) {
            $proveedor = Proveedor::query()->toBase()->where('id_proveedor', $datos['id_proveedor_preferente']);
            $this->referencia($proveedor, 'id_proveedor_preferente', $activo || $previo?->id_proveedor_preferente != $datos['id_proveedor_preferente'], $bloquear);
        }
    }

    private function referencia(Builder $consulta, string $campo, bool $activa, bool $bloquear): void
    {
        $fila = $consulta->when($bloquear, fn (Builder $consulta) => $consulta->lockForUpdate())->first();
        if (! $fila || ($activa && ! $fila->activo)) {
            throw ValidationException::withMessages([$campo => 'Selecciona un registro disponible del catálogo.']);
        }
    }
}
