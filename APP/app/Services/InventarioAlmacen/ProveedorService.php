<?php

namespace App\Services\InventarioAlmacen;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProveedorService
{
    public function listar(array $filtros)
    {
        $q = DB::table('proveedor')->whereNull('eliminado_en');
        if (! empty($filtros['q'])) {
            $t = '%'.$filtros['q'].'%';
            $q->where(fn ($w) => $w->where('razon_social', 'like', $t)->orWhere('ruc', 'like', $t)->orWhere('nombre_contacto', 'like', $t));
        }
        if (($filtros['estado'] ?? null) === 'activo') $q->where('activo', 1);
        if (($filtros['estado'] ?? null) === 'inactivo') $q->where('activo', 0);
        return $q->orderBy('razon_social')->paginate(20)->withQueryString();
    }

    public function obtener(int $id): object
    {
        $r = DB::table('proveedor')->where('id_proveedor', $id)->whereNull('eliminado_en')->first();
        if (! $r) abort(404);
        return $r;
    }

    public function guardar(array $datos, ?int $id = null): int
    {
        $payload = [
            'ruc' => $datos['ruc'],
            'razon_social' => $datos['razon_social'],
            'nombre_contacto' => $datos['nombre_contacto'] ?? null,
            'telefono' => $datos['telefono'] ?? null,
            'correo' => $datos['correo'] ?? null,
            'direccion' => $datos['direccion'] ?? null,
            'activo' => isset($datos['activo']) ? (int) $datos['activo'] : 1,
            'updated_at' => now(),
        ];
        if ($id) {
            $this->obtener($id);
            DB::table('proveedor')->where('id_proveedor', $id)->update($payload);
            return $id;
        }
        $payload['created_at'] = now();
        return (int) DB::table('proveedor')->insertGetId($payload);
    }

    public function resumen(int $proveedorId): array
    {
        $compras = DB::table('compra')
            ->where('id_proveedor', $proveedorId)
            ->where('estado', '<>', 'anulada');

        $totalComprado = (clone $compras)->sum('total_compra');
        $comprasVigentes = (clone $compras)->count();
        $ultimaCompra = (clone $compras)->orderByDesc('fecha_compra')->orderByDesc('id_compra')->first(['folio', 'fecha_compra', 'total_compra']);

        $productosDistintos = DB::table('detalle_compra as dc')
            ->join('compra as c', 'c.id_compra', '=', 'dc.id_compra')
            ->where('c.id_proveedor', $proveedorId)
            ->where('c.estado', '<>', 'anulada')
            ->distinct()
            ->count('dc.id_producto');

        $recepcionesVigentes = DB::table('entrada_inventario')
            ->where('id_proveedor', $proveedorId)
            ->where('estado', 'registrada')
            ->count();

        return [
            'compras_vigentes' => $comprasVigentes,
            'recepciones_vigentes' => $recepcionesVigentes,
            'productos_distintos' => $productosDistintos,
            'total_comprado' => (string) BigDecimal::of((string) $totalComprado)->toScale(2, RoundingMode::HalfUp),
            'ultima_compra' => $ultimaCompra,
        ];
    }

    public function productosAdquiridos(int $proveedorId): Collection
    {
        $rows = DB::table('detalle_compra as dc')
            ->join('compra as c', 'c.id_compra', '=', 'dc.id_compra')
            ->where('c.id_proveedor', $proveedorId)
            ->where('c.estado', '<>', 'anulada')
            ->orderBy('c.fecha_compra')
            ->orderBy('c.id_compra')
            ->orderBy('dc.id_detalle_compra')
            ->get([
                'dc.id_producto', 'dc.producto_nombre', 'dc.presentacion_nombre', 'dc.unidad_base',
                'dc.cantidad_paquetes', 'dc.unidades_por_paquete', 'dc.costo_por_paquete', 'dc.subtotal',
                'c.id_compra', 'c.fecha_compra', 'c.folio',
            ]);

        $agrupado = [];
        foreach ($rows as $r) {
            $id = (int) $r->id_producto;
            $cantidadBase = BigDecimal::of((string) $r->cantidad_paquetes)->multipliedBy((string) $r->unidades_por_paquete);
            $costoUnidad = BigDecimal::of((string) $r->unidades_por_paquete)->isGreaterThan(0)
                ? BigDecimal::of((string) $r->costo_por_paquete)->dividedBy((string) $r->unidades_por_paquete, 6, RoundingMode::HalfUp)
                : BigDecimal::zero();

            if (! isset($agrupado[$id])) {
                $agrupado[$id] = [
                    'id_producto' => $id,
                    'producto' => $r->producto_nombre,
                    'unidad_base' => $r->unidad_base,
                    'presentacion_ultima' => $r->presentacion_nombre,
                    'compras_ids' => [],
                    'cantidad_base' => BigDecimal::zero(),
                    'total_comprado' => BigDecimal::zero(),
                    'primer_costo' => $costoUnidad,
                    'ultimo_costo' => $costoUnidad,
                    'ultima_fecha' => $r->fecha_compra,
                    'ultimo_folio' => $r->folio,
                ];
            }

            $agrupado[$id]['compras_ids'][(int) $r->id_compra] = true;
            $agrupado[$id]['cantidad_base'] = $agrupado[$id]['cantidad_base']->plus($cantidadBase);
            $agrupado[$id]['total_comprado'] = $agrupado[$id]['total_comprado']->plus((string) $r->subtotal);
            $agrupado[$id]['ultimo_costo'] = $costoUnidad;
            $agrupado[$id]['ultima_fecha'] = $r->fecha_compra;
            $agrupado[$id]['ultimo_folio'] = $r->folio;
            $agrupado[$id]['presentacion_ultima'] = $r->presentacion_nombre;
        }

        $items = [];
        foreach ($agrupado as $p) {
            $compras = count($p['compras_ids']);
            $cantidadBase = $p['cantidad_base'];
            $promedio = $cantidadBase->isGreaterThan(0)
                ? $p['total_comprado']->dividedBy($cantidadBase, 6, RoundingMode::HalfUp)
                : BigDecimal::zero();

            $tendencia = 'sin_datos';
            $diferencia = BigDecimal::zero();
            $porcentaje = null;
            if ($compras >= 2) {
                $diferencia = $p['ultimo_costo']->minus($p['primer_costo']);
                if ($diferencia->isGreaterThan(0)) $tendencia = 'subio';
                elseif ($diferencia->isLessThan(0)) $tendencia = 'bajo';
                else $tendencia = 'igual';
                if ($p['primer_costo']->isGreaterThan(0)) {
                    $porcentaje = $diferencia->multipliedBy('100')->dividedBy($p['primer_costo'], 2, RoundingMode::HalfUp);
                }
            }

            $items[] = (object) [
                'id_producto' => $p['id_producto'],
                'producto' => $p['producto'],
                'unidad_base' => $p['unidad_base'],
                'presentacion_ultima' => $p['presentacion_ultima'],
                'compras' => $compras,
                'cantidad_base' => (string) $cantidadBase->toScale(3, RoundingMode::HalfUp),
                'total_comprado' => (string) $p['total_comprado']->toScale(2, RoundingMode::HalfUp),
                'ultimo_costo' => (string) $p['ultimo_costo']->toScale(6, RoundingMode::HalfUp),
                'promedio_costo' => (string) $promedio->toScale(6, RoundingMode::HalfUp),
                'primer_costo' => (string) $p['primer_costo']->toScale(6, RoundingMode::HalfUp),
                'tendencia' => $tendencia,
                'diferencia' => (string) $diferencia->toScale(6, RoundingMode::HalfUp),
                'porcentaje' => $porcentaje !== null ? (string) $porcentaje->toScale(2, RoundingMode::HalfUp) : null,
                'ultima_fecha' => $p['ultima_fecha'],
                'ultimo_folio' => $p['ultimo_folio'],
            ];
        }

        usort($items, fn ($a, $b) => strcmp($a->producto, $b->producto));
        return collect($items);
    }

    public function comparativaPrecios(int $proveedorId, Collection $productosAdquiridos): Collection
    {
        $ids = $productosAdquiridos->pluck('id_producto')->map(fn ($v) => (int) $v)->all();
        if ($ids === []) return collect();

        $rows = DB::table('detalle_compra as dc')
            ->join('compra as c', 'c.id_compra', '=', 'dc.id_compra')
            ->join('proveedor as p', 'p.id_proveedor', '=', 'c.id_proveedor')
            ->whereIn('dc.id_producto', $ids)
            ->where('c.estado', '<>', 'anulada')
            ->get(['dc.id_producto', 'dc.costo_por_paquete', 'dc.unidades_por_paquete', 'c.id_proveedor', 'p.razon_social']);

        $mejorPorProducto = [];
        foreach ($rows as $r) {
            $idProducto = (int) $r->id_producto;
            $unidades = BigDecimal::of((string) $r->unidades_por_paquete);
            if ($unidades->isLessThanOrEqualTo(0)) continue;
            $costo = BigDecimal::of((string) $r->costo_por_paquete)->dividedBy($unidades, 6, RoundingMode::HalfUp);
            $actual = $mejorPorProducto[$idProducto] ?? null;
            if ($actual === null || $costo->isLessThan($actual['costo'])) {
                $mejorPorProducto[$idProducto] = [
                    'costo' => $costo,
                    'id_proveedor' => (int) $r->id_proveedor,
                    'proveedor' => $r->razon_social,
                ];
            }
        }

        return $productosAdquiridos->map(function ($p) use ($proveedorId, $mejorPorProducto) {
            $mejor = $mejorPorProducto[$p->id_producto] ?? null;
            $miCosto = BigDecimal::of($p->ultimo_costo);
            $mejorCosto = $mejor ? $mejor['costo'] : $miCosto;
            $diferencia = $miCosto->minus($mejorCosto);
            $porcentaje = $mejorCosto->isGreaterThan(0)
                ? $diferencia->multipliedBy('100')->dividedBy($mejorCosto, 2, RoundingMode::HalfUp)
                : null;
            $esMejor = $mejor ? ((int) $mejor['id_proveedor'] === $proveedorId && $diferencia->isLessThanOrEqualTo(0)) : true;

            return (object) [
                'id_producto' => $p->id_producto,
                'producto' => $p->producto,
                'unidad_base' => $p->unidad_base,
                'mi_costo' => $p->ultimo_costo,
                'mejor_costo' => (string) $mejorCosto->toScale(6, RoundingMode::HalfUp),
                'mejor_proveedor' => $mejor['proveedor'] ?? '-',
                'mejor_es_este' => $esMejor,
                'diferencia' => (string) $diferencia->toScale(6, RoundingMode::HalfUp),
                'porcentaje' => $porcentaje !== null ? (string) $porcentaje->toScale(2, RoundingMode::HalfUp) : null,
            ];
        })->values();
    }

    public function stockValorizado(int $proveedorId): Collection
    {
        return DB::table('lote_inventario as l')
            ->join('detalle_entrada_inventario as de', 'de.id_detalle_entrada', '=', 'l.id_detalle_entrada')
            ->join('entrada_inventario as e', 'e.id_entrada', '=', 'de.id_entrada')
            ->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
            ->where('e.id_proveedor', $proveedorId)
            ->where('e.estado', 'registrada')
            ->where('l.cantidad_disponible', '>', 0)
            ->orderBy('p.nombre')
            ->orderByRaw('CASE WHEN l.fecha_vencimiento IS NULL THEN 1 ELSE 0 END')
            ->orderBy('l.fecha_vencimiento')
            ->orderBy('l.id_lote')
            ->get([
                'p.nombre as producto',
                'p.unidad_base',
                'l.codigo_lote',
                'l.fecha_vencimiento',
                'l.cantidad_disponible',
                'l.costo_unitario',
                DB::raw('ROUND(l.cantidad_disponible * COALESCE(l.costo_unitario, 0), 2) as valorizado'),
            ]);
    }
}