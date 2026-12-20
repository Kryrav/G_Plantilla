<?php

namespace App\Services;

use App\Models\DetallePedido;
use App\Models\ReservaInventario;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use stdClass;

class ReservasPedido
{
    public function __construct(
        private ContextoComercial $contexto,
        private ExistenciasComerciales $existencias,
        private Auditoria $auditoria,
    ) {}

    public function confirmar(UsuarioInterno $actor, int $pedidoId, string $vence, string $modulo = PedidosComerciales::MODULO): array
    {
        $branch = $this->contexto->autorizar($actor, 'w', $modulo);
        $fecha = now($branch->zona_horaria)->toDateTimeString();
        abort_unless($vence > $fecha, 422, 'El vencimiento de la reserva debe ser posterior a la fecha local.');

        return DB::transaction(function () use ($actor, $pedidoId, $vence, $branch, $fecha, $modulo): array {
            $pedido = $this->bloquear($pedidoId, $branch);
            $this->contexto->autorizarRegistro($actor, 'w', $branch, (int) $pedido->id_usuario, $modulo);
            $programacion = DB::table('pedido_programacion')->where('id_pedido', $pedidoId)->first();
            if ($programacion?->fecha_programada && $programacion->hora_programada) {
                abort_if($vence < $programacion->fecha_programada.' '.$programacion->hora_programada, 422,
                    'La reserva debe cubrir la fecha y hora de recojo.');
            }
            $detalle = DB::table('detalle_pedido')->where('id_pedido', $pedidoId)
                ->orderBy('id_producto')->orderBy('id_detalle_pedido')->lockForUpdate()->get();
            $reservas = DB::table('reserva_inventario')->whereIn('id_detalle_pedido', $detalle->pluck('id_detalle_pedido'))
                ->where('estado', 'activa');
            if ($pedido->codigo_estado === 'confirmado') {
                $activas = (clone $reservas)->where('vence_en', '>=', $fecha)->count();
                abort_unless($activas > 0 && $activas === $reservas->count(), 409, 'El pedido tiene reservas vencidas o liberadas.');

                return ['id_pedido' => $pedidoId, 'estado' => 'confirmado', 'reservas' => $activas];
            }
            abort_unless($pedido->codigo_estado === 'pendiente' && $pedido->id_venta === null && $detalle->isNotEmpty(), 409, 'Solo se reserva un pedido pendiente con renglones.');
            $count = 0;
            foreach ($detalle as $linea) {
                $producto = DB::table('producto')->where('id_producto', $linea->id_producto)->lockForUpdate()->firstOrFail();
                foreach ($this->existencias->asignar($producto, $branch->id, BigDecimal::of((string) $linea->cantidad_base), $fecha, $vence) as $item) {
                    DB::table('reserva_inventario')->insert([
                        'id_detalle_pedido' => $linea->id_detalle_pedido, 'id_lote' => $item['lote']->id_lote,
                        'id_producto' => $producto->id_producto, 'id_sucursal' => $branch->id, 'id_usuario' => $actor->getKey(),
                        'cantidad' => (string) $item['cantidad'], 'vence_en' => $vence, 'created_at' => $fecha, 'updated_at' => $fecha,
                    ]);
                    $count++;
                }
            }
            $this->estado($pedidoId, 'confirmado');
            $this->auditoria->registrar('comercial.pedido.reservar', 'pedido:'.$pedidoId, ['reservas' => $count, 'vence_en' => $vence], $branch->id);

            return ['id_pedido' => $pedidoId, 'estado' => 'confirmado', 'reservas' => $count];
        }, 3);
    }

    public function cancelar(UsuarioInterno $actor, int $pedidoId, string $modulo = PedidosComerciales::MODULO): array
    {
        $branch = $this->contexto->autorizar($actor, 'u', $modulo);

        return DB::transaction(function () use ($actor, $pedidoId, $branch, $modulo): array {
            $pedido = $this->bloquear($pedidoId, $branch);
            $this->contexto->autorizarRegistro($actor, 'u', $branch, (int) $pedido->id_usuario, $modulo);
            if ($pedido->codigo_estado !== 'cancelado') {
                abort_unless(in_array($pedido->codigo_estado, ['pendiente', 'confirmado', 'listo', 'no_recogido'], true)
                    && $pedido->id_venta === null, 409, 'El pedido aplicado necesita su flujo de devolución.');
                abort_if(DB::table('pedido_pago as p')->join('pedido_pago_estado as e', 'e.id_estado_pago', '=', 'p.id_estado_pago')
                    ->where('p.id_pedido', $pedidoId)->whereIn('e.codigo', ['pagado', 'pendiente'])->exists(), 409, 'Resuelve los pagos del pedido antes de cancelarlo.');
                $fecha = now($branch->zona_horaria)->toDateTimeString();
                DB::table('reserva_inventario')->whereIn('id_detalle_pedido', DB::table('detalle_pedido')->where('id_pedido', $pedidoId)->select('id_detalle_pedido'))
                    ->where('estado', 'activa')->update(['estado' => 'liberada', 'resuelta_en' => $fecha, 'updated_at' => $fecha]);
                $this->estado($pedidoId, 'cancelado');
                DB::table('pedido_programacion')->where('id_pedido', $pedidoId)->update(['estado' => 'cancelado']);
                $this->auditoria->registrar('comercial.pedido.cancelar', 'pedido:'.$pedidoId, [], $branch->id);
            }

            return ['id_pedido' => $pedidoId, 'estado' => 'cancelado'];
        }, 3);
    }

    public function consumirLinea(DetallePedido $detalle, stdClass $producto, Sucursal $sucursal, string $fecha): array
    {
        abort_unless($producto->activo && $producto->eliminado_en === null, 422, 'Un producto reservado ya no está disponible.');
        $activas = ReservaInventario::where('id_detalle_pedido', $detalle->getKey())->where('estado', 'activa');
        $lotes = DB::table('lote_inventario')->where('id_sucursal', $sucursal->id)->where('id_producto', $producto->id_producto)
            ->whereIn('id_lote', (clone $activas)->select('id_lote'))->orderBy('id_lote')->lockForUpdate()->get()->keyBy('id_lote');
        $reservas = $activas->orderBy('id_lote')->lockForUpdate()->get();
        $total = BigDecimal::zero();
        $resultado = [];
        foreach ($reservas as $reserva) {
            $lote = $lotes->get($reserva->id_lote);
            $cantidad = BigDecimal::of((string) $reserva->cantidad);
            abort_unless($reserva->vence_en >= $fecha && $lote && ! $lote->bloqueado
                && (! $lote->fecha_vencimiento || $lote->fecha_vencimiento >= substr($fecha, 0, 10))
                && (! $producto->requiere_lote || filled($lote->codigo_lote))
                && (! $producto->requiere_vencimiento || $lote->fecha_vencimiento)
                && $cantidad->isLessThanOrEqualTo((string) $lote->cantidad_disponible), 409, 'El pedido tiene una reserva vencida o un lote no disponible.');
            $reserva->update(['estado' => 'consumida', 'resuelta_en' => $fecha]);
            $total = $total->plus($cantidad);
            $resultado[] = compact('lote', 'cantidad');
        }
        abort_unless($total->isEqualTo((string) $detalle->cantidad_base), 409, 'El pedido ya no tiene todas sus unidades reservadas.');

        return $resultado;
    }

    private function bloquear(int $id, Sucursal $branch): stdClass
    {
        $row = DB::table('pedido as p')->join('pedido_estado as e', 'e.id_estado_pedido', '=', 'p.id_estado_pedido')
            ->where('p.id_pedido', $id)->where('p.id_sucursal', $branch->id)->whereNull('p.eliminado_en')
            ->select('p.id_venta', 'p.id_usuario', 'e.codigo as codigo_estado')->lockForUpdate()->first();
        abort_unless($row, 404, 'El pedido no existe en la sucursal activa.');

        return $row;
    }

    private function estado(int $id, string $codigo): void
    {
        $state = DB::table('pedido_estado')->where('codigo', $codigo)->where('activo', true)->value('id_estado_pedido');
        abort_unless($state, 409, 'El estado de destino debe estar activo.');
        DB::table('pedido')->where('id_pedido', $id)->update([
            'id_estado_pedido' => $state, 'version_operacion' => DB::raw('version_operacion + 1'), 'updated_at' => now(),
        ]);
    }
}
