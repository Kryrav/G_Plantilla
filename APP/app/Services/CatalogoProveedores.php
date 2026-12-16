<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatalogoProveedores
{
    public function __construct(private Auditoria $auditoria) {}

    public function listado(array $filtros): LengthAwarePaginator
    {
        $buscar = $filtros['q'] ?? null;

        return Proveedor::query()
            ->when(filled($buscar), fn (Builder $consulta) => $consulta->where(fn (Builder $campos) => $campos
                ->where('razon_social', 'like', '%'.$buscar.'%')->orWhere('ruc', 'like', '%'.$buscar.'%')
                ->orWhere('nombre_contacto', 'like', '%'.$buscar.'%')))
            ->when(isset($filtros['estado']), fn (Builder $consulta) => $consulta->where('activo', $filtros['estado'] === 'activo'))
            ->orderBy('razon_social')->orderBy('id_proveedor')->paginate(20)->withQueryString();
    }

    public function guardar(array $datos, ?int $id): void
    {
        DB::transaction(function () use ($id, $datos): void {
            $proveedor = $id === null ? new Proveedor : Proveedor::query()->lockForUpdate()->findOrFail($id);
            $proveedor->fill($datos)->save();
            $this->auditoria->registrar('catalogo.'.($id === null ? 'crear' : 'actualizar'),
                'proveedor:'.$proveedor->getKey(), ['campos' => array_keys($datos)]);
        }, 3);
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        DB::transaction(function () use ($id, $activo): void {
            $proveedor = Proveedor::query()->lockForUpdate()->findOrFail($id);
            if ($proveedor->activo === $activo) {
                return;
            }
            if (! $activo && Producto::where('id_proveedor_preferente', $id)->where('activo', true)->exists()) {
                throw ValidationException::withMessages(['activo' => 'El registro está asignado a productos activos. Reasígnalos o desactívalos primero.']);
            }
            $proveedor->update(['activo' => $activo]);
            $this->auditoria->registrar('catalogo.'.($activo ? 'activar' : 'desactivar'), 'proveedor:'.$id, ['activo' => $activo]);
        }, 3);
    }
}
