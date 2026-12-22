<?php

namespace App\Services\InventarioAlmacen;

use App\Models\Sucursal;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CostoProductoService
{
    public function listado(Sucursal $sucursal, array $filtros): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $ultimo = DB::table('detalle_entrada_inventario as de')
            ->join('entrada_inventario as e', 'e.id_entrada', '=', 'de.id_entrada')
            ->join('proveedor as prov', 'prov.id_proveedor', '=', 'e.id_proveedor')
            ->where('e.id_sucursal', $sucursal->id)
            ->where('e.estado', 'registrada')
            ->select(
                'de.id_producto',
                'de.costo_por_unidad_base',
                'e.fecha_entrada',
                'prov.razon_social as proveedor',
                DB::raw('ROW_NUMBER() OVER (PARTITION BY de.id_producto ORDER BY e.fecha_entrada DESC, de.id_detalle_entrada DESC) as rn')
            );

        $q = DB::table('producto as p')
            ->leftJoin('categoria as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->leftJoin('proveedor as pref', 'pref.id_proveedor', '=', 'p.id_proveedor_preferente')
            ->leftJoin('stock_actual as s', function ($j) use ($sucursal) {
                $j->on('s.id_producto', '=', 'p.id_producto')->where('s.id_sucursal', '=', $sucursal->id);
            })
            ->leftJoinSub($ultimo, 'uc', function ($j) {
                $j->on('uc.id_producto', '=', 'p.id_producto')->where('uc.rn', '=', 1);
            })
            ->leftJoin('lote_inventario as l', function ($j) use ($sucursal) {
                $j->on('l.id_producto', '=', 'p.id_producto')
                    ->where('l.id_sucursal', '=', $sucursal->id)
                    ->where('l.cantidad_disponible', '>', 0);
            })
            ->whereNull('p.eliminado_en')
            ->groupBy(
                'p.id_producto', 'p.nombre', 'p.unidad_base', 'p.codigo_barras', 'p.precio_compra', 'p.precio_venta',
                'p.activo', 'c.nombre', 'pref.razon_social', 's.cantidad_disponible', 'uc.costo_por_unidad_base', 'uc.fecha_entrada', 'uc.proveedor'
            )
            ->select(
                'p.id_producto', 'p.nombre', 'p.unidad_base', 'p.codigo_barras', 'p.precio_compra', 'p.precio_venta', 'p.activo',
                'c.nombre as categoria', 'pref.razon_social as proveedor_preferente',
                DB::raw('COALESCE(s.cantidad_disponible,0) as cantidad_disponible'),
                'uc.costo_por_unidad_base as ultimo_costo', 'uc.fecha_entrada as ultimo_costo_fecha', 'uc.proveedor as ultimo_proveedor',
                DB::raw('CASE WHEN SUM(l.cantidad_disponible) > 0 THEN ROUND(SUM(l.cantidad_disponible * l.costo_unitario) / SUM(l.cantidad_disponible), 6) ELSE NULL END as costo_promedio')
            );

        if (! empty($filtros['q'])) {
            $t = '%'.$filtros['q'].'%';
            $q->where(fn ($w) => $w->where('p.nombre', 'like', $t)->orWhere('p.codigo_barras', 'like', $t)->orWhere('c.nombre', 'like', $t));
        }
        if (! empty($filtros['categoria'])) $q->where('p.id_categoria', (int) $filtros['categoria']);
        if (($filtros['estado'] ?? '') === 'activo') $q->where('p.activo', 1);
        if (($filtros['estado'] ?? '') === 'inactivo') $q->where('p.activo', 0);
        if (($filtros['precio'] ?? '') === 'sin_venta') $q->whereRaw('COALESCE(p.precio_venta,0) <= 0');
        if (($filtros['precio'] ?? '') === 'con_venta') $q->whereRaw('COALESCE(p.precio_venta,0) > 0');

        return $q->orderByRaw('COALESCE(c.nombre, "ZZZ") asc')->orderBy('p.nombre')->paginate(25)->withQueryString();
    }

    public function categorias(): Collection
    {
        return DB::table('categoria')->orderBy('nombre')->get(['id_categoria', 'nombre', 'activo']);
    }

    public function producto(int $id): object
    {
        $p = DB::table('producto as p')
            ->leftJoin('categoria as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->leftJoin('proveedor as prov', 'prov.id_proveedor', '=', 'p.id_proveedor_preferente')
            ->where('p.id_producto', $id)
            ->select('p.*', 'c.nombre as categoria', 'prov.razon_social as proveedor_preferente')
            ->first();
        if (! $p) abort(404);
        return $p;
    }

    public function presentaciones(int $productoId): Collection
    {
        return DB::table('producto_presentacion')
            ->where('id_producto', $productoId)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'unidades_por_presentacion', 'modo', 'precio', 'descuento_pct', 'activo', 'codigo_barras']);
    }

    public function historialAdquisicion(int $productoId, ?int $proveedorId = null): Collection
    {
        return DB::table('detalle_compra as dc')
            ->join('compra as c', 'c.id_compra', '=', 'dc.id_compra')
            ->join('proveedor as prov', 'prov.id_proveedor', '=', 'c.id_proveedor')
            ->leftJoin('sucursal as s', 's.id', '=', 'c.id_sucursal')
            ->where('dc.id_producto', $productoId)
            ->when($proveedorId, fn ($q) => $q->where('c.id_proveedor', $proveedorId))
            ->orderByDesc('c.fecha_compra')->orderByDesc('dc.id_detalle_compra')
            ->limit(100)
            ->get([
                'c.id_compra', 'c.folio', 'c.fecha_compra', 'c.estado as compra_estado', 'c.id_proveedor',
                'prov.razon_social as proveedor', 's.nombre as sucursal',
                'dc.presentacion_nombre', 'dc.cantidad_paquetes', 'dc.unidades_por_paquete', 'dc.costo_por_paquete', 'dc.subtotal', 'dc.unidad_base',
            ]);
    }

    public function historialRecepcion(int $productoId, ?int $sucursalId = null): Collection
    {
        return DB::table('detalle_entrada_inventario as de')
            ->join('entrada_inventario as e', 'e.id_entrada', '=', 'de.id_entrada')
            ->join('proveedor as prov', 'prov.id_proveedor', '=', 'e.id_proveedor')
            ->where('de.id_producto', $productoId)
            ->where('e.estado', 'registrada')
            ->when($sucursalId, fn ($q) => $q->where('e.id_sucursal', $sucursalId))
            ->orderByDesc('e.fecha_entrada')->orderByDesc('de.id_detalle_entrada')
            ->limit(100)
            ->get([
                'e.id_entrada', 'e.folio', 'e.fecha_entrada', 'e.id_proveedor', 'prov.razon_social as proveedor',
                'de.presentacion_nombre', 'de.cantidad_paquetes', 'de.unidades_por_paquete', 'de.total_unidades_base',
                'de.costo_por_paquete', 'de.costo_por_unidad_base', 'de.subtotal', 'de.lote', 'de.fecha_vencimiento', 'de.unidad_base_recepcion as unidad_base',
            ]);
    }

    public function proveedoresProducto(int $productoId): Collection
    {
        return DB::table('detalle_compra as dc')
            ->join('compra as c', 'c.id_compra', '=', 'dc.id_compra')
            ->join('proveedor as prov', 'prov.id_proveedor', '=', 'c.id_proveedor')
            ->where('dc.id_producto', $productoId)
            ->where('c.estado', '<>', 'anulada')
            ->groupBy('c.id_proveedor', 'prov.razon_social')
            ->orderBy('prov.razon_social')
            ->get(['c.id_proveedor', 'prov.razon_social as proveedor']);
    }

    public function resumenProducto(int $productoId, Sucursal $sucursal): array
    {
        $stock = DB::table('stock_actual')->where('id_producto', $productoId)->where('id_sucursal', $sucursal->id)->value('cantidad_disponible');
        $lotes = DB::table('lote_inventario')
            ->where('id_producto', $productoId)->where('id_sucursal', $sucursal->id)->where('cantidad_disponible', '>', 0)
            ->selectRaw('COALESCE(SUM(cantidad_disponible),0) as unidades, COALESCE(SUM(cantidad_disponible * costo_unitario),0) as valorizado, CASE WHEN SUM(cantidad_disponible)>0 THEN SUM(cantidad_disponible * costo_unitario)/SUM(cantidad_disponible) ELSE NULL END as promedio')
            ->first();
        $ultimo = DB::table('detalle_entrada_inventario as de')
            ->join('entrada_inventario as e', 'e.id_entrada', '=', 'de.id_entrada')
            ->join('proveedor as prov', 'prov.id_proveedor', '=', 'e.id_proveedor')
            ->where('de.id_producto', $productoId)->where('e.id_sucursal', $sucursal->id)->where('e.estado', 'registrada')
            ->orderByDesc('e.fecha_entrada')->orderByDesc('de.id_detalle_entrada')
            ->first(['de.costo_por_unidad_base', 'de.costo_por_paquete', 'e.fecha_entrada', 'prov.razon_social as proveedor', 'e.folio']);

        return [
            'stock' => (string) ($stock ?? '0'),
            'costo_promedio' => $lotes && $lotes->promedio !== null ? (string) BigDecimal::of((string) $lotes->promedio)->toScale(6, RoundingMode::HalfUp) : null,
            'valorizado' => (string) BigDecimal::of((string) ($lotes->valorizado ?? 0))->toScale(2, RoundingMode::HalfUp),
            'ultimo_costo' => $ultimo && $ultimo->costo_por_unidad_base !== null ? (string) BigDecimal::of((string) $ultimo->costo_por_unidad_base)->toScale(6, RoundingMode::HalfUp) : null,
            'ultimo_proveedor' => $ultimo->proveedor ?? null,
            'ultimo_fecha' => $ultimo->fecha_entrada ?? null,
            'ultimo_folio' => $ultimo->folio ?? null,
        ];
    }
}
