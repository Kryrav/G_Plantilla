<?php

namespace App\Services;

use App\Models\UnidadMedida;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogoUnidades
{
    public function __construct(private Auditoria $auditoria) {}

    public function listado(array $filtros)
    {
        $buscar = $filtros['q'] ?? null;

        return UnidadMedida::query()
            ->when(filled($buscar), fn (Builder $query) => $query->where(fn (Builder $campos) => $campos
                ->where('nombre', 'like', '%'.$buscar.'%')->orWhere('codigo', 'like', '%'.$buscar.'%')->orWhere('simbolo', 'like', '%'.$buscar.'%')))
            ->when(isset($filtros['estado']), fn (Builder $query) => $query->where('activo', $filtros['estado'] === 'activo'))
            ->orderBy('nombre')->orderBy('id_unidad')->paginate(20)->appends($filtros);
    }

    public function reglas(?UnidadMedida $unidad): array
    {
        return [
            'codigo' => $unidad ? ['prohibited'] : ['required', 'alpha_dash:ascii', 'lowercase', 'max:24', Rule::unique(UnidadMedida::class, 'codigo')],
            'nombre' => ['required', 'string', 'max:80'],
            'simbolo' => ['required', 'string', 'max:24'],
        ];
    }

    public function guardar(array $datos, ?int $id): void
    {
        DB::transaction(function () use ($datos, $id): void {
            $unidad = $id === null ? new UnidadMedida : UnidadMedida::query()->lockForUpdate()->findOrFail($id);
            $unidad->fill($datos)->save();
            $this->auditoria->registrar('catalogo.'.($id === null ? 'crear' : 'actualizar'), 'unidad_medida:'.$unidad->getKey(), ['campos' => array_keys($datos)]);
        }, 3);
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        DB::transaction(function () use ($id, $activo): void {
            $unidad = UnidadMedida::query()->lockForUpdate()->findOrFail($id);
            if ($unidad->activo === $activo) {
                return;
            }
            if (! $activo && $unidad->productos()->where('activo', true)->exists()) {
                throw ValidationException::withMessages(['activo' => 'El registro está asignado a productos activos. Reasígnalos o desactívalos primero.']);
            }
            $unidad->update(['activo' => $activo]);
            $this->auditoria->registrar('catalogo.'.($activo ? 'activar' : 'desactivar'), 'unidad_medida:'.$id, ['activo' => $activo]);
        }, 3);
    }
}
