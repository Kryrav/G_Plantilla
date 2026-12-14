<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\ProductoPresentacion;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogoPresentaciones
{
    public const MODOS = [
        'automatico' => 'Según precio base',
        'independiente' => 'Precio independiente',
        'volumen' => 'Descuento por volumen',
    ];

    public function __construct(private Auditoria $auditoria, private HistorialPrecioCatalogo $historial) {}

    public function registro(int $id): ProductoPresentacion
    {
        return ProductoPresentacion::findOrFail($id);
    }

    public function deProducto(int $producto): Collection
    {
        return ProductoPresentacion::where('id_producto', $producto)->orderBy('nombre')->orderBy('id')->get();
    }

    public function activasPorProducto(array $productos): \Illuminate\Support\Collection
    {
        return ProductoPresentacion::whereIn('id_producto', $productos)->where('activo', true)
            ->orderBy('nombre')->get(['id_producto', 'nombre'])->groupBy('id_producto');
    }

    public function cantidadActivaEnSucursal(?int $sucursal): int
    {
        return ProductoPresentacion::where('activo', true)->whereHas('producto', fn (Builder $producto) => $producto
            ->whereIn('producto.id_producto', DB::table('stock_actual')->where('id_sucursal', $sucursal)->select('id_producto')))->count();
    }

    public function listado(array $filtros)
    {
        return $this->consulta($filtros)->select('producto_presentacion.*', 'p.nombre as producto', 'p.unidad_base')
            ->orderBy('producto_presentacion.nombre')->orderBy('producto_presentacion.id')->paginate(20)->appends($filtros);
    }

    private function consulta(array $filtros): Builder
    {
        $buscar = $filtros['q'] ?? null;

        return ProductoPresentacion::query()->join('producto as p', 'p.id_producto', '=', 'producto_presentacion.id_producto')
            ->whereNull('p.eliminado_en')
            ->when(filled($buscar), fn (Builder $query) => $query->where(fn (Builder $campos) => $campos
                ->where('producto_presentacion.nombre', 'like', '%'.$buscar.'%')
                ->orWhere('p.nombre', 'like', '%'.$buscar.'%')
                ->orWhere('producto_presentacion.codigo_barras', 'like', '%'.$buscar.'%')))
            ->when(isset($filtros['producto']), fn (Builder $query) => $query->where('producto_presentacion.id_producto', $filtros['producto']))
            ->when(isset($filtros['estado']), fn (Builder $query) => $query->where('producto_presentacion.activo', $filtros['estado'] === 'activo'))
            ->when(isset($filtros['modo']), fn (Builder $query) => $query->where('producto_presentacion.modo', $filtros['modo']));
    }

    public function resumen(array $filtros): array
    {
        $resumen = $this->consulta(Arr::except($filtros, ['estado', 'modo']))->toBase()
            ->selectRaw('COUNT(*) AS total, COUNT(CASE WHEN producto_presentacion.activo = ? THEN 1 END) AS activas', [true])->first();

        return ['total' => (int) $resumen->total, 'activas' => (int) $resumen->activas,
            'inactivas' => (int) $resumen->total - (int) $resumen->activas];
    }

    public function productosFiltro(?int $productoFiltrado): array
    {
        return Producto::query()->where(fn (Builder $consulta) => $consulta
            ->whereHas('presentaciones')
            ->when($productoFiltrado, fn (Builder $productos) => $productos->orWhereKey($productoFiltrado)))
            ->orderBy('nombre')->pluck('nombre', 'id_producto')->all();
    }

    public function reglas(?ProductoPresentacion $registro): array
    {
        $cantidad = ['numeric', 'decimal:0,3', 'between:0.001,999999999999.999'];

        return [
            'id_producto' => $registro ? ['prohibited'] : ['required', 'integer', 'min:1'],
            'nombre' => ['required', 'string', 'max:100'],
            'unidades_por_presentacion' => ['required', ...$cantidad],
            'codigo_barras' => CodigoBarraCatalogo::reglas('id_presentacion', $registro?->id),
            'modo' => ['required', Rule::in(array_keys(self::MODOS))],
            'precio' => ['exclude_unless:modo,independiente', 'required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'umbral' => ['exclude_unless:modo,volumen', 'required', ...$cantidad],
            'descuento_pct' => ['exclude_unless:modo,volumen', 'required', 'numeric', 'decimal:0,2', 'between:0.01,100'],
        ];
    }

    public function guardar(array $datos, ?ProductoPresentacion $registro): void
    {
        $id = $registro?->id;
        $idProducto = $registro?->id_producto ?? $datos['id_producto'];
        try {
            DB::transaction(function () use ($datos, $id, $idProducto): void {
                $producto = Producto::query()->lockForUpdate()->find($idProducto);
                $previo = $id === null ? null : ProductoPresentacion::query()->lockForUpdate()->findOrFail($id);
                if (! $producto || (($previo?->activo ?? true) && ! $producto->activo)) {
                    throw ValidationException::withMessages(['id_producto' => 'Selecciona un registro disponible del catálogo.']);
                }
                $duplicada = ProductoPresentacion::where('id_producto', $idProducto)->where('nombre', $datos['nombre'])
                    ->when($id, fn (Builder $query) => $query->whereKeyNot($id))->exists();
                if ($duplicada) {
                    throw ValidationException::withMessages(['nombre' => 'Ya existe una presentación con ese nombre para este producto.']);
                }
                $datos += ['precio' => null, 'umbral' => null, 'descuento_pct' => 0];
                $this->validarPrecio($producto, $datos, $previo);
                $presentacion = $previo ? clone $previo : new ProductoPresentacion;
                $presentacion->fill($datos)->save();
                $this->historial->registrar('presentaciones', $previo, $presentacion->refresh());
                $this->auditoria->registrar('catalogo.'.($previo ? 'actualizar' : 'crear'),
                    'producto_presentacion:'.$presentacion->id, ['campos' => array_keys($datos)]);
            }, 3);
        } catch (UniqueConstraintViolationException $error) {
            CodigoBarraCatalogo::verificarConflicto('id_presentacion', $id, $datos['codigo_barras'] ?? null);
            throw $error;
        }
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        $idProducto = $this->registro($id)->id_producto;
        DB::transaction(function () use ($id, $idProducto, $activo): void {
            $producto = $activo ? Producto::query()->lockForUpdate()->find($idProducto) : null;
            $previo = ProductoPresentacion::query()->lockForUpdate()->findOrFail($id);
            if ($previo->activo === $activo) {
                return;
            }
            if ($activo && ! $producto?->activo) {
                throw ValidationException::withMessages(['id_producto' => 'Selecciona un registro disponible del catálogo.']);
            }
            $previo->update(['activo' => $activo]);
            $this->auditoria->registrar('catalogo.'.($activo ? 'activar' : 'desactivar'), 'producto_presentacion:'.$id, ['activo' => $activo]);
        }, 3);
    }

    private function validarPrecio(Producto $producto, array $datos, ?ProductoPresentacion $previo): void
    {
        if ($previo && collect(HistorialPrecioCatalogo::CAMPOS['presentaciones'])->every(fn ($campo) => $previo->$campo == $datos[$campo])) {
            return;
        }

        $factor = BigDecimal::of((string) $datos['unidades_por_presentacion']);
        $regular = PrecioPresentacion::regular($producto, (object) $datos, $factor);
        $precio = $regular->toScale(2, RoundingMode::HalfUp);
        if ($precio->isGreaterThan('9999999999.99')) {
            throw ValidationException::withMessages(['unidades_por_presentacion' => 'El precio calculado supera el máximo permitido para una venta.']);
        }

        $costo = BigDecimal::of((string) $producto->precio_compra)->multipliedBy($factor)->toScale(2, RoundingMode::HalfUp);
        if ($datos['modo'] === 'volumen') {
            $precio = PrecioPresentacion::conDescuento($regular, (string) $datos['descuento_pct']);
        }

        if ($precio->isLessThan($costo)) {
            $campo = match ($datos['modo']) {
                'independiente' => 'precio',
                'volumen' => 'descuento_pct',
                default => 'modo',
            };
            throw ValidationException::withMessages([$campo => 'El precio por presentación debe cubrir el costo referencial de sus unidades base.']);
        }
    }
}
