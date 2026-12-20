<?php

namespace App\Services;

use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

class VentaPos
{
    public function __construct(
        private ContextoComercial $contexto,
        private CajaComercial $cajas,
        private ExistenciasComerciales $existencias,
        private Correlativos $correlativos,
        private Auditoria $auditoria,
    ) {}

    public function buscarCodigo(UsuarioInterno $actor, string $codigo): array
    {
        $this->contexto->autorizar($actor, 'r', 'punto-venta');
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

        $factor = BigDecimal::of((string) ($articulo->unidades_por_presentacion ?? 1));

        return [
            'id_producto' => $articulo->id_producto,
            'id_presentacion' => $articulo->id_presentacion,
            'producto' => $articulo->producto,
            'presentacion' => $articulo->presentacion ?? 'Unidad base',
            'unidad_base' => $articulo->unidad_base,
            'unidades_por_presentacion' => (string) $factor,
            'precio_regular' => (string) PrecioPresentacion::regular($articulo, $articulo, $factor),
            'umbral' => $articulo->modo === 'volumen' ? $articulo->umbral : null,
            'descuento_pct' => $articulo->modo === 'volumen' ? $articulo->descuento_pct : null,
        ];
    }

    public function formasDePago(Sucursal $sucursal): Collection
    {
        return DB::table('forma_pago')->where('id_institucion', $sucursal->id_institucion)->where('activo', true)
            ->orderBy('nombre')->get(['id_forma_pago', 'nombre', 'es_efectivo', 'requiere_cambio']);
    }

    public function cotizar(UsuarioInterno $actor, array $datos): array
    {
        $sucursal = $this->contexto->autorizar($actor, 'w', 'punto-venta');
        $sesion = $this->cajas->sesionActual($actor, $sucursal);
        abort_unless($sesion && $sesion->estado === 'abierta' && $sesion->id_sesion === (int) $datos['id_sesion'],
            409, 'Abre una caja en la sucursal activa para cotizar el carrito.');

        $lineas = $this->calcularLineas($datos['lineas'], bloquear: false);

        return ['total' => (string) $this->total($lineas)];
    }

    public function registrar(UsuarioInterno $actor, array $datos): array
    {
        $branch = $this->contexto->autorizar($actor, 'w', 'punto-venta');
        $fecha = now($branch->zona_horaria);
        $huella = hash('sha256', json_encode(Arr::sortRecursive($datos), JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $datos, $branch, $fecha, $huella): array {
            $sesion = (int) $datos['id_sesion'];
            $caja = $this->cajas->bloquear($actor, $sesion, $branch->id);
            $scope = [
                'id_usuario' => $actor->getKey(), 'id_sucursal' => $branch->id,
                'operacion' => 'comercial.venta', 'clave' => $datos['clave'],
            ];
            $previa = DB::table('operacion_idempotente')->where($scope)->lockForUpdate()->first();
            if ($previa) {
                abort_unless(hash_equals($previa->huella, $huella), 409, 'La clave de operación ya pertenece a otra venta.');

                return json_decode($previa->resultado, true, flags: JSON_THROW_ON_ERROR);
            }
            abort_unless($caja->estado === 'abierta', 409, 'Abre una caja antes de registrar una venta.');
            $cliente = isset($datos['id_cliente']) ? DB::table('cliente')->where('id_cliente', $datos['id_cliente'])
                ->where('id_institucion', $branch->id_institucion)->where('activo', true)->whereNull('eliminado_en')->first() : null;
            abort_if(isset($datos['id_cliente']) && ! $cliente, 422, 'El cliente no está activo en esta institución.');
            $lineas = $this->calcularLineas($datos['lineas']);
            $total = $this->total($lineas);
            $pagos = $this->validarPagos($branch, $datos['pagos'], $total);
            $gestion = (int) $fecha->year;
            $id = DB::table('venta')->insertGetId([
                'id_institucion' => $branch->id_institucion, 'id_sucursal' => $branch->id, 'gestion' => $gestion,
                'numero_ticket' => $ticket = $this->ticket($branch->id, $gestion), 'id_usuario' => $actor->getKey(),
                'id_cliente' => $cliente?->id_cliente, 'id_sesion' => $sesion, 'fecha_venta' => $fecha->toDateTimeString(),
                'subtotal' => (string) $total, 'total' => (string) $total, 'estado' => 'pendiente',
                'snapshot_cliente' => $cliente ? trim($cliente->nombre.' '.$cliente->apellido) : null,
                'created_at' => now(), 'updated_at' => now(),
            ], 'id_venta');
            foreach ($lineas as $linea) {
                $this->registrarLinea((int) $id, $linea, $branch, $actor, $fecha->toDateTimeString(), $ticket);
            }
            foreach ($pagos as $pago) {
                $idPago = DB::table('pago_venta')->insertGetId([
                    'id_venta' => $id, 'id_forma_pago' => $pago['forma']->id_forma_pago, 'id_sesion' => $sesion,
                    'monto' => (string) $pago['monto'], 'monto_recibido' => (string) $pago['recibido'],
                    'cambio' => (string) $pago['cambio'], 'fecha_pago' => $fecha->toDateTimeString(),
                ], 'id_pago_venta');
                $caja->movimientos()->create([
                    'id_usuario' => $actor->getKey(), 'id_forma_pago' => $pago['forma']->id_forma_pago,
                    'tipo' => 'venta', 'monto' => (string) $pago['monto'], 'efectivo' => $pago['forma']->es_efectivo,
                    'origen' => 'pago_venta:'.$idPago, 'fecha' => $fecha->toDateTimeString(),
                ]);
            }
            DB::table('venta')->where('id_venta', $id)->update(['estado' => 'pagada', 'updated_at' => now()]);
            $resultado = ['id_venta' => (int) $id, 'numero_ticket' => $ticket, 'total' => (string) $total];
            DB::table('operacion_idempotente')->insert($scope + [
                'huella' => $huella, 'resultado' => json_encode($resultado, JSON_THROW_ON_ERROR),
            ]);
            $this->auditoria->registrar('comercial.venta.registrar', 'venta:'.$id, $resultado, $branch->id);

            return $resultado;
        }, 3);
    }

    private function total(array $lineas): BigDecimal
    {
        $total = BigDecimal::zero()->toScale(2);
        foreach ($lineas as $linea) {
            $total = $total->plus($linea['subtotal']);
        }
        abort_if($total->isLessThanOrEqualTo(0) || $total->isGreaterThan('9999999999.99'), 422, 'La venta debe tener un total positivo dentro del rango.');

        return $total;
    }

    private function calcularLineas(array $lineas, bool $bloquear = true): array
    {
        return collect($lineas)->sortBy('id_producto')->map(function (array $linea) use ($bloquear): array {
            $producto = DB::table('producto')->where('id_producto', $linea['id_producto'])
                ->where('activo', true)->whereNull('eliminado_en')
                ->when($bloquear, fn (Builder $query) => $query->lockForUpdate())->first();
            abort_unless($producto, 422, 'El producto no está activo.');
            $presentacion = isset($linea['id_presentacion']) ? DB::table('producto_presentacion')->where('id', $linea['id_presentacion'])
                ->where('id_producto', $producto->id_producto)->where('activo', true)
                ->when($bloquear, fn (Builder $query) => $query->lockForUpdate())->first() : null;
            abort_if(isset($linea['id_presentacion']) && ! $presentacion, 422, 'La presentación no está activa para el producto.');
            $cantidad = BigDecimal::of((string) $linea['cantidad']);
            $factor = BigDecimal::of((string) ($presentacion?->unidades_por_presentacion ?? 1));
            $precio = $this->precio($producto, $presentacion, $cantidad, $factor);
            $base = $cantidad->multipliedBy($factor)->toScale(3, RoundingMode::HalfUp);
            $subtotal = $cantidad->multipliedBy($precio)->toScale(2, RoundingMode::HalfUp);
            abort_if($base->isLessThanOrEqualTo(0) || $base->isGreaterThan('999999999999.999')
                || $precio->isGreaterThan('9999999999.99') || $precio->isLessThan(0), 422, 'La conversión o el precio del producto excede el rango.');

            return compact('producto', 'presentacion', 'cantidad', 'factor', 'precio', 'base', 'subtotal');
        })->values()->all();
    }

    private function precio(stdClass $producto, ?stdClass $presentacion, BigDecimal $cantidad, BigDecimal $factor): BigDecimal
    {
        return PrecioPresentacion::paraCantidad($producto, $presentacion, $factor, $cantidad);
    }

    private function registrarLinea(int $id, array $linea, Sucursal $branch, UsuarioInterno $actor, string $fecha, string $ticket): void
    {
        $producto = $linea['producto'];
        $lotes = $this->existencias->asignar($producto, $branch->id, $linea['base'], $fecha);
        $costo = BigDecimal::zero();
        foreach ($lotes as $item) {
            $costo = $costo->plus($item['cantidad']->multipliedBy((string) ($item['lote']->costo_unitario ?? $producto->precio_compra)));
        }
        $detalle = DB::table('detalle_venta')->insertGetId([
            'id_venta' => $id, 'id_producto' => $producto->id_producto, 'id_producto_presentacion' => $linea['presentacion']?->id,
            'cantidad' => (string) $linea['cantidad'], 'cantidad_base' => (string) $linea['base'], 'factor' => (string) $linea['factor'],
            'presentacion' => $linea['presentacion']?->nombre, 'descripcion' => $producto->nombre, 'unidad_base' => $producto->unidad_base,
            'precio_unitario' => (string) $linea['precio'], 'costo_unitario' => (string) $costo->dividedBy($linea['cantidad'], 6, RoundingMode::HalfUp),
            'costo_total' => (string) $costo->toScale(2, RoundingMode::HalfUp), 'subtotal' => (string) $linea['subtotal'],
        ], 'id_detalle_venta');
        foreach ($lotes as $item) {
            $movimiento = DB::table('movimiento_inventario')->insertGetId([
                'id_producto' => $producto->id_producto, 'id_persona' => $actor->getKey(), 'id_sucursal' => $branch->id,
                'id_lote' => $item['lote']->id_lote, 'tipo' => 'salida', 'cantidad' => (string) $item['cantidad'],
                'referencia' => $ticket, 'motivo' => 'Venta POS', 'fecha_movimiento' => $fecha,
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
