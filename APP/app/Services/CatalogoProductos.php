<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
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

    public function __construct(private Auditoria $auditoria) {}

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

    public function listado(string $tipo, array $filtros)
    {
        [$tabla, $clave, , , $etiqueta] = self::ENTIDADES[$tipo];
        $query = $this->consulta($tipo)->select($tabla.'.*');
        if ($tipo === 'productos') {
            $query->join('categoria as c', 'c.id_categoria', '=', 'producto.id_categoria')->addSelect('c.nombre as categoria');
        } elseif ($tipo === 'presentaciones') {
            $query->join('producto as p', 'p.id_producto', '=', 'producto_presentacion.id_producto')
                ->whereNull('p.eliminado_en')->addSelect('p.nombre as producto', 'p.unidad_base');
        }

        $buscar = $filtros['q'] ?? null;
        if ($buscar) {
            $query->where(function ($options) use ($tabla, $etiqueta, $tipo, $buscar) {
                $options->where($tabla.'.'.$etiqueta, 'like', '%'.$buscar.'%');
                $otros = match ($tipo) {
                    'productos' => ['producto.codigo_barras'],
                    'proveedores' => ['proveedor.ruc', 'proveedor.nombre_contacto'],
                    'unidades' => ['unidad_medida.codigo', 'unidad_medida.simbolo'],
                    'presentaciones' => ['p.nombre'],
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
        if ($tipo === 'productos' && isset($filtros['categoria'])) {
            $query->where($tabla.'.id_categoria', $filtros['categoria']);
        }

        return $query->orderBy($tabla.'.'.$etiqueta)->orderBy($tabla.'.'.$clave)->paginate(20)->withQueryString();
    }

    public function opciones(string $tipo, string $clave, ?string $actual = null): array
    {
        [, , , , $label] = self::ENTIDADES[$tipo];

        return $this->consulta($tipo)->where(fn ($query) => $query->where('activo', true)->when(
            $actual !== null, fn ($options) => $options->orWhere($clave, $actual),
        ))->orderBy($label)->pluck($label, $clave)->all();
    }

    public function reglas(string $tipo, ?stdClass $registro): array
    {
        [$tabla, $id] = self::ENTIDADES[$tipo];
        $unique = fn (string $campo) => Rule::unique($tabla, $campo)->ignore($registro?->{$id}, $id);
        $decimal = fn (int $precision, string $rango) => ['numeric', 'decimal:0,'.$precision, 'between:'.$rango];
        $importe = $decimal(2, '0,9999999999.99');
        $cantidad = $decimal(3, '0.001,999999999999.999');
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
                'codigo_barras' => ['nullable', 'string', 'max:50', $unique('codigo_barras')],
                'id_categoria' => ['required', 'integer', 'min:1'],
                'id_proveedor_preferente' => ['nullable', 'integer', 'min:1'],
                'unidad_base' => ['required', 'string', 'max:24'],
                'precio_compra' => ['required', ...$importe], 'precio_venta' => ['required', ...$importe],
                'requiere_lote' => ['required', 'boolean'], 'requiere_vencimiento' => ['required', 'boolean'],
                'publicado_web' => ['required', 'boolean'],
            ],
            'presentaciones' => [
                'id_producto' => $registro ? ['prohibited'] : ['required', 'integer', 'min:1'],
                'nombre' => $nombre, 'unidades_por_presentacion' => ['required', ...$cantidad],
                'modo' => ['required', Rule::in(['automatico', 'independiente', 'volumen'])],
                'precio' => ['exclude_unless:modo,independiente', 'required', ...$importe],
                'umbral' => ['exclude_unless:modo,volumen', 'required', ...$cantidad],
                'descuento_pct' => ['exclude_unless:modo,volumen', 'required', ...$decimal(2, '0.01,100')],
            ],
        };
    }

    public function guardar(string $tipo, array $datos, ?int $id): int
    {
        [$tabla, $clave] = self::ENTIDADES[$tipo];

        return DB::transaction(function () use ($tipo, $datos, $id, $tabla, $clave): int {
            $previo = $id ? $this->registro($tipo, $id, true) : null;
            if ($tipo === 'productos') {
                $this->referenciasProducto($datos, $previo, $previo?->activo ?? true);
                if ($previo && $datos['unidad_base'] !== $previo->unidad_base && $this->tieneHistorial($id)) {
                    $this->invalido('unidad_base', 'La unidad base se conserva porque el producto ya tiene historial operativo.');
                }
                $datos['requiere_lote'] = (bool) $datos['requiere_lote'] || (bool) $datos['requiere_vencimiento'];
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
            }
            $this->auditoria->registrar('catalogo.'.($previo ? 'actualizar' : 'crear'), $tabla.':'.$id, [
                'campos' => array_keys(Arr::except($datos, ['updated_at'])),
            ]);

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

    private function referenciasProducto(array $datos, ?stdClass $previo, bool $activo): void
    {
        $this->referencia('categorias', 'id_categoria', $datos['id_categoria'], $activo || ($previo?->id_categoria != $datos['id_categoria']));
        $this->referencia('unidades', 'codigo', $datos['unidad_base'], $activo || ($previo?->unidad_base !== $datos['unidad_base']), 'unidad_base');
        if (! empty($datos['id_proveedor_preferente'])) {
            $this->referencia('proveedores', 'id_proveedor', $datos['id_proveedor_preferente'],
                $activo || ($previo?->id_proveedor_preferente != $datos['id_proveedor_preferente']), 'id_proveedor_preferente');
        }
    }

    private function referencia(string $tipo, string $clave, string|int $valor, bool $activa, ?string $campo = null): void
    {
        $fila = $this->consulta($tipo)->where($clave, $valor)->lockForUpdate()->first();
        if (! $fila || ($activa && ! $fila->activo)) {
            $this->invalido($campo ?? $clave, 'Selecciona un registro disponible del catálogo.');
        }
    }

    private function invalido(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
