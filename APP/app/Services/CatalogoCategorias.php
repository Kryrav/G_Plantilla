<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;


class CatalogoCategorias
{
    public const FILTROS = [
        'q' => ['nullable', 'string', 'max:150'],
        'estado' => ['nullable', 'in:activo,inactivo'],
    ];

    public function __construct(private Auditoria $auditoria) {}

    public function consulta(array $filtros = []): Builder
    {
        $buscar = $filtros['q'] ?? null;

        return Categoria::query()->toBase()
            ->when(filled($buscar), fn (Builder $consulta) => $consulta->where(fn (Builder $campos) => $campos
                ->where('nombre', 'like', '%'.$buscar.'%')->orWhere('descripcion', 'like', '%'.$buscar.'%')))
            ->when(isset($filtros['estado']), fn (Builder $consulta) => $consulta->where('activo', $filtros['estado'] === 'activo'));
    }

    public function registro(int $id, bool $bloquear = false): ?Categoria
    {
        $consulta = Categoria::query();
        if ($bloquear) {
            $consulta->lockForUpdate();
        }

        return $consulta->find($id);
    }

    public function reglas(?int $id): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100', Rule::unique('categoria', 'nombre')->ignore($id, 'id_categoria')],
            'descripcion' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function resumen(): array
    {
        $resumen = $this->consulta()
            ->selectRaw('COUNT(*) as total, COUNT(CASE WHEN activo = ? THEN 1 END) as activas', [true])->first();

        return ['total' => (int) $resumen->total, 'activas' => (int) $resumen->activas,
            'inactivas' => (int) $resumen->total - (int) $resumen->activas];
    }

    public function productosPorCategoria(array $categorias, int $sucursal): array
    {
        return $this->productos($categorias)->whereIn('id_producto', DB::table('stock_actual')
            ->where('id_sucursal', $sucursal)->select('id_producto'))
            ->groupBy('id_categoria')->selectRaw('id_categoria, COUNT(*) as total')->pluck('total', 'id_categoria')->all();
    }

    public function categoriasConProductosActivos(array $categorias): array
    {
        return $this->productos($categorias)->where('activo', true)->distinct()->pluck('id_categoria')->all();
    }

    private function productos(array $categorias): Builder
    {
        return Producto::query()->toBase()->whereIn('id_categoria', $categorias);
    }

    public function guardar(array $datos, ?int $id): void
    {
        try {
            DB::transaction(function () use ($datos, $id): void {
                $actual = $id === null ? null : $this->registro($id, bloquear: true);
                abort_if($id !== null && ! $actual, 404);
                $categoria = $actual ?? new Categoria;
                $categoria->fill($datos)->save();
                $this->auditoria->registrar('catalogo.'.($actual ? 'actualizar' : 'crear'), 'categoria:'.$categoria->getKey(), ['campos' => array_keys($datos)]);
            }, 3);
        } catch (UniqueConstraintViolationException $error) {
            if (! $this->consulta()->where('nombre', $datos['nombre'])->when($id !== null,
                fn (Builder $consulta) => $consulta->where('id_categoria', '<>', $id))->exists()) {
                throw $error;
            }
            throw ValidationException::withMessages(['nombre' => 'Ya existe una categoría con ese nombre.']);
        }
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        DB::transaction(function () use ($id, $activo): void {
            $actual = $this->registro($id, bloquear: true);
            abort_unless($actual, 404);
            if ((bool) $actual->activo === $activo) {
                return;
            }
            if (! $activo && $this->productos([$id])->where('activo', true)->exists()) {
                throw ValidationException::withMessages(['activo' => 'La categoría está asignada a productos activos. Reasígnalos o desactívalos primero.']);
            }
            $actual->update(['activo' => $activo]);
            $this->auditoria->registrar('catalogo.'.($activo ? 'activar' : 'desactivar'), 'categoria:'.$id, ['activo' => $activo]);
        }, 3);
    }
}
