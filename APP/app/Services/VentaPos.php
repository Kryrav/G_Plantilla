<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use App\Models\Venta;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VentaPos
{
    public function __construct(
        private ContextoComercial $contexto,
        private CajaComercial $cajas,
        private ExistenciasComerciales $existencias,
        private Correlativos $correlativos,
        private Auditoria $auditoria,
        private LineasComerciales $calculo,
        private CatalogoPos $catalogo,
        private ConsultaCatalogoInventario $inventario,
        private ReservasPedido $reservas,
    ) {}

    public function buscarCodigo(UsuarioInterno $actor, string $codigo): array
    {
        $sucursal = $this->contexto->autorizar($actor, 'r');
        $articulo = DB::table('codigo_barra_catalogo as c')
            ->leftJoin('producto_presentacion as pp', 'pp.id', '=', 'c.id_presentacion')
            ->join('producto as p', fn ($join) => $join->on('p.id_producto', '=', DB::raw('COALESCE(c.id_producto, pp.id_producto)')))
            ->where('c.codigo', $codigo)
            ->where('p.activo', true)->whereNull('p.eliminado_en')
            ->where(fn ($query) => $query->whereNull('c.id_presentacion')->orWhere('pp.activo', true))
            ->select('p.id_producto', 'p.nombre as producto', 'p.unidad_base', 'p.precio_venta', 'c.id_presentacion',
                'pp.nombre as presentacion', 'pp.unidades_por_presentacion', 'pp.modo', 'pp.precio', 'pp.umbral', 'pp.descuento_pct')
            ->first();
        abort_unless($articulo, 404, 'Código sin presentación activa.');

        $articulo->vendible = $this->inventario->stockCatalogo($sucursal)->where('p.id_producto', $articulo->id_producto)->first()?->vendible ?? 0;

        return $this->catalogo->respuesta($articulo);
    }

    public function formasDePago(Sucursal $sucursal): Collection
    {
        return DB::table('forma_pago')->where('id_institucion', $sucursal->id_institucion)->where('activo', true)
            ->orderBy('nombre')->get(['id_forma_pago', 'nombre', 'es_efectivo', 'requiere_cambio']);
    }

    public function cotizar(UsuarioInterno $actor, array $datos): array
    {
        $sucursal = $this->contexto->autorizar($actor, 'w');
        $sesion = $this->cajas->sesionActual($actor, $sucursal);
        abort_unless($sesion && $sesion->estado === 'abierta' && $sesion->id_sesion === (int) $datos['id_sesion'],
            409, 'Abre una caja en la sucursal activa para cotizar el carrito.');

        $lineas = $this->calculo->calcular($datos['lineas'], bloquear: false);
        $saldos = $this->inventario->stockCatalogo($sucursal)->whereIn('p.id_producto', array_column($datos['lineas'], 'id_producto'))
            ->get()->keyBy('id_producto');
        $requeridos = [];
        foreach ($lineas as $linea) {
            $producto = $linea['producto'];
            $id = $producto->id_producto;
            $requeridos[$id] = ($requeridos[$id] ?? BigDecimal::zero())->plus($linea['base']);
            abort_if($requeridos[$id]->isGreaterThan((string) ($saldos[$id]->vendible ?? 0)), 422, 'Existencia vendible insuficiente para '.$producto->nombre.'.');
        }

        return ['total' => (string) $this->calculo->total($lineas)];
    }

    public function registrar(UsuarioInterno $actor, array $datos, ?Pedido $pedido = null): array
    {
        $branch = $this->contexto->autorizar($actor, 'w');
        $fecha = now($branch->zona_horaria);
        $huella = hash('sha256', json_encode(Arr::sortRecursive($datos), JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $datos, $branch, $fecha, $huella, $pedido): array {
            $sesion = (int) $datos['id_sesion'];
            $caja = $this->cajas->bloquear($actor, $sesion, $branch->id);
            $scope = [
                'id_usuario' => $actor->getKey(), 'id_sucursal' => $branch->id,
                'operacion' => $pedido ? 'comercial.venta.pedido' : 'comercial.venta', 'clave' => $datos['clave'],
            ];
            $previa = DB::table('operacion_idempotente')->where($scope)->lockForUpdate()->first();
            if ($previa) {
                abort_unless(hash_equals($previa->huella, $huella), 409, 'La clave de operación ya pertenece a otra venta.');

                return json_decode($previa->resultado, true, flags: JSON_THROW_ON_ERROR);
            }
            abort_unless($caja->estado === 'abierta', 409, 'Abre una caja antes de registrar una venta.');
            $cliente = isset($datos['id_cliente']) ? Cliente::query()->where('id_institucion', $branch->id_institucion)
                ->where('activo', true)->find($datos['id_cliente']) : null;
            abort_if(isset($datos['id_cliente']) && ! $cliente, 422, 'El cliente no está activo en esta institución.');
            abort_if($pedido && ($pedido->id_sucursal !== $branch->id || (int) $pedido->gestion !== (int) $fecha->year), 409,
                'El pedido debe pertenecer a la sucursal y gestión vigentes.');
            $lineas = $pedido ? $this->lineasDePedido($pedido) : $this->calculo->calcular($datos['lineas']);
            $total = $this->calculo->total($lineas);
            $pagos = $this->validarPagos($branch, $datos['pagos'], $total);
            $gestion = (int) $fecha->year;
            $venta = Venta::create([
                'id_institucion' => $branch->id_institucion, 'id_sucursal' => $branch->id, 'gestion' => $gestion,
                'numero_ticket' => $ticket = $this->ticket($branch->id, $gestion), 'id_usuario' => $actor->getKey(),
                'id_cliente' => $cliente?->id_cliente, 'id_sesion' => $sesion, 'fecha_venta' => $fecha->toDateTimeString(),
                'subtotal' => (string) $total, 'total' => (string) $total, 'estado' => 'pendiente',
                'snapshot_cliente' => $pedido?->snapshot_cliente ?? $cliente?->nombreCompleto(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $id = $venta->getKey();
            foreach ($lineas as $linea) {
                $this->registrarLinea((int) $id, $linea, $branch, $actor, $fecha->toDateTimeString(), $ticket);
            }
            foreach ($pagos as $pago) {
                $idPago = $venta->pagos()->create([
                    'id_forma_pago' => $pago['forma']->id_forma_pago, 'id_sesion' => $sesion,
                    'monto' => (string) $pago['monto'], 'monto_recibido' => (string) $pago['recibido'],
                    'cambio' => (string) $pago['cambio'], 'fecha_pago' => $fecha->toDateTimeString(),
                ])->getKey();
                $caja->movimientos()->create([
                    'id_usuario' => $actor->getKey(), 'id_forma_pago' => $pago['forma']->id_forma_pago,
                    'tipo' => 'venta', 'monto' => (string) $pago['monto'], 'efectivo' => $pago['forma']->es_efectivo,
                    'origen' => 'pago_venta:'.$idPago, 'fecha' => $fecha->toDateTimeString(),
                ]);
            }
            $venta->update(['estado' => 'pagada', 'updated_at' => now()]);
            $resultado = ['id_venta' => (int) $id, 'numero_ticket' => $ticket, 'total' => (string) $total];
            DB::table('operacion_idempotente')->insert($scope + [
                'huella' => $huella, 'resultado' => json_encode($resultado, JSON_THROW_ON_ERROR),
            ]);
            $this->auditoria->registrar('comercial.venta.registrar', 'venta:'.$id, $resultado, $branch->id);

            return $resultado;
        }, 3);
    }

    private function lineasDePedido(Pedido $pedido): array
    {
        return $pedido->detalles()->orderBy('id_producto')->orderBy('id_detalle_pedido')->get()
            ->map(function ($detalle): array {
                $producto = DB::table('producto')->where('id_producto', $detalle->id_producto)->lockForUpdate()->firstOrFail();
                $presentacion = $detalle->id_producto_presentacion ? (object) [
                    'id' => $detalle->id_producto_presentacion, 'nombre' => $detalle->presentacion,
                ] : null;

                return [
                    'producto' => $producto, 'presentacion' => $presentacion, 'pedido' => $detalle,
                    'cantidad' => BigDecimal::of((string) $detalle->cantidad),
                    'base' => BigDecimal::of((string) $detalle->cantidad_base),
                    'factor' => BigDecimal::of((string) $detalle->factor),
                    'precio' => BigDecimal::of((string) $detalle->precio_unitario),
                    'subtotal' => BigDecimal::of((string) $detalle->subtotal),
                ];
            })->all();
    }

    private function registrarLinea(int $id, array $linea, Sucursal $branch, UsuarioInterno $actor, string $fecha, string $ticket): void
    {
        $producto = $linea['producto'];
        $detallePedido = $linea['pedido'] ?? null;
        $lotes = $detallePedido
            ? $this->reservas->consumirLinea($detallePedido, $producto, $branch, $fecha)
            : $this->existencias->asignar($producto, $branch->id, $linea['base'], $fecha);
        $costo = BigDecimal::zero();
        foreach ($lotes as $item) {
            $costo = $costo->plus($item['cantidad']->multipliedBy((string) ($item['lote']->costo_unitario ?? $producto->precio_compra)));
        }
        $detalle = DB::table('detalle_venta')->insertGetId([
            'id_venta' => $id, 'id_producto' => $producto->id_producto, 'id_producto_presentacion' => $linea['presentacion']?->id,
            'cantidad' => (string) $linea['cantidad'], 'cantidad_base' => (string) $linea['base'], 'factor' => (string) $linea['factor'],
            'presentacion' => $linea['presentacion']?->nombre, 'descripcion' => $detallePedido?->descripcion ?? $producto->nombre, 'unidad_base' => $detallePedido?->unidad_base ?? $producto->unidad_base,
            'precio_unitario' => (string) $linea['precio'], 'descuento' => $detallePedido?->descuento ?? 0, 'costo_unitario' => (string) $costo->dividedBy($linea['cantidad'], 6, RoundingMode::HalfUp),
            'costo_total' => (string) $costo->toScale(2, RoundingMode::HalfUp), 'subtotal' => (string) $linea['subtotal'],
        ], 'id_detalle_venta');
        foreach ($lotes as $item) {
            $movimiento = DB::table('movimiento_inventario')->insertGetId([
                'id_producto' => $producto->id_producto, 'id_persona' => $actor->getKey(), 'id_sucursal' => $branch->id,
                'id_lote' => $item['lote']->id_lote, 'tipo' => 'salida', 'cantidad' => (string) $item['cantidad'],
                'referencia' => $ticket, 'motivo' => $detallePedido ? 'Entrega de pedido' : 'Venta POS', 'fecha_movimiento' => $fecha,
            ], 'id_movimiento');
            DB::table('movimiento_origen')->insert(['id_movimiento' => $movimiento, 'id_detalle_venta' => $detalle]);
        }
    }

    private function validarPagos(Sucursal $branch, array $pagos, BigDecimal $total): array
    {
        $sum = BigDecimal::zero();
        $items = [];
        foreach ($pagos as $pago) {
            $forma = DB::table('forma_pago')->where('id_forma_pago', $pago['id_forma_pago'])
                ->where('id_institucion', $branch->id_institucion)->where('activo', true)->first();
            abort_unless($forma, 422, 'La forma de pago no está disponible para esta institución.');
            $monto = BigDecimal::of((string) $pago['monto'])->toScale(2);
            $recibido = BigDecimal::of((string) ($pago['recibido'] ?? $monto))->toScale(2);
            $cambio = $recibido->minus($monto);
            abort_if($monto->isLessThanOrEqualTo(0) || $cambio->isLessThan(0)
                || ((! $forma->es_efectivo || ! $forma->requiere_cambio) && ! $cambio->isZero()), 422, 'El monto recibido no corresponde a la forma de pago.');
            $sum = $sum->plus($monto);
            $items[] = compact('forma', 'monto', 'recibido', 'cambio');
        }
        abort_unless($sum->isEqualTo($total), 422, "Los pagos por {$sum} deben cubrir exactamente el total de {$total}.");

        return $items;
    }

    private function ticket(int $sucursal, int $gestion): string
    {
        do {
            $ticket = 'POS-'.str_pad((string) $this->correlativos->siguienteVenta($sucursal, $gestion), 8, '0', STR_PAD_LEFT);
        } while (DB::table('venta')->where(['id_sucursal' => $sucursal, 'gestion' => $gestion, 'numero_ticket' => $ticket])->exists());

        return $ticket;
    }
}
