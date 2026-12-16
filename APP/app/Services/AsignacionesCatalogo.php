<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\Sucursal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class AsignacionesCatalogo
{
    public function __construct(private Auditoria $auditoria) {}

    private function consulta(Sucursal $sucursal): Builder
    {
        return Producto::query()->toBase()->where('producto.activo', true)
            ->leftJoin('stock_actual as s', fn (JoinClause $join) => $join
                ->on('s.id_producto', '=', 'producto.id_producto')->where('s.id_sucursal', $sucursal->id));
    }

    public function resumen(Sucursal $sucursal): object
    {
        return $this->consulta($sucursal)->selectRaw(
            'COUNT(CASE WHEN s.id_producto IS NULL THEN 1 END) AS sin_asignar,
             COUNT(CASE WHEN s.cantidad_disponible = 0 THEN 1 END) AS saldo_cero'
        )->first();
    }

    public function listado(Sucursal $sucursal, ?string $buscar): LengthAwarePaginator
    {
        return $this->consulta($sucursal)
            ->when(filled($buscar), fn (Builder $query) => $query->where(fn (Builder $campos) => $campos
                ->where('producto.nombre', 'like', '%'.$buscar.'%')
                ->orWhere('producto.codigo_barras', 'like', '%'.$buscar.'%')))
            ->select('producto.id_producto', 'producto.nombre', 'producto.codigo_barras', 's.id_sucursal', 's.cantidad_disponible')
            ->orderByRaw('CASE WHEN s.id_producto IS NULL THEN 0 ELSE 1 END')
            ->orderBy('producto.nombre')->orderBy('producto.id_producto')->paginate(25)->withQueryString();
    }

    public function asignar(Sucursal $sucursal, int $id): bool
    {
        return DB::transaction(function () use ($sucursal, $id): bool {
            Producto::where('activo', true)->lockForUpdate()->findOrFail($id);
            $insertado = DB::table('stock_actual')->insertOrIgnore(['id_producto' => $id, 'id_sucursal' => $sucursal->id]);
            if ($insertado) {
                $this->auditoria->registrar('catalogo.asignar_sucursal', 'producto:'.$id, ['saldo_inicial' => 0], $sucursal->id);
            }

            return (bool) $insertado;
        }, 3);
    }
}
