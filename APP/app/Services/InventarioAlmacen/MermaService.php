<?php

namespace App\Services\InventarioAlmacen;

use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Support\Facades\DB;

class MermaService extends InventarioAlmacenBase
{
    public function listar(Sucursal $sucursal, array $filtros): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $q = DB::table('merma_inventario as m')
            ->leftJoin('usuario_interno as us', 'us.id_persona', '=', 'm.solicitado_por')
            ->leftJoin('usuario_interno as ua', 'ua.id_persona', '=', 'm.aprobado_por')
            ->where('m.id_sucursal', $sucursal->id)
            ->select('m.*', 'us.usuario as solicitado_usuario', 'ua.usuario as aprobado_usuario');

        if (! empty($filtros['estado'])) $q->where('m.estado', $filtros['estado']);
        if (! empty($filtros['categoria'])) {
            $categoriaId = (int) $filtros['categoria'];
            $q->whereExists(function ($sub) use ($categoriaId) {
                $sub->selectRaw('1')
                    ->from('detalle_merma_inventario as d')
                    ->join('lote_inventario as l', 'l.id_lote', '=', 'd.id_lote')
                    ->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
                    ->whereRaw('d.id_merma = m.id_merma')
                    ->where('p.id_categoria', $categoriaId);
            });
        }
        return $q->orderByDesc('m.created_at')->orderByDesc('m.id_merma')->paginate(20)->withQueryString();
    }

    /**
     * Mermas confirmadas agrupadas por categoría del producto (solo lectura).
     * Las mermas anuladas quedan fuera porque su estado ya no es "confirmada".
     */
    public function resumenPorCategoria(Sucursal $sucursal, array $filtros = []): \Illuminate\Support\Collection
    {
        $q = DB::table('detalle_merma_inventario as d')
            ->join('merma_inventario as m', 'm.id_merma', '=', 'd.id_merma')
            ->join('lote_inventario as l', 'l.id_lote', '=', 'd.id_lote')
            ->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
            ->leftJoin('categoria as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->where('d.id_sucursal', $sucursal->id)
            ->where('m.estado', 'confirmada')
            ->groupBy('c.id_categoria', 'c.nombre')
            ->selectRaw(
                "c.id_categoria, COALESCE(c.nombre, 'Sin categoría') as categoria, "
                . 'COUNT(DISTINCT d.id_merma) as mermas, '
                . 'COUNT(DISTINCT p.id_producto) as productos, '
                . 'SUM(d.cantidad) as cantidad, '
                . 'SUM(d.cantidad * COALESCE(d.costo_unitario, l.costo_unitario, 0)) as costo, '
                . 'MAX(m.confirmado_en) as ultima_merma'
            );

        if (! empty($filtros['categoria'])) $q->where('p.id_categoria', (int) $filtros['categoria']);

        return $q->orderByRaw("COALESCE(c.nombre, 'ZZZ') asc")->get();
    }

    public function obtener(Sucursal $sucursal, int $id): object
    {
        $m = DB::table('merma_inventario as m')
            ->leftJoin('usuario_interno as us', 'us.id_persona', '=', 'm.solicitado_por')
            ->leftJoin('usuario_interno as ua', 'ua.id_persona', '=', 'm.aprobado_por')
            ->where('m.id_sucursal', $sucursal->id)->where('m.id_merma', $id)
            ->select('m.*', 'us.usuario as solicitado_usuario', 'ua.usuario as aprobado_usuario')
            ->first();
        if (! $m) abort(404);
        return $m;
    }

    public function detalles(int $mermaId): \Illuminate\Support\Collection
    {
        return DB::table('detalle_merma_inventario as d')
            ->join('lote_inventario as l', 'l.id_lote', '=', 'd.id_lote')
            ->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
            ->leftJoin('movimiento_inventario as mi', 'mi.id_detalle_merma', '=', 'd.id_detalle_merma')
            ->where('d.id_merma', $mermaId)
            ->select('d.*', 'l.codigo_lote', 'l.fecha_vencimiento', 'l.cantidad_disponible as lote_disponible', 'p.id_producto', 'p.nombre as producto', 'p.unidad_base', 'mi.id_movimiento')
            ->orderBy('d.id_detalle_merma')->get();
    }

    public function lotesDisponibles(Sucursal $sucursal): \Illuminate\Support\Collection
    {
        return DB::table('lote_inventario as l')
            ->join('producto as p', 'p.id_producto', '=', 'l.id_producto')
            ->where('l.id_sucursal', $sucursal->id)
            ->where('l.bloqueado', 0)
            ->where('l.cantidad_disponible', '>', 0)
            ->orderBy('p.nombre')
            ->orderByRaw('CASE WHEN l.fecha_vencimiento IS NULL THEN 1 ELSE 0 END')
            ->orderBy('l.fecha_vencimiento')
            ->get(['l.id_lote', 'l.id_producto', 'l.codigo_lote', 'l.fecha_vencimiento', 'l.cantidad_disponible', 'l.costo_unitario', 'p.nombre as producto', 'p.unidad_base']);
    }

    public function crear(array $datos, Sucursal $sucursal, UsuarioInterno $actor): int
    {
        return $this->ejecutar(function () use ($datos, $sucursal, $actor) {
            return DB::transaction(function () use ($datos, $sucursal, $actor) {
                $detalles = $this->prepararDetalles($datos['lineas'], $sucursal);

                $id = DB::table('merma_inventario')->insertGetId([
                    'id_sucursal' => $sucursal->id,
                    'solicitado_por' => $actor->getKey(),
                    'aprobado_por' => null,
                    'estado' => 'pendiente',
                    'observacion' => $datos['observacion'] ?? null,
                    'confirmado_en' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($detalles as $d) {
                    DB::table('detalle_merma_inventario')->insert([
                        'id_merma' => $id,
                        'id_sucursal' => $sucursal->id,
                        'id_lote' => $d['id_lote'],
                        'cantidad' => $d['cantidad'],
                        'causa' => $d['causa'],
                        'costo_unitario' => $d['costo_unitario'],
                        'observacion' => $d['observacion'],
                    ]);
                }
                return $id;
            }, 3);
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
                    ->where('d.id_merma', $id)->where('d.id_sucursal', $sucursal->id)
                    ->select('d.*', 'l.id_producto')
                    ->lockForUpdate()->get();
                if ($detalles->isEmpty()) $this->fallar('lineas', 'La merma no tiene detalles.');

                $ahora = $this->ahora($sucursal);
                DB::table('merma_inventario')->where('id_merma', $id)->update([
                    'estado' => 'confirmada',
                    'aprobado_por' => $actor->getKey(),
                    'confirmado_en' => $ahora,
                    'updated_at' => now(),
                ]);

                foreach ($detalles as $d) {
                    $existe = DB::table('movimiento_inventario')->where('id_detalle_merma', $d->id_detalle_merma)->exists();
                    if ($existe) continue;
                    DB::table('movimiento_inventario')->insert([
                        'id_producto' => $d->id_producto,
                        'id_persona' => $actor->getKey(),
                        'id_sucursal' => $sucursal->id,
                        'id_detalle_entrada' => null,
                        'tipo' => 'ajuste_salida',
                        'cantidad' => $d->cantidad,
                        'referencia' => 'MERMA-'.$id,
                        'motivo' => 'Merma confirmada ('.$d->causa.')',
                        'fecha_movimiento' => $ahora,
                        'id_lote' => $d->id_lote,
                        'id_detalle_merma' => $d->id_detalle_merma,
                        'reversa_de' => null,
                    ]);
                }
            }, 3);
        });
    }

    public function anular(int $id, Sucursal $sucursal, UsuarioInterno $actor, string $motivo): void
    {
        $this->ejecutar(function () use ($id, $sucursal, $actor, $motivo) {
            DB::transaction(function () use ($id, $sucursal, $actor, $motivo) {
                $merma = DB::table('merma_inventario')->where('id_merma', $id)->where('id_sucursal', $sucursal->id)->lockForUpdate()->first();
                if (! $merma) abort(404);
                if ($merma->estado === 'anulada') $this->fallar('estado', 'La merma ya está anulada.');
                if (! in_array($merma->estado, ['pendiente', 'confirmada'], true)) $this->fallar('estado', 'No se puede anular la merma en su estado actual.');

                $ahora = $this->ahora($sucursal);
                if ($merma->estado === 'confirmada') {
                    $movs = DB::table('movimiento_inventario as m')
                        ->join('detalle_merma_inventario as d', 'd.id_detalle_merma', '=', 'm.id_detalle_merma')
                        ->where('d.id_merma', $id)
                        ->where('m.tipo', 'ajuste_salida')
                        ->select('m.*')
                        ->lockForUpdate()->get();
                    foreach ($movs as $m) {
                        $ya = DB::table('movimiento_inventario')->where('reversa_de', $m->id_movimiento)->exists();
                        if ($ya) continue;
                        DB::table('movimiento_inventario')->insert([
                            'id_producto' => $m->id_producto,
                            'id_persona' => $actor->getKey(),
                            'id_sucursal' => $m->id_sucursal,
                            'id_detalle_entrada' => null,
                            'tipo' => 'ajuste_entrada', // reversa de ajuste_salida
                            'cantidad' => $m->cantidad,
                            'referencia' => 'MERMA-'.$id,
                            'motivo' => 'Reversión por anulación de merma: '.$motivo,
                            'fecha_movimiento' => $ahora,
                            'id_lote' => $m->id_lote,
                            'id_detalle_merma' => null,
                            'reversa_de' => $m->id_movimiento,
                        ]);
                    }
                }

                // si estaba pendiente, no hay movimientos; se anula directo
                DB::table('merma_inventario')->where('id_merma', $id)->update([
                    'estado' => 'anulada',
                    'observacion' => trim(($merma->observacion ? $merma->observacion.' | ' : '').'Anulada: '.$motivo),
                    'updated_at' => now(),
                ]);
            }, 3);
        });
    }

    private function prepararDetalles(array $lineas, Sucursal $sucursal): array
    {
        $out = [];
        $vistos = [];
        foreach ($lineas as $i => $l) {
            $loteId = (int) ($l['id_lote'] ?? 0);
            if (isset($vistos[$loteId])) $this->fallar("lineas.$i.id_lote", 'El mismo lote no puede repetirse en la merma.');
            $vistos[$loteId] = true;
            $lote = DB::table('lote_inventario')->where('id_lote', $loteId)->where('id_sucursal', $sucursal->id)->first();
            if (! $lote) $this->fallar("lineas.$i.id_lote", 'Lote no válido para la sucursal.');
            $cantidad = $this->decimal($l['cantidad']);
            if ($cantidad->isLessThanOrEqualTo(0)) $this->fallar("lineas.$i.cantidad", 'La cantidad debe ser mayor a 0.');
            $disp = $this->decimal($lote->cantidad_disponible);
            if ($cantidad->isGreaterThan($disp)) $this->fallar("lineas.$i.cantidad", 'La cantidad excede el disponible del lote ('.$lote->cantidad_disponible.').');
            $costo = $lote->costo_unitario;
            $out[] = [
                'id_lote' => $loteId,
                'cantidad' => $this->cantidad($cantidad),
                'causa' => $l['causa'],
                'costo_unitario' => $costo !== null ? $this->cantidad($costo, 6) : null,
                'observacion' => ($l['observacion'] ?? null) ?: null,
            ];
        }
        if ($out === []) $this->fallar('lineas', 'Agrega al menos un detalle.');
        return $out;
    }
}
