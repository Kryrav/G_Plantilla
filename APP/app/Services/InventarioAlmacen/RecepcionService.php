<?php

namespace App\Services\InventarioAlmacen;

use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecepcionService extends InventarioAlmacenBase
{
    public function listar(Sucursal $sucursal, array $filtros, ?UsuarioInterno $actor = null, ?string $alcance = null): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $q = DB::table('entrada_inventario as e')
            ->join('proveedor as p', 'p.id_proveedor', '=', 'e.id_proveedor')
            ->leftJoin('usuario_interno as u', 'u.id_persona', '=', 'e.id_persona')
            ->leftJoin('compra as c', 'c.id_compra', '=', 'e.id_compra')
            ->where('e.id_sucursal', $sucursal->id)
            ->when($alcance === 'propio' && $actor, fn ($w) => $w->where('e.id_persona', $actor->getKey()))
            ->select('e.*', 'p.razon_social as proveedor_actual', 'u.usuario as recibido_por, u.usuario as registrado_usuario', 'c.folio as compra_folio');

        if (! empty($filtros['q'])) {
            $t = '%'.$filtros['q'].'%';
            $q->where(fn ($w) => $w->where('e.folio', 'like', $t)->orWhere('e.numero_documento', 'like', $t)->orWhere('p.razon_social', 'like', $t)->orWhere('c.folio', 'like', $t));
        }
        if (! empty($filtros['estado'])) {
            $q->where('e.estado', $filtros['estado']);
        }
        return $q->orderByDesc('e.fecha_entrada')->orderByDesc('e.id_entrada')->paginate(20)->withQueryString();
    }

    public function obtener(Sucursal $sucursal, int $id, ?UsuarioInterno $actor = null, ?string $alcance = null): object
    {
        $doc = DB::table('entrada_inventario as e')
            ->join('proveedor as p', 'p.id_proveedor', '=', 'e.id_proveedor')
            ->leftJoin('usuario_interno as u', 'u.id_persona', '=', 'e.id_persona')
            ->leftJoin('compra as c', 'c.id_compra', '=', 'e.id_compra')
            ->where('e.id_sucursal', $sucursal->id)->where('e.id_entrada', $id)
            ->when($alcance === 'propio' && $actor, fn ($w) => $w->where('e.id_persona', $actor->getKey()))
            ->select('e.*', 'p.razon_social as proveedor_actual', 'u.usuario as recibido_por, u.usuario as registrado_usuario', 'c.folio as compra_folio', 'c.estado as compra_estado')
            ->first();
        if (! $doc) abort(404);
        return $doc;
    }

    public function detalles(int $entradaId): Collection
    {
        return DB::table('detalle_entrada_inventario as d')
            ->leftJoin('lote_inventario as l', 'l.id_detalle_entrada', '=', 'd.id_detalle_entrada')
            ->where('d.id_entrada', $entradaId)
            ->orderBy('d.id_detalle_entrada')
            ->select('d.*', 'l.id_lote', 'l.cantidad_disponible as lote_disponible', 'l.bloqueado')
            ->get();
    }

    public function comprasPendientes(Sucursal $sucursal, ?UsuarioInterno $actor = null, ?string $alcance = null): Collection
    {
        return DB::table('compra as c')
            ->join('proveedor as p', 'p.id_proveedor', '=', 'c.id_proveedor')
            ->where('c.id_sucursal', $sucursal->id)
            ->whereIn('c.estado', ['registrada', 'parcial'])
            ->when($alcance === 'propio' && $actor, fn ($w) => $w->where('c.registrado_por', $actor->getKey()))
            ->orderByDesc('c.fecha_compra')
            ->get(['c.id_compra', 'c.folio', 'c.fecha_compra', 'c.estado', 'c.total_compra', 'p.razon_social as proveedor']);
    }

    public function lineasCompraPendientes(int $compraId): Collection
    {
        $rows = DB::table('detalle_compra as dc')
            ->join('producto as p', 'p.id_producto', '=', 'dc.id_producto')
            ->where('dc.id_compra', $compraId)
            ->select('dc.*', 'p.requiere_lote', 'p.requiere_vencimiento')
            ->orderBy('dc.id_detalle_compra')
            ->get();

        $recibido = DB::table('detalle_entrada_inventario as de')
            ->join('entrada_inventario as e', 'e.id_entrada', '=', 'de.id_entrada')
            ->where('e.id_compra', $compraId)
            ->where('e.estado', 'registrada')
            ->whereNotNull('de.id_detalle_compra')
            ->groupBy('de.id_detalle_compra')
            ->selectRaw('de.id_detalle_compra, SUM(de.cantidad_paquetes) as recibido')
            ->pluck('recibido', 'id_detalle_compra');

        return $rows->map(function ($r) use ($recibido) {
            $rec = $this->decimal($recibido[$r->id_detalle_compra] ?? '0');
            $pend = $this->decimal($r->cantidad_paquetes)->minus($rec);
            $r->cantidad_recibida = (string) $rec->toScale(3, RoundingMode::HalfUp);
            $r->cantidad_pendiente = (string) ($pend->isNegative() ? $this->decimal('0')->toScale(3) : $pend->toScale(3, RoundingMode::HalfUp));
            return $r;
        });
    }

    public function proveedoresActivos(): Collection
    {
        return DB::table('proveedor')->where('activo', 1)->whereNull('eliminado_en')->orderBy('razon_social')->get(['id_proveedor', 'razon_social', 'ruc']);
    }

    public function presentacionesActivas(): Collection
    {
        return DB::table('producto_presentacion as pp')
            ->join('producto as p', 'p.id_producto', '=', 'pp.id_producto')
            ->where('pp.activo', 1)->where('p.activo', 1)->whereNull('p.eliminado_en')
            ->orderBy('p.nombre')->orderBy('pp.nombre')
            ->get(['pp.id', 'pp.id_producto', 'pp.nombre as presentacion', 'pp.unidades_por_presentacion', 'p.nombre as producto', 'p.unidad_base', 'p.requiere_lote', 'p.requiere_vencimiento', 'p.precio_compra as costo_referencial']);
    }

    public function datosProveedor(int $proveedorId): array
    {
        $presentaciones = $this->presentacionesActivas()->map(fn ($r) => [
            'id' => (int) $r->id,
            'id_producto' => (int) $r->id_producto,
            'producto' => $r->producto,
            'presentacion' => $r->presentacion,
            'unidades_por_presentacion' => (string) $r->unidades_por_presentacion,
            'unidad_base' => $r->unidad_base,
            'requiere_lote' => (bool) $r->requiere_lote,
            'requiere_vencimiento' => (bool) $r->requiere_vencimiento,
            'costo_referencial' => $r->costo_referencial !== null ? (string) $r->costo_referencial : null,
        ])->values()->all();

        $idsProv = DB::table('detalle_compra as dc')->join('compra as c', 'c.id_compra', '=', 'dc.id_compra')
            ->where('c.id_proveedor', $proveedorId)->where('c.estado', '<>', 'anulada')
            ->selectRaw('MAX(dc.id_detalle_compra) as id_detalle_compra')->groupBy('dc.id_producto_presentacion');
        $ultimos = DB::table('detalle_compra as dc')->joinSub($idsProv, 'u', fn ($j) => $j->on('u.id_detalle_compra', '=', 'dc.id_detalle_compra'))
            ->get(['dc.id_producto_presentacion', 'dc.costo_por_paquete', 'dc.id_producto'])->keyBy('id_producto_presentacion');

        $idsGlobal = DB::table('detalle_compra as dc')->join('compra as c', 'c.id_compra', '=', 'dc.id_compra')
            ->where('c.estado', '<>', 'anulada')
            ->selectRaw('MAX(dc.id_detalle_compra) as id_detalle_compra')->groupBy('dc.id_producto_presentacion');
        $ultimosGlobal = DB::table('detalle_compra as dc')->joinSub($idsGlobal, 'u', fn ($j) => $j->on('u.id_detalle_compra', '=', 'dc.id_detalle_compra'))
            ->get(['dc.id_producto_presentacion', 'dc.costo_por_paquete'])->keyBy('id_producto_presentacion');

        $habituales = []; $costos = [];
        foreach ($presentaciones as $pr) {
            $id = $pr['id']; $prov = $ultimos->get($id); $global = $ultimosGlobal->get($id);
            $costo = null; $origen = null;
            if ($prov) { $costo = (string) $prov->costo_por_paquete; $origen = 'proveedor'; $habituales[] = $id; }
            elseif ($global) { $costo = (string) $global->costo_por_paquete; $origen = 'otro_proveedor'; }
            else {
                $ref = $pr['costo_referencial']; $unidades = (float) $pr['unidades_por_presentacion'];
                if ($ref !== null && (float) $ref > 0 && $unidades > 0) {
                    $costo = (string) $this->decimal($ref)->multipliedBy($this->decimal((string) $pr['unidades_por_presentacion']))->toScale(2, RoundingMode::HalfUp);
                    $origen = 'referencial';
                }
            }
            $costos[$id] = ['costo_por_paquete' => $costo, 'origen' => $origen];
        }
        $productosProveedor = DB::table('detalle_compra as dc')->join('compra as c', 'c.id_compra', '=', 'dc.id_compra')
            ->where('c.id_proveedor', $proveedorId)->where('c.estado', '<>', 'anulada')
            ->distinct()->pluck('dc.id_producto')->map(fn ($v) => (int) $v)->values()->all();
        return ['presentaciones' => $presentaciones, 'habituales' => $habituales, 'costos' => $costos, 'productos_proveedor' => $productosProveedor];
    }

    public function registrar(array $datos, Sucursal $sucursal, UsuarioInterno $actor): int
    {
        return $this->ejecutar(function () use ($datos, $sucursal, $actor) {
            return DB::transaction(function () use ($datos, $sucursal, $actor) {
                return $this->idempotente('inventario-almacen.recepcion.registrar', (int) $actor->getKey(), (int) $sucursal->id, $datos['clave'] ?? null, $datos, function () use ($datos, $sucursal, $actor) {
                    $fecha = $datos['fecha_entrada'];
                    $gestion = $this->bloquearGestion($sucursal, $fecha);
                    $fechaHora = $fecha.' '.date('H:i:s');

                    $compra = null;
                    if (! empty($datos['id_compra'])) {
                        $compra = DB::table('compra')->where('id_compra', $datos['id_compra'])->where('id_sucursal', $sucursal->id)->lockForUpdate()->first();
                        if (! $compra) $this->fallar('id_compra', 'La compra no existe en la sucursal activa.');
                        if (! in_array($compra->estado, ['registrada', 'parcial'], true)) {
                            $this->fallar('id_compra', 'La compra ya fue recibida o anulada.');
                        }
                    }

                    $proveedorId = $compra ? (int) $compra->id_proveedor : (int) $datos['id_proveedor'];
                    $proveedor = DB::table('proveedor')->where('id_proveedor', $proveedorId)->where('activo', 1)->whereNull('eliminado_en')->first();
                    if (! $proveedor) $this->fallar('id_proveedor', 'Proveedor no vlido o inactivo.');

                    $lineas = $this->prepararLineas($datos, $compra);
                    $total = '0.00';
                    foreach ($lineas as $l) { $total = (string) $this->decimal($total)->plus($l['subtotal']); }
                    $total = $this->dinero($total);

                    $folio = $this->folioRecepcion($sucursal->id, $gestion);
                    $entradaId = DB::table('entrada_inventario')->insertGetId([
                        'id_proveedor' => $proveedor->id_proveedor,
                        'id_persona' => $actor->getKey(),
                        'id_sucursal' => $sucursal->id,
                        'numero_documento' => $datos['numero_documento'] ?? null,
                        'fecha_entrada' => $fechaHora,
                        'observaciones' => $datos['observaciones'] ?? null,
                        'total_compra' => $total,
                        'estado' => 'registrada',
                        'id_compra' => $compra->id_compra ?? null,
                        'gestion' => $gestion,
                        'folio' => $folio,
                        'proveedor_nombre' => $proveedor->razon_social,
                        'anulado_en' => null,
                        'anulado_por' => null,
                        'motivo_anulacion' => null,
                    ]);

                    foreach ($lineas as $l) {
                        $detalleId = DB::table('detalle_entrada_inventario')->insertGetId([
                            'id_entrada' => $entradaId,
                            'id_producto' => $l['id_producto'],
                            'id_producto_presentacion' => $l['id_producto_presentacion'],
                            'tipo_empaque_llegada' => $l['presentacion_nombre'],
                            'cantidad_paquetes' => $l['cantidad_paquetes'],
                            'unidades_por_paquete' => $l['unidades_por_paquete'],
                            'total_unidades_base' => $l['total_unidades_base'],
                            'costo_por_paquete' => $l['costo_por_paquete'],
                            'costo_por_unidad_base' => $l['costo_por_unidad_base'],
                            'subtotal' => $l['subtotal'],
                            'lote' => $l['lote'],
                            'fecha_vencimiento' => $l['fecha_vencimiento'] ?? null,
                            'id_sucursal' => $sucursal->id,
                            'id_detalle_compra' => $l['id_detalle_compra'],
                            'producto_nombre' => $l['producto_nombre'],
                            'presentacion_nombre' => $l['presentacion_nombre'],
                            'unidad_base_recepcion' => $l['unidad_base'],
                        ]);

                        $loteId = DB::table('lote_inventario')->insertGetId([
                            'id_producto' => $l['id_producto'],
                            'id_sucursal' => $sucursal->id,
                            'id_detalle_entrada' => $detalleId,
                            'codigo_lote' => $l['lote'],
                            'fecha_vencimiento' => $l['fecha_vencimiento'] ?? null,
                            'costo_unitario' => $l['costo_por_unidad_base'],
                            'cantidad_disponible' => 0,
                            'bloqueado' => 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        DB::table('movimiento_inventario')->insert([
                            'id_producto' => $l['id_producto'],
                            'id_persona' => $actor->getKey(),
                            'id_sucursal' => $sucursal->id,
                            'id_detalle_entrada' => $detalleId,
                            'tipo' => 'entrada',
                            'cantidad' => $l['total_unidades_base'],
                            'referencia' => $folio,
                            'motivo' => $compra ? 'Recepcin de compra '.$compra->folio : 'Recepcin directa',
                            'fecha_movimiento' => $fechaHora,
                            'id_lote' => $loteId,
                            'id_detalle_merma' => null,
                            'reversa_de' => null,
                        ]);
                    }

                    if ($compra) {
                        $this->actualizarEstadoCompra((int) $compra->id_compra);
                    }

                    $this->registrarAuditoria('recepcion.registrar', 'entrada_inventario:'.$entradaId, ['folio' => $folio, 'total' => $total, 'id_compra' => $compra->id_compra ?? null], $sucursal->id);
                    return $entradaId;
                });
            }, 3);
        });
    }

    public function anular(int $id, Sucursal $sucursal, UsuarioInterno $actor, string $motivo, ?string $alcance = null): void
    {
        $this->ejecutar(function () use ($id, $sucursal, $actor, $motivo, $alcance) {
            DB::transaction(function () use ($id, $sucursal, $actor, $motivo, $alcance) {
                $q = DB::table('entrada_inventario')->where('id_entrada', $id)->where('id_sucursal', $sucursal->id);
                if ($alcance === 'propio') $q->where('id_persona', $actor->getKey());
                $entrada = $q->lockForUpdate()->first();
                if (! $entrada) abort(404);
                if ($entrada->estado === 'anulada') $this->fallar('estado', 'La recepcin ya est anulada.');

                $movs = DB::table('movimiento_inventario as m')
                    ->join('detalle_entrada_inventario as d', 'd.id_detalle_entrada', '=', 'm.id_detalle_entrada')
                    ->where('d.id_entrada', $id)
                    ->where('m.tipo', 'entrada')
                    ->select('m.*')
                    ->lockForUpdate()->get();

                $fecha = $this->ahora($sucursal);
                foreach ($movs as $m) {
                    $yaRevertido = DB::table('movimiento_inventario')->where('reversa_de', $m->id_movimiento)->exists();
                    if ($yaRevertido) continue;
                    DB::table('movimiento_inventario')->insert([
                        'id_producto' => $m->id_producto,
                        'id_persona' => $actor->getKey(),
                        'id_sucursal' => $m->id_sucursal,
                        'id_detalle_entrada' => $m->id_detalle_entrada,
                        'tipo' => 'ajuste_salida',
                        'cantidad' => $m->cantidad,
                        'referencia' => $entrada->folio ?? ('ENT-'.$id),
                        'motivo' => 'Reversin por anulacin de recepcin: '.$motivo,
                        'fecha_movimiento' => $fecha,
                        'id_lote' => $m->id_lote,
                        'id_detalle_merma' => null,
                        'reversa_de' => $m->id_movimiento,
                    ]);
                }

                DB::table('entrada_inventario')->where('id_entrada', $id)->update([
                    'estado' => 'anulada',
                    'anulado_en' => $fecha,
                    'anulado_por' => $actor->getKey(),
                    'motivo_anulacion' => $motivo,
                ]);

                if ($entrada->id_compra) {
                    $this->actualizarEstadoCompra((int) $entrada->id_compra);
                }
                $this->registrarAuditoria('recepcion.anular', 'entrada_inventario:'.$id, ['folio' => $entrada->folio, 'motivo' => $motivo], $sucursal->id);
            }, 3);
        });
    }

    private function prepararLineas(array $datos, ?object $compra): array
    {
        $lineas = $datos['lineas'] ?? [];
        $out = [];

        if ($compra) {
            $pendientes = $this->lineasCompraPendientes((int) $compra->id_compra)->keyBy('id_detalle_compra');
            foreach ($lineas as $i => $l) {
                $dcId = (int) ($l['id_detalle_compra'] ?? 0);
                $dc = $pendientes->get($dcId);
                if (! $dc) $this->fallar("lineas.$i.id_detalle_compra", 'Rengln de compra invlido.');
                $cantidad = $this->decimal($l['cantidad_paquetes']);
                $pend = $this->decimal($dc->cantidad_pendiente);
                if ($cantidad->isLessThanOrEqualTo(0)) $this->fallar("lineas.$i.cantidad_paquetes", 'La cantidad debe ser mayor a 0.');
                if (! $cantidad->isEqualTo($cantidad->toScale(0, RoundingMode::Down))) {
                    $this->fallar("lineas.$i.cantidad_paquetes", 'La cantidad de paquetes debe ser un numero entero.');
                }
                if ($cantidad->isGreaterThan($pend)) $this->fallar("lineas.$i.cantidad_paquetes", 'La cantidad excede el pendiente ('.$dc->cantidad_pendiente.').');

                $prod = DB::table('producto')->where('id_producto', $dc->id_producto)->first();
                $this->validarLoteVencimiento($prod, $l, $i);

                $unidades = $this->decimal($dc->unidades_por_paquete);
                $costo = $this->decimal($dc->costo_por_paquete);
                $totalBase = $cantidad->multipliedBy($unidades)->toScale(3, RoundingMode::HalfUp);
                $subtotal = $cantidad->multipliedBy($costo)->toScale(2, RoundingMode::HalfUp);
                $costoUnidad = $unidades->isGreaterThan(0) ? $costo->dividedBy($unidades, 6, RoundingMode::HalfUp) : $this->decimal('0');

                $out[] = [
                    'id_producto' => (int) $dc->id_producto,
                    'id_producto_presentacion' => (int) $dc->id_producto_presentacion,
                    'producto_nombre' => $dc->producto_nombre,
                    'presentacion_nombre' => $dc->presentacion_nombre,
                    'unidad_base' => $dc->unidad_base,
                    'cantidad_paquetes' => $this->cantidad($cantidad),
                    'unidades_por_paquete' => $this->cantidad($unidades),
                    'total_unidades_base' => (string) $totalBase,
                    'costo_por_paquete' => $this->dinero($costo),
                    'costo_por_unidad_base' => (string) $costoUnidad->toScale(6, RoundingMode::HalfUp),
                    'subtotal' => (string) $subtotal,
                    'lote' => $this->normalizarLote($l['lote'] ?? null),
                    'fecha_vencimiento' => $l['fecha_vencimiento'] ?? null,
                    'id_detalle_compra' => $dcId,
                ];
            }
        } else {
            $ids = collect($lineas)->pluck('id_producto_presentacion')->map(fn ($v) => (int) $v)->all();
            $presentaciones = DB::table('producto_presentacion as pp')
                ->join('producto as p', 'p.id_producto', '=', 'pp.id_producto')
                ->whereIn('pp.id', $ids)
                ->get(['pp.id', 'pp.id_producto', 'pp.nombre as presentacion', 'pp.unidades_por_presentacion', 'pp.activo as pp_activo', 'p.nombre as producto', 'p.unidad_base', 'p.activo as p_activo', 'p.eliminado_en', 'p.requiere_lote', 'p.requiere_vencimiento'])
                ->keyBy('id');
            foreach ($lineas as $i => $l) {
                $pid = (int) ($l['id_producto_presentacion'] ?? 0);
                $p = $presentaciones->get($pid);
                if (! $p || (int) $p->pp_activo !== 1 || (int) $p->p_activo !== 1 || $p->eliminado_en !== null) {
                    $this->fallar("lineas.$i.id_producto_presentacion", 'Presentacin no vlida o inactiva.');
                }
                $this->validarLoteVencimiento($p, $l, $i);
                $cantidad = $this->decimal($l['cantidad_paquetes']);
                $costo = $this->decimal($l['costo_por_paquete']);
                $unidades = $this->decimal($p->unidades_por_presentacion);
                if ($cantidad->isLessThanOrEqualTo(0)) $this->fallar("lineas.$i.cantidad_paquetes", 'Cantidad invlida.');
                if (! $cantidad->isEqualTo($cantidad->toScale(0, RoundingMode::Down))) {
                    $this->fallar("lineas.$i.cantidad_paquetes", 'La cantidad de paquetes debe ser un numero entero.');
                }
                if ($costo->isLessThan(0)) $this->fallar("lineas.$i.costo_por_paquete", 'Costo invlido.');
                $totalBase = $cantidad->multipliedBy($unidades)->toScale(3, RoundingMode::HalfUp);
                $subtotal = $cantidad->multipliedBy($costo)->toScale(2, RoundingMode::HalfUp);
                $costoUnidad = $unidades->isGreaterThan(0) ? $costo->dividedBy($unidades, 6, RoundingMode::HalfUp) : $this->decimal('0');
                $out[] = [
                    'id_producto' => (int) $p->id_producto,
                    'id_producto_presentacion' => $pid,
                    'producto_nombre' => $p->producto,
                    'presentacion_nombre' => $p->presentacion,
                    'unidad_base' => $p->unidad_base,
                    'cantidad_paquetes' => $this->cantidad($cantidad),
                    'unidades_por_paquete' => $this->cantidad($unidades),
                    'total_unidades_base' => (string) $totalBase,
                    'costo_por_paquete' => $this->dinero($costo),
                    'costo_por_unidad_base' => (string) $costoUnidad->toScale(6, RoundingMode::HalfUp),
                    'subtotal' => (string) $subtotal,
                    'lote' => $this->normalizarLote($l['lote'] ?? null),
                    'fecha_vencimiento' => $l['fecha_vencimiento'] ?? null,
                    'id_detalle_compra' => null,
                ];
            }
        }
        if ($out === []) $this->fallar('lineas', 'Agrega al menos un rengln.');
        return $out;
    }

    private function validarLoteVencimiento(object $producto, array $linea, int $i): void
    {
        $requiereLote = (bool) ($producto->requiere_lote ?? false);
        $requiereVenc = (bool) ($producto->requiere_vencimiento ?? false);
        $lote = $this->normalizarLote($linea['lote'] ?? null);
        $venc = $linea['fecha_vencimiento'] ?? null;
        if ($requiereLote && $lote === null) $this->fallar("lineas.$i.lote", 'El producto requiere cdigo de lote.');
        if ($requiereVenc && empty($venc)) $this->fallar("lineas.$i.fecha_vencimiento", 'El producto requiere fecha de vencimiento.');
    }

    private function normalizarLote($v): ?string
    {
        $v = is_string($v) ? trim($v) : $v;
        return $v === '' || $v === null ? null : $v;
    }

    private function actualizarEstadoCompra(int $compraId): void
    {
        $lineas = DB::table('detalle_compra')->where('id_compra', $compraId)->get(['id_detalle_compra', 'cantidad_paquetes']);
        $recibido = DB::table('detalle_entrada_inventario as de')
            ->join('entrada_inventario as e', 'e.id_entrada', '=', 'de.id_entrada')
            ->where('e.id_compra', $compraId)->where('e.estado', 'registrada')->whereNotNull('de.id_detalle_compra')
            ->groupBy('de.id_detalle_compra')->selectRaw('id_detalle_compra, SUM(cantidad_paquetes) as recibido')->pluck('recibido', 'id_detalle_compra');

        $todo = true; $algo = false;
        foreach ($lineas as $l) {
            $rec = $this->decimal($recibido[$l->id_detalle_compra] ?? '0');
            $cant = $this->decimal($l->cantidad_paquetes);
            if ($rec->isGreaterThan(0)) $algo = true;
            if ($rec->isLessThan($cant)) $todo = false;
        }
        $estado = $todo ? 'recibida' : ($algo ? 'parcial' : 'registrada');
        DB::table('compra')->where('id_compra', $compraId)->update(['estado' => $estado, 'updated_at' => now()]);
    }

    private function folioRecepcion(int $sucursal, int $gestion): string
    {
        $n = $this->correlativos->siguienteRecepcion($sucursal, $gestion);
        return 'REC-'.$gestion.'-'.str_pad((string) $n, 6, '0', STR_PAD_LEFT);
    }
}