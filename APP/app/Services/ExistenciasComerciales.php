<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use stdClass;

class ExistenciasComerciales
{
    /** @return list<array{lote: stdClass, cantidad: BigDecimal}> */
    public function asignar(stdClass $producto, int $sucursal, BigDecimal $cantidad, string $fecha, ?string $venceReserva = null): array
    {
        abort_unless($producto->activo && $producto->eliminado_en === null, 422, 'El producto no está disponible.');
        $fechaMinima = substr($venceReserva ?? $fecha, 0, 10);
        $lotes = DB::table('lote_inventario')->where('id_sucursal', $sucursal)->where('id_producto', $producto->id_producto)
            ->where('bloqueado', false)->where('cantidad_disponible', '>', 0)
            ->where(fn ($query) => $query->whereNull('fecha_vencimiento')->orWhere('fecha_vencimiento', '>=', $fechaMinima))
            ->when($producto->requiere_lote, fn ($query) => $query->whereRaw("NULLIF(TRIM(codigo_lote), '') IS NOT NULL"))
            ->when($producto->requiere_vencimiento, fn ($query) => $query->whereNotNull('fecha_vencimiento'))
            ->orderByRaw('CASE WHEN fecha_vencimiento IS NULL THEN 1 ELSE 0 END')
            ->orderBy('fecha_vencimiento')->orderBy('id_lote')->lockForUpdate()->get();

        $resultado = [];
        foreach ($lotes as $lote) {
            $reservas = DB::table('reserva_inventario')->where('id_lote', $lote->id_lote)->where('estado', 'activa');
            (clone $reservas)->where('vence_en', '<', $fecha)->update([
                'estado' => 'vencida', 'resuelta_en' => $fecha, 'updated_at' => now(),
            ]);
            $reservado = BigDecimal::zero();
            foreach ($reservas->lockForUpdate()->pluck('cantidad') as $actual) {
                $reservado = $reservado->plus((string) $actual);
            }
            $saldo = BigDecimal::of((string) $lote->cantidad_disponible)->minus($reservado);
            if ($saldo->isLessThanOrEqualTo(0)) {
                continue;
            }

            $tomar = BigDecimal::min($saldo, $cantidad);
            $resultado[] = ['lote' => $lote, 'cantidad' => $tomar];
            $cantidad = $cantidad->minus($tomar);
            if ($cantidad->isZero()) {
                return $resultado;
            }
        }

        abort(422, 'Existencia vendible insuficiente para '.$producto->nombre.'.');
    }
}
