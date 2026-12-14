<?php

namespace App\Services;

use App\Models\Sucursal;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ConsultaCatalogoInventario
{
    public const TIPOS = ['entrada' => 'Entrada', 'salida' => 'Salida', 'ajuste_entrada' => 'Ajuste de entrada', 'ajuste_salida' => 'Ajuste de salida'];

    public function listado(string $seccion, Sucursal $sucursal, array $filtros)
    {
        $query = match ($seccion) {
            'stock' => $this->stock($sucursal),
            'lotes' => $this->lotes($sucursal),
            'kardex' => $this->kardex($sucursal, $filtros),
        };
        if (isset($filtros['producto'])) {
            $query->where('p.id_producto', $filtros['producto']);
        }
        if (filled($filtros['q'] ?? null)) {
            $termino = '%'.$filtros['q'].'%';
            $query->where(fn ($buscar) => $buscar->where('p.nombre', 'like', $termino)
                ->orWhere('p.codigo_barras', 'like', $termino));
        }

        return $query->paginate(20)->withQueryString();
    }

    public function resumenProducto(Sucursal $sucursal, int $producto): array
    {
        $saldo = $this->stock($sucursal, $producto)->where('p.id_producto', $producto)->first();
        $fecha = now($sucursal->zona_horaria);
        $vencimientos = DB::table('lote_inventario')->where('id_sucursal', $sucursal->id)
            ->where('id_producto', $producto)->where('cantidad_disponible', '>', 0)
            ->selectRaw('MIN(CASE WHEN fecha_vencimiento >= ? THEN fecha_vencimiento END) as proximo', [$fecha->toDateString()])
            ->selectRaw('COUNT(CASE WHEN fecha_vencimiento < ? THEN 1 END) as vencidos', [$fecha->toDateString()])
            ->first();

        return [
            'fisico' => $saldo->fisico ?? 0, 'reservado' => $saldo->reservado ?? 0, 'vendible' => $saldo->vendible ?? 0,
            'minimo' => $saldo->stock_minimo ?? 0,
            'proximo' => $vencimientos->proximo,
            'vence_pronto' => $vencimientos->proximo !== null && $vencimientos->proximo <= $fecha->addDays(30)->toDateString(),
            'vencidos' => (int) $vencimientos->vencidos,
        ];
    }

    public function stockCatalogo(Sucursal $sucursal): Builder
    {
        return $this->stock($sucursal)->reorder()
            ->selectRaw('CASE WHEN p.activo = 1 AND p.eliminado_en IS NULL AND (COALESCE(saldo.vendible, 0) <= 0
                OR COALESCE(saldo.vendible, 0) < s.stock_minimo) THEN 1 ELSE 0 END as bajo_stock');
    }

    private function stock(Sucursal $sucursal, ?int $producto = null): Builder
    {
        $lotes = $this->lotesBase($sucursal)
            ->when($producto !== null, fn (Builder $consulta) => $consulta->where('l.id_producto', $producto));
        $saldo = DB::query()->fromSub($lotes, 'lot')->select('id_producto')
            ->selectRaw('ROUND(SUM(vendible), 3) as vendible')
            ->selectRaw('ROUND(SUM(reservado), 3) as reservado')
            ->groupBy('id_producto');

        return DB::table('stock_actual as s')->join('producto as p', 'p.id_producto', '=', 's.id_producto')
            ->leftJoinSub($saldo, 'saldo', 'saldo.id_producto', '=', 's.id_producto')
            ->where('s.id_sucursal', $sucursal->id)
            ->select('p.id_producto', 'p.nombre', 'p.unidad_base', 's.cantidad_disponible as fisico', 's.stock_minimo', 's.ultima_actualizacion')
            ->selectRaw('COALESCE(saldo.vendible, 0) as vendible, COALESCE(saldo.reservado, 0) as reservado')
            ->orderBy('p.nombre')->orderBy('p.id_producto');
    }

    private function lotes(Sucursal $sucursal): Builder
    {
        return $this->lotesBase($sucursal)->orderByRaw('CASE WHEN l.fecha_vencimiento IS NULL THEN 1 ELSE 0 END')
            ->orderBy('l.fecha_vencimiento')->orderBy('l.id_lote');
    }

    private function lotesBase(Sucursal $sucursal): Builder
    {
        $fecha = now($sucursal->zona_horaria);
        $reservas = DB::table('reserva_inventario')->where('id_sucursal', $sucursal->id)
            ->where('estado', 'activa')->where('vence_en', '>=', $fecha->toDateTimeString())
            ->select('id_lote')->selectRaw('SUM(cantidad) as reservado')->groupBy('id_lote');

        return DB::table('lote_inventario as l')->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
            ->leftJoinSub($reservas, 'r', 'r.id_lote', '=', 'l.id_lote')
            ->where('l.id_sucursal', $sucursal->id)
            ->select('l.id_lote', 'l.id_producto', 'p.nombre', 'p.unidad_base', 'l.codigo_lote', 'l.fecha_vencimiento', 'l.bloqueado',
                'l.cantidad_disponible as fisico')
            ->selectRaw('COALESCE(r.reservado, 0) as reservado')
            ->selectRaw("CASE WHEN l.bloqueado = 1 OR p.activo = 0 OR p.eliminado_en IS NOT NULL
                OR l.fecha_vencimiento < ? OR (p.requiere_vencimiento = 1 AND l.fecha_vencimiento IS NULL)
                OR (p.requiere_lote = 1 AND NULLIF(TRIM(l.codigo_lote), '') IS NULL)
                OR l.cantidad_disponible <= COALESCE(r.reservado, 0) THEN 0
                ELSE ROUND(l.cantidad_disponible - COALESCE(r.reservado, 0), 3) END as vendible", [$fecha->toDateString()]);
    }

    private function kardex(Sucursal $sucursal, array $filtros): Builder
    {
        return DB::table('movimiento_inventario as m')->join('producto as p', 'p.id_producto', '=', 'm.id_producto')
            ->leftJoin('lote_inventario as l', 'l.id_lote', '=', 'm.id_lote')
            ->where('m.id_sucursal', $sucursal->id)
            ->when(isset($filtros['tipo']), fn ($q) => $q->where('m.tipo', $filtros['tipo']))
            ->when(isset($filtros['desde']), fn ($q) => $q->where('m.fecha_movimiento', '>=', $filtros['desde'].' 00:00:00'))
            ->when(isset($filtros['hasta']), fn ($q) => $q->where('m.fecha_movimiento', '<=', $filtros['hasta'].' 23:59:59'))
            ->select('m.id_movimiento', 'm.fecha_movimiento', 'm.tipo', 'm.cantidad', 'm.referencia', 'm.reversa_de', 'p.nombre', 'p.unidad_base', 'l.codigo_lote')
            ->orderByDesc('m.fecha_movimiento')->orderByDesc('m.id_movimiento');
    }
}
