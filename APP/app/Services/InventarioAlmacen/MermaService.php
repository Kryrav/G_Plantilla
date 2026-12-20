<?php

namespace App\Services\InventarioAlmacen;

use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class MermaService extends InventarioAlmacenBase
{
    public function listar(Sucursal $sucursal, array $filtros): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $q = DB::table('merma_inventario as m')
            ->leftJoin('usuario_interno as u', 'u.id_persona', '=', 'm.solicitado_por')
            ->leftJoin('usuario_interno as ua', 'ua.id_persona', '=', 'm.aprobado_por')
            ->where('m.id_sucursal', $sucursal->id)
            ->select('m.*', 'u.usuario as solicitado_usuario', 'ua.usuario as aprobado_usuario');

        if (! empty($filtros['estado'])) $q->where('m.estado', $filtros['estado']);
        if (! empty($filtros['id_categoria'])) {
            $cat = (int) $filtros['id_categoria'];
            $q->whereExists(function ($sub) use ($cat) {
                $sub->selectRaw('1')
                    ->from('detalle_merma_inventario as dm')
                    ->join('lote_inventario as l', 'l.id_lote', '=', 'dm.id_lote')
                    ->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
                    ->whereColumn('dm.id_merma', 'm.id_merma')
                    ->where('p.id_categoria', $cat);
            });
        }
        return $q->orderByDesc('m.created_at')->orderByDesc('m.id_merma')->paginate(20)->withQueryString();
    }

    public function obtener(Sucursal $sucursal, int $id): object
    {
        $m = DB::table('merma_inventario as m')
            ->leftJoin('usuario_interno as u', 'u.id_persona', '=', 'm.solicitado_por')
            ->leftJoin('usuario_interno as ua', 'ua.id_persona', '=', 'm.aprobado_por')
            ->where('m.id_sucursal', $sucursal->id)->where('m.id_merma', $id)
            ->select('m.*', 'u.usuario as solicitado_usuario', 'ua.usuario as aprobado_usuario')
            ->first();
        if (! $m) abort(404);
        return $m;
    }

    public function detalles(int $mermaId): Collection
    {
        return DB::table('detalle_merma_inventario as d')
            ->join('lote_inventario as l', 'l.id_lote', '=', 'd.id_lote')
            ->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
            ->leftJoin('detalle_entrada_inventario as de', 'de.id_detalle_entrada', '=', 'l.id_detalle_entrada')
            ->where('d.id_merma', $mermaId)
            ->orderBy('d.id_detalle_merma')
            ->select('d.*', 'p.id_producto', 'p.nombre as producto', 'p.unidad_base', 'l.codigo_lote', 'l.cantidad_disponible as lote_disponible', 'l.fecha_vencimiento', 'de.costo_por_unidad_base as costo_unitario_ref')
            ->get();
    }

    public function resumenPorCategoria(Sucursal $sucursal, array $filtros = []): \Illuminate\Support\Collection
    {
        $q = DB::table('detalle_merma_inventario as dm')
            ->join('merma_inventario as m', 'm.id_merma', '=', 'dm.id_merma')
            ->join('lote_inventario as l', 'l.id_lote', '=', 'dm.id_lote')
            ->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
            ->leftJoin('categoria as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->where('m.id_sucursal', $sucursal->id)
            ->where('m.estado', 'confirmada')
            ->selectRaw("COALESCE(c.nombre, 'Sin categoria') as categoria")
            ->selectRaw('COUNT(DISTINCT m.id_merma) as mermas')
            ->selectRaw('COUNT(dm.id_detalle_merma) as lineas')
            ->selectRaw('SUM(dm.cantidad) as cantidad_total')
            ->groupBy('c.id_categoria', 'c.nombre')
            ->orderBy('categoria');

        if (! empty($filtros['categoria'])) {
            $q->where('p.id_categoria', (int) $filtros['categoria']);
        }

        return $q->get();
    }

    public function productosConStock(Sucursal $sucursal): Collection
    {
        return DB::table('producto as p')
            ->join('stock_actual as s', fn ($j) => $j->on('s.id_producto', '=', 'p.id_producto')->where('s.id_sucursal', '=', $sucursal->id))
            ->where('p.activo', 1)->whereNull('p.eliminado_en')
            ->where('s.cantidad_disponible', '>', 0)
            ->orderBy('p.nombre')
            ->get(['p.id_producto', 'p.nombre', 'p.unidad_base', 'p.requiere_lote', 'p.requiere_vencimiento', 's.cantidad_disponible']);
    }

    public function lotesDisponibles(Sucursal $sucursal, ?int $productoId = null): Collection
    {
        $q = DB::table('lote_inventario as l')
            ->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
            ->leftJoin('detalle_entrada_inventario as de', 'de.id_detalle_entrada', '=', 'l.id_detalle_entrada')
            ->where('l.id_sucursal', $sucursal->id)
            ->where('l.bloqueado', 0)
            ->where('l.cantidad_disponible', '>', 0)
            ->select('l.id_lote', 'l.id_producto', 'p.nombre as producto', 'p.unidad_base', 'l.codigo_lote', 'l.fecha_vencimiento', 'l.cantidad_disponible', 'de.costo_por_unidad_base as costo_unitario')
            ->orderBy('p.nombre')->orderByRaw('CASE WHEN l.fecha_vencimiento IS NULL THEN 1 ELSE 0 END')->orderBy('l.fecha_vencimiento');
        if ($productoId) $q->where('l.id_producto', $productoId);
        return $q->get();
    }

    public function crearBorrador(array $datos, Sucursal $sucursal, UsuarioInterno $actor): int
    {
        $clave = $datos['clave'] ?? null;
        $payload = Arr::except($datos, ['clave']);
        return $this->idempotente('merma.crear', (int) $actor->getKey(), (int) $sucursal->id, $clave, $payload, function () use ($datos, $sucursal, $actor) {
            return $this->ejecutar(function () use ($datos, $sucursal, $actor) {
            return DB::transaction(function () use ($datos, $sucursal, $actor) {
                $lineas = $this->prepararLineas($datos['lineas'], $sucursal);
                $id = DB::table('merma_inventario')->insertGetId([
                    'id_sucursal' => $sucursal->id,
                    'solicitado_por' => $actor->getKey(),
                    'aprobado_por' => null,
                    'estado' => 'pendiente',
                    'observacion' => $datos['motivo'] ?? null,
                    'confirmado_en' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                foreach ($lineas as $l) {
                    DB::table('detalle_merma_inventario')->insert([
                        'id_merma' => $id,
                        'id_sucursal' => $sucursal->id,
                        'id_lote' => $l['id_lote'],
                        'cantidad' => $l['cantidad'],
                        'causa' => $l['causa'] ?? 'otro',
                        'costo_unitario' => $l['costo_unitario'],
                        'observacion' => null,
                    ]);
                }
                $this->registrarAuditoria('merma.crear', 'merma_inventario:'.$id, ['estado' => 'pendiente', 'lineas' => count($lineas)], $sucursal->id);
                return $id;
            }, 3);
            });
        });
    }

    public function confirmar(int $id, Sucursal $sucursal, UsuarioInterno $actor): void
    {
        $this->ejecutar(function () use ($id, $sucursal, $actor) {
            DB::transaction(function () use ($id, $sucursal, $actor) {
                $merma = DB::table('merma_inventario')->where('id_merma', $id)->where('id_sucursal', $sucursal->id)->lockForUpdate()->first();
                if (! $merma) abort(404);
                if ($merma->estado !== 'pendiente') $this->fallar('estado', 'Solo se puede confirmar una merma pendiente.');

                $detalles = DB::table('detalle_merma_inventario as d')
                    ->join('lote_inventario as l', 'l.id_lote', '=', 'd.id_lote')
                    ->where('d.id_merma', $id)
                    ->select('d.*', 'l.id_producto', 'l.id_detalle_entrada')
                    ->get();

                $fecha = $this->ahora($sucursal);

                DB::table('merma_inventario')->where('id_merma', $id)->update([
                    'estado' => 'confirmada',
                    'aprobado_por' => $actor->getKey(),
                    'confirmado_en' => $fecha,
                    'updated_at' => now(),
                ]);

                foreach ($detalles as $d) {
                    $lote = DB::table('lote_inventario')->where('id_lote', $d->id_lote)->where('id_sucursal', $sucursal->id)->lockForUpdate()->first();
                    if (! $lote) $this->fallar('lote', 'Lote no encontrado para la merma.');
                    $disp = $this->decimal($lote->cantidad_disponible);
                    $cant = $this->decimal($d->cantidad);
                    if ($disp->isLessThan($cant)) {
                        $this->fallar('cantidad', 'Stock insuficiente en lote para confirmar la merma.');
                    }

                    DB::table('movimiento_inventario')->insert([
                        'id_producto' => $d->id_producto,
                        'id_persona' => $actor->getKey(),
                        'id_sucursal' => $sucursal->id,
                        'id_detalle_entrada' => $d->id_detalle_entrada,
                        'tipo' => 'ajuste_salida',
                        'cantidad' => $this->cantidad($cant),
                        'referencia' => 'MERMA-'.$id,
                        'motivo' => $merma->observacion ?: 'Merma confirmada',
                        'fecha_movimiento' => $fecha,
                        'id_lote' => $d->id_lote,
                        'id_detalle_merma' => $d->id_detalle_merma,
                        'reversa_de' => null,
                    ]);
                }
                $this->registrarAuditoria('merma.confirmar', 'merma_inventario:'.$id, ['estado' => 'confirmada'], $sucursal->id);
            }, 3);
        });
    }

    public function anular(int $id, Sucursal $sucursal, UsuarioInterno $actor, string $motivo): void
    {
        $this->ejecutar(function () use ($id, $sucursal, $actor, $motivo) {
            DB::transaction(function () use ($id, $sucursal, $actor, $motivo) {
                $merma = DB::table('merma_inventario')->where('id_merma', $id)->where('id_sucursal', $sucursal->id)->lockForUpdate()->first();
                if (! $merma) abort(404);
                if ($merma->estado === 'anulada') $this->fallar('estado', 'La merma ya esta anulada.');

                $fecha = $this->ahora($sucursal);
                // Importante: insertar reversas antes de marcar anulada; el trigger de ajuste_entrada exige merma confirmada.
                if ($merma->estado === 'confirmada') {
                    $detalles = DB::table('detalle_merma_inventario')->where('id_merma', $id)->get();
                    foreach ($detalles as $d) {
                        $mov = DB::table('movimiento_inventario')
                            ->where('id_detalle_merma', $d->id_detalle_merma)
                            ->where('tipo', 'ajuste_salida')
                            ->whereNull('reversa_de')
                            ->lockForUpdate()->first();
                        if (! $mov) continue;
                        $ya = DB::table('movimiento_inventario')->where('reversa_de', $mov->id_movimiento)->exists();
                        if ($ya) continue;
                        DB::table('movimiento_inventario')->insert([
                            'id_producto' => $mov->id_producto,
                            'id_persona' => $actor->getKey(),
                            'id_sucursal' => $mov->id_sucursal,
                            'id_detalle_entrada' => $mov->id_detalle_entrada,
                            'tipo' => 'ajuste_entrada',
                            'cantidad' => $mov->cantidad,
                            'referencia' => 'MERMA-'.$id,
                            'motivo' => 'Reversion por anulacion de merma: '.$motivo,
                            'fecha_movimiento' => $fecha,
                            'id_lote' => $mov->id_lote,
                            'id_detalle_merma' => null,
                            'reversa_de' => $mov->id_movimiento,
                        ]);
                    }
                }

                DB::table('merma_inventario')->where('id_merma', $id)->update([
                    'estado' => 'anulada',
                    'observacion' => trim((string) ($merma->observacion ?? '') . ' | Anulada: ' . $motivo),
                    'updated_at' => now(),
                ]);
                $this->registrarAuditoria('merma.anular', 'merma_inventario:'.$id, ['estado_previa' => $merma->estado, 'motivo' => $motivo], $sucursal->id);
            }, 3);
        });
    }

    private function prepararLineas(array $lineas, Sucursal $sucursal): array
    {
        $out = [];
        $vistosLote = [];
        foreach ($lineas as $i => $l) {
            $loteId = (int) ($l['id_lote'] ?? 0);
            $cantidad = $this->decimal($l['cantidad'] ?? '0');
            if ($loteId <= 0) $this->fallar("lineas.$i.id_lote", 'Selecciona un lote.');
            if (isset($vistosLote[$loteId])) $this->fallar("lineas.$i.id_lote", 'No repitas el mismo lote en la merma.');
            $vistosLote[$loteId] = true;
            if ($cantidad->isLessThanOrEqualTo(0)) $this->fallar("lineas.$i.cantidad", 'La cantidad debe ser mayor a 0.');

            $lote = DB::table('lote_inventario as li')
                ->join('producto as p', 'p.id_producto', '=', 'li.id_producto')
                ->leftJoin('detalle_entrada_inventario as de', 'de.id_detalle_entrada', '=', 'li.id_detalle_entrada')
                ->where('li.id_lote', $loteId)
                ->where('li.id_sucursal', $sucursal->id)
                ->select('li.*', 'p.activo as p_activo', 'p.eliminado_en', 'de.costo_por_unidad_base')
                ->first();
            if (! $lote || (int) $lote->p_activo !== 1 || $lote->eliminado_en !== null) {
                $this->fallar("lineas.$i.id_lote", 'Lote/producto no valido.');
            }
            if ((int) $lote->bloqueado === 1) $this->fallar("lineas.$i.id_lote", 'El lote esta bloqueado.');
            $disp = $this->decimal($lote->cantidad_disponible);
            if ($cantidad->isGreaterThan($disp)) {
                $this->fallar("lineas.$i.cantidad", 'La cantidad supera el disponible del lote ('.(string)$disp->toScale(3, RoundingMode::HalfUp).').');
            }

            $out[] = [
                'id_producto' => (int) $lote->id_producto,
                'id_lote' => $loteId,
                'cantidad' => $this->cantidad($cantidad),
                'costo_unitario' => $lote->costo_unitario ?? $lote->costo_por_unidad_base ?? null,
                'causa' => $l['causa'] ?? 'otro',
            ];
        }
        if ($out === []) $this->fallar('lineas', 'Agrega al menos un renglon.');
        return $out;
    }
}