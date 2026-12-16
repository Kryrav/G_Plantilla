<?php

namespace App\Services\InventarioAlmacen;

use App\Models\Sucursal;
use Illuminate\Support\Facades\DB;

class LoteService extends InventarioAlmacenBase
{
    public function listar(Sucursal $sucursal, array $filtros): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $q = DB::table('lote_inventario as l')
            ->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
            ->leftJoin('detalle_entrada_inventario as de', 'de.id_detalle_entrada', '=', 'l.id_detalle_entrada')
            ->leftJoin('entrada_inventario as e', 'e.id_entrada', '=', 'de.id_entrada')
            ->where('l.id_sucursal', $sucursal->id)
            ->select('l.*', 'p.nombre as producto', 'p.unidad_base', 'p.requiere_lote', 'p.requiere_vencimiento', 'e.folio as recepcion_folio');

        if (! empty($filtros['q'])) {
            $t = '%'.$filtros['q'].'%';
            $q->where(fn ($w) => $w->where('p.nombre', 'like', $t)->orWhere('l.codigo_lote', 'like', $t)->orWhere('e.folio', 'like', $t));
        }
        if (! empty($filtros['producto'])) $q->where('l.id_producto', (int) $filtros['producto']);
        if (($filtros['disponibles'] ?? '') === '1') $q->where('l.cantidad_disponible', '>', 0);
        if (($filtros['vencimiento'] ?? '') === 'con') $q->whereNotNull('l.fecha_vencimiento');
        if (($filtros['vencimiento'] ?? '') === 'sin') $q->whereNull('l.fecha_vencimiento');
        if (($filtros['vencimiento'] ?? '') === 'vencidos') $q->whereNotNull('l.fecha_vencimiento')->whereDate('l.fecha_vencimiento', '<', $this->hoy($sucursal));

        // FEFO: primero vencen antes, nulos al final, luego menor id
        return $q->orderBy('p.nombre')
            ->orderByRaw('CASE WHEN l.fecha_vencimiento IS NULL THEN 1 ELSE 0 END')
            ->orderBy('l.fecha_vencimiento')
            ->orderBy('l.id_lote')
            ->paginate(20)->withQueryString();
    }

    public function disponiblesPorProducto(Sucursal $sucursal, int $productoId): Collection
    {
        return DB::table('lote_inventario as l')
            ->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
            ->where('l.id_sucursal', $sucursal->id)
            ->where('l.id_producto', $productoId)
            ->where('l.bloqueado', 0)
            ->where('l.cantidad_disponible', '>', 0)
            ->select('l.id_lote', 'l.codigo_lote', 'l.fecha_vencimiento', 'l.cantidad_disponible', 'l.costo_unitario', 'p.nombre as producto', 'p.unidad_base')
            ->orderByRaw('CASE WHEN l.fecha_vencimiento IS NULL THEN 1 ELSE 0 END')
            ->orderBy('l.fecha_vencimiento')
            ->orderBy('l.id_lote')
            ->get();
    }

    public function alertasVencimiento(Sucursal $sucursal, int $dias = 30): array
    {
        $hoy = now($sucursal->zona_horaria ?? config('app.timezone'))->toDateString();
        $limite = now($sucursal->zona_horaria ?? config('app.timezone'))->addDays($dias)->toDateString();
        $base = DB::table('lote_inventario as l')
            ->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
            ->where('l.id_sucursal', $sucursal->id)
            ->where('l.cantidad_disponible', '>', 0)
            ->whereNotNull('l.fecha_vencimiento')
            ->select('l.id_lote','l.codigo_lote','l.fecha_vencimiento','l.cantidad_disponible','p.nombre as producto','p.unidad_base','p.id_producto');

        $vencidos = (clone $base)->whereDate('l.fecha_vencimiento', '<', $hoy)->orderBy('l.fecha_vencimiento')->limit(50)->get();
        $porVencer = (clone $base)->whereDate('l.fecha_vencimiento', '>=', $hoy)->whereDate('l.fecha_vencimiento', '<=', $limite)->orderBy('l.fecha_vencimiento')->limit(50)->get();
        return ['vencidos' => $vencidos, 'por_vencer' => $porVencer, 'hoy' => $hoy, 'limite' => $limite, 'dias' => $dias];
    }
}
