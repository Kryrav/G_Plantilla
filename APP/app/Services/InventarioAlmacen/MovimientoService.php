<?php

namespace App\Services\InventarioAlmacen;

use App\Models\Sucursal;
use Illuminate\Support\Facades\DB;

class MovimientoService extends InventarioAlmacenBase
{
    public function kardex(Sucursal $sucursal, array $filtros): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $q = DB::table('movimiento_inventario as m')
            ->join('producto as p', 'p.id_producto', '=', 'm.id_producto')
            ->leftJoin('usuario_interno as u', 'u.id_persona', '=', 'm.id_persona')
            ->leftJoin('lote_inventario as l', 'l.id_lote', '=', 'm.id_lote')
            ->leftJoin('detalle_entrada_inventario as de', 'de.id_detalle_entrada', '=', 'm.id_detalle_entrada')
            ->leftJoin('entrada_inventario as e', 'e.id_entrada', '=', 'de.id_entrada')
            ->where('m.id_sucursal', $sucursal->id)
            ->select('m.*', 'p.nombre as producto', 'p.unidad_base', 'u.usuario as responsable', 'l.codigo_lote', 'l.fecha_vencimiento', 'e.folio as recepcion_folio');

        if (! empty($filtros['producto'])) $q->where('m.id_producto', (int) $filtros['producto']);
        if (! empty($filtros['tipo'])) $q->where('m.tipo', $filtros['tipo']);
        if (! empty($filtros['desde'])) $q->whereDate('m.fecha_movimiento', '>=', $filtros['desde']);
        if (! empty($filtros['hasta'])) $q->whereDate('m.fecha_movimiento', '<=', $filtros['hasta']);
        if (! empty($filtros['q'])) {
            $t = '%'.$filtros['q'].'%';
            $q->where(fn ($w) => $w->where('p.nombre', 'like', $t)->orWhere('m.referencia', 'like', $t)->orWhere('l.codigo_lote', 'like', $t));
        }

        return $q->orderByDesc('m.fecha_movimiento')->orderByDesc('m.id_movimiento')->paginate(25)->withQueryString();
    }

    public function resumenKardexProductos(Sucursal $sucursal, array $filtros): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $q = DB::table('producto as p')
            ->leftJoin('stock_actual as s', function ($j) use ($sucursal) {
                $j->on('s.id_producto', '=', 'p.id_producto')->where('s.id_sucursal', '=', $sucursal->id);
            })
            ->leftJoin('categoria as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->leftJoin('movimiento_inventario as m', function ($j) use ($sucursal) {
                $j->on('m.id_producto', '=', 'p.id_producto')->where('m.id_sucursal', '=', $sucursal->id);
            })
            ->where('p.activo', 1)->whereNull('p.eliminado_en')
            ->groupBy('p.id_producto', 'p.nombre', 'p.unidad_base', 'p.codigo_barras', 'c.nombre', 's.cantidad_disponible')
            ->select(
                'p.id_producto', 'p.nombre', 'p.unidad_base', 'p.codigo_barras', 'c.nombre as categoria',
                DB::raw('COALESCE(s.cantidad_disponible,0) as cantidad_disponible'),
                DB::raw("SUM(CASE WHEN m.tipo IN ('entrada','ajuste_entrada') THEN m.cantidad ELSE 0 END) as entradas"),
                DB::raw("SUM(CASE WHEN m.tipo IN ('salida','ajuste_salida') THEN m.cantidad ELSE 0 END) as salidas"),
                DB::raw('MAX(m.fecha_movimiento) as ultimo_movimiento')
            );

        if (! empty($filtros['q'])) {
            $t = '%'.$filtros['q'].'%';
            $q->where(fn ($w) => $w->where('p.nombre', 'like', $t)->orWhere('p.codigo_barras', 'like', $t)->orWhere('c.nombre', 'like', $t));
        }
        if (! empty($filtros['categoria'])) $q->where('p.id_categoria', (int) $filtros['categoria']);

        return $q->orderBy('p.nombre')->paginate(25)->withQueryString();
    }

    public function productoKardex(Sucursal $sucursal, int $idProducto): object
    {
        $p = DB::table('producto as p')
            ->leftJoin('categoria as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->where('p.id_producto', $idProducto)
            ->select('p.id_producto', 'p.nombre', 'p.unidad_base', 'p.codigo_barras', 'c.nombre as categoria')
            ->first();
        if (! $p) abort(404);
        return $p;
    }

    public function resumenProducto(Sucursal $sucursal, int $idProducto): object
    {
        $row = DB::table('producto as p')
            ->leftJoin('stock_actual as s', function ($j) use ($sucursal) {
                $j->on('s.id_producto', '=', 'p.id_producto')->where('s.id_sucursal', '=', $sucursal->id);
            })
            ->leftJoin('movimiento_inventario as m', function ($j) use ($sucursal, $idProducto) {
                $j->on('m.id_producto', '=', 'p.id_producto')->where('m.id_sucursal', '=', $sucursal->id);
            })
            ->where('p.id_producto', $idProducto)
            ->groupBy('p.id_producto', 's.cantidad_disponible')
            ->select(
                DB::raw('COALESCE(s.cantidad_disponible,0) as cantidad_disponible'),
                DB::raw("COALESCE(SUM(CASE WHEN m.tipo IN ('entrada','ajuste_entrada') THEN m.cantidad ELSE 0 END),0) as entradas"),
                DB::raw("COALESCE(SUM(CASE WHEN m.tipo IN ('salida','ajuste_salida') THEN m.cantidad ELSE 0 END),0) as salidas")
            )->first();
        return $row ?: (object) ['cantidad_disponible' => 0, 'entradas' => 0, 'salidas' => 0];
    }

    public function kardexProducto(Sucursal $sucursal, int $idProducto, array $filtros): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $filtros['producto'] = $idProducto;
        return $this->kardex($sucursal, $filtros);
    }

    public function resumenStock(Sucursal $sucursal, array $filtros): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $q = DB::table('producto as p')
            ->leftJoin('stock_actual as s', function ($j) use ($sucursal) {
                $j->on('s.id_producto', '=', 'p.id_producto')->where('s.id_sucursal', '=', $sucursal->id);
            })
            ->leftJoin('categoria as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->where('p.activo', 1)->whereNull('p.eliminado_en')
            ->select('p.id_producto', 'p.nombre', 'p.unidad_base', 'p.codigo_barras', 'c.nombre as categoria',
                DB::raw('COALESCE(s.cantidad_disponible,0) as cantidad_disponible'),
                DB::raw('COALESCE(s.stock_minimo,0) as stock_minimo'),
                DB::raw('CASE WHEN s.id_producto IS NULL THEN 0 ELSE 1 END as asignado_sucursal'),
                's.ultima_actualizacion');

        if (! empty($filtros['q'])) {
            $t = '%'.$filtros['q'].'%';
            $q->where(fn ($w) => $w->where('p.nombre', 'like', $t)->orWhere('p.codigo_barras', 'like', $t)->orWhere('c.nombre', 'like', $t));
        }
        if (! empty($filtros['producto'])) $q->where('p.id_producto', (int) $filtros['producto']);
        if (! empty($filtros['categoria'])) $q->where('p.id_categoria', (int) $filtros['categoria']);
        if (($filtros['stock'] ?? '') === 'bajo') $q->whereNotNull('s.id_producto')->whereRaw('COALESCE(s.cantidad_disponible,0) <= COALESCE(s.stock_minimo,0)');
        if (($filtros['stock'] ?? '') === 'con') $q->whereNotNull('s.id_producto')->whereRaw('COALESCE(s.cantidad_disponible,0) > 0');
        if (($filtros['stock'] ?? '') === 'sin') $q->whereNotNull('s.id_producto')->whereRaw('COALESCE(s.cantidad_disponible,0) = 0');
        if (($filtros['stock'] ?? '') === 'no_asignado') $q->whereNull('s.id_producto');

        return $q->orderByRaw('COALESCE(c.nombre, "ZZZ") asc')->orderBy('p.nombre')->paginate(25)->withQueryString();
    }

    public function resumenStockIndicadores(Sucursal $sucursal): array
    {
        $row = DB::table('producto as p')
            ->leftJoin('stock_actual as s', function ($j) use ($sucursal) {
                $j->on('s.id_producto', '=', 'p.id_producto')->where('s.id_sucursal', '=', $sucursal->id);
            })
            ->where('p.activo', 1)->whereNull('p.eliminado_en')
            ->selectRaw('COUNT(*) as productos')
            ->selectRaw('SUM(CASE WHEN COALESCE(s.cantidad_disponible,0) = 0 THEN 1 ELSE 0 END) as sin_stock')
            ->selectRaw('SUM(CASE WHEN COALESCE(s.cantidad_disponible,0) <= COALESCE(s.stock_minimo,0) THEN 1 ELSE 0 END) as bajo')
            ->first();

        return [
            'productos' => (int) ($row->productos ?? 0),
            'sin_stock' => (int) ($row->sin_stock ?? 0),
            'bajo' => (int) ($row->bajo ?? 0),
        ];
    }

    public function categorias(): \Illuminate\Support\Collection
    {
        return DB::table('categoria')->where('activo', 1)->whereNull('eliminado_en')->orderBy('nombre')->get(['id_categoria', 'nombre']);
    }

    public function productosBajoStock(Sucursal $sucursal): \Illuminate\Support\Collection
    {
        return DB::table('producto as p')
            ->leftJoin('stock_actual as s', function ($j) use ($sucursal) {
                $j->on('s.id_producto', '=', 'p.id_producto')->where('s.id_sucursal', '=', $sucursal->id);
            })
            ->leftJoin('categoria as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->where('p.activo', 1)->whereNull('p.eliminado_en')
            ->whereNotNull('s.id_producto')
            ->whereRaw('COALESCE(s.cantidad_disponible,0) <= COALESCE(s.stock_minimo,0)')
            ->select('p.id_producto','p.nombre','p.unidad_base','c.nombre as categoria', DB::raw('COALESCE(s.cantidad_disponible,0) as cantidad_disponible'), DB::raw('COALESCE(s.stock_minimo,0) as stock_minimo'))
            ->orderByRaw('COALESCE(s.cantidad_disponible,0) asc')
            ->orderBy('p.nombre')
            ->limit(100)
            ->get();
    }

    public function productos(): \Illuminate\Support\Collection
    {
        return DB::table('producto')->where('activo', 1)->whereNull('eliminado_en')->orderBy('nombre')->get(['id_producto', 'nombre', 'unidad_base']);
    }
}
