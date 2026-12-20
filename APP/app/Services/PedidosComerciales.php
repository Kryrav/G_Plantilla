<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\PedidoEstado;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PedidosComerciales
{
    public const MODULO = 'pedidos';

    public function __construct(
        private ContextoComercial $contexto,
        private AccesoUsuario $acceso,
        private LineasComerciales $calculo,
        private Correlativos $correlativos,
        private Auditoria $auditoria,
        private VentaPos $ventas,
    ) {}

    public function consulta(UsuarioInterno $actor, Sucursal $sucursal): Builder
    {
        return Pedido::query()->where('id_sucursal', $sucursal->id)
            ->when($this->acceso->alcance($actor, self::MODULO) === 'propio', fn ($q) => $q->where('id_usuario', $actor->getKey()));
    }

    public function crear(UsuarioInterno $actor, array $datos): Pedido
    {
        $sucursal = $this->contexto->autorizar($actor, 'w', self::MODULO);
        $fecha = now($sucursal->zona_horaria);
        $entrega = str_replace('T', ' ', $datos['entrega']).':00';
        $gestion = (int) $fecha->year;
        $scope = [
            'id_usuario' => $actor->getKey(), 'id_sucursal' => $sucursal->id,
            'operacion' => 'comercial.pedido.crear', 'clave' => $datos['clave'],
        ];
        $huella = hash('sha256', json_encode(Arr::sortRecursive($datos), JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $datos, $sucursal, $fecha, $entrega, $gestion, $scope, $huella): Pedido {
            Sucursal::whereKey($sucursal->id)->lockForUpdate()->firstOrFail();
            $previa = DB::table('operacion_idempotente')->where($scope)->lockForUpdate()->first();
            if ($previa) {
                abort_unless(hash_equals($previa->huella, $huella), 409, 'La clave ya pertenece a otro pedido.');

                return Pedido::findOrFail(json_decode($previa->resultado, true, flags: JSON_THROW_ON_ERROR)['id_pedido']);
            }

            abort_unless($entrega > $fecha->toDateTimeString(), 422, 'La entrega debe ser posterior a la hora local de la sucursal.');
            $cliente = $this->cliente($sucursal, $datos);
            $ids = collect($datos['lineas'])->pluck('id_producto')->map(fn ($id) => (int) $id)->unique();
            $asignados = DB::table('stock_actual')->where('id_sucursal', $sucursal->id)->whereIn('id_producto', $ids)->count();
            abort_unless($asignados === $ids->count(), 422, 'Todos los productos deben estar asignados a la sucursal activa.');
            $lineas = $this->calculo->calcular($datos['lineas']);
            $total = $this->calculo->total($lineas);
            do {
                $numero = 'PED-'.str_pad((string) $this->correlativos->siguientePedido($sucursal->id, $gestion), 8, '0', STR_PAD_LEFT);
            } while (Pedido::where('id_sucursal', $sucursal->id)->where('gestion', $gestion)->where('numero_pedido', $numero)->exists());
            $pedido = Pedido::create([
                'id_institucion' => $sucursal->id_institucion, 'id_sucursal' => $sucursal->id, 'gestion' => $gestion,
                'numero_pedido' => $numero, 'id_cliente' => $cliente->getKey(), 'id_usuario' => $actor->getKey(),
                'fecha_pedido' => $fecha->toDateTimeString(), 'subtotal' => (string) $total, 'total' => (string) $total,
                'id_estado_pedido' => $this->estado('pendiente'), 'id_estado_pago' => $this->estadoPago('sin_pago'),
                'snapshot_cliente' => $cliente->nombreCompleto(), 'observaciones' => $datos['observaciones'] ?? null,
            ]);
            foreach ($lineas as $linea) {
                $producto = $linea['producto'];
                $presentacion = $linea['presentacion'];
                $pedido->detalles()->create([
                    'id_producto' => $producto->id_producto, 'id_producto_presentacion' => $presentacion?->id,
                    'cantidad' => (string) $linea['cantidad'], 'cantidad_base' => (string) $linea['base'],
                    'factor' => (string) $linea['factor'], 'presentacion' => $presentacion?->nombre,
                    'descripcion' => $producto->nombre, 'unidad_base' => $producto->unidad_base,
                    'precio_unitario' => (string) $linea['precio'], 'subtotal' => (string) $linea['subtotal'],
                ]);
            }
            $pedido->programacion()->create(['fecha_programada' => substr($entrega, 0, 10), 'hora_programada' => substr($entrega, 11)]);
            DB::table('operacion_idempotente')->insert($scope + ['huella' => $huella, 'resultado' => json_encode(['id_pedido' => $pedido->getKey()], JSON_THROW_ON_ERROR)]);
            $this->auditoria->registrar('comercial.pedido.crear', 'pedido:'.$pedido->getKey(), ['folio' => $numero], $sucursal->id);

            return $pedido;
        }, 3);
    }

    public function listo(UsuarioInterno $actor, int $id): void
    {
        $sucursal = $this->contexto->autorizar($actor, 'u', self::MODULO);
        DB::transaction(function () use ($actor, $id, $sucursal): void {
            $pedido = $this->bloquear($actor, $sucursal, $id);
            if ($pedido->estado->codigo === 'listo') {
                return;
            }
            abort_unless($pedido->estado->codigo === 'confirmado', 409, 'Confirma la reserva antes de preparar el pedido.');
            $pedido->update(['id_estado_pedido' => $this->estado('listo'), 'version_operacion' => DB::raw('version_operacion + 1')]);
            $pedido->programacion()->update(['estado' => 'en_proceso', 'fecha_inicio' => now($sucursal->zona_horaria)->toDateString()]);
            $this->auditoria->registrar('comercial.pedido.listo', 'pedido:'.$id, [], $sucursal->id);
        }, 3);
    }

    public function entregar(UsuarioInterno $actor, int $id, array $datos): int
    {
        $sucursal = $this->contexto->autorizar($actor, 'u', self::MODULO);
        $this->contexto->autorizar($actor, 'w');

        return DB::transaction(function () use ($actor, $id, $datos, $sucursal): int {
            $pedido = $this->bloquear($actor, $sucursal, $id);
            if ($pedido->estado->codigo === 'recogido' && $pedido->id_venta) {
                return (int) $pedido->id_venta;
            }
            abort_unless(in_array($pedido->estado->codigo, ['confirmado', 'listo'], true), 409, 'El pedido debe tener reserva confirmada.');
            abort_if(DB::table('pedido_pago as p')->join('pedido_pago_estado as e', 'e.id_estado_pago', '=', 'p.id_estado_pago')
                ->where('p.id_pedido', $id)->whereIn('e.codigo', ['pendiente', 'pagado'])->exists(), 409, 'Resuelve los abonos existentes antes de cobrar el pedido.');
            $venta = $this->ventas->registrar($actor, [
                'clave' => 'pedido:'.$id, 'id_sesion' => $datos['id_sesion'], 'id_cliente' => $pedido->id_cliente,
                'pagos' => [array_filter([
                    'id_forma_pago' => $datos['id_forma_pago'], 'monto' => (string) $pedido->total, 'recibido' => $datos['recibido'] ?? null,
                ], fn ($valor) => $valor !== null)],
            ], $pedido);
            $fecha = now($sucursal->zona_horaria);
            $pedido->update([
                'id_estado_pedido' => $this->estado('recogido'), 'id_estado_pago' => $this->estadoPago('pagado'),
                'id_venta' => $venta['id_venta'], 'id_usuario_entrega' => $actor->getKey(), 'fecha_entrega' => $fecha->toDateTimeString(),
                'version_operacion' => DB::raw('version_operacion + 1'),
            ]);
            $pedido->programacion()->update(['estado' => 'entregado', 'fecha_entrega' => $fecha->toDateString()]);
            $this->auditoria->registrar('comercial.pedido.entregar', 'pedido:'.$id, ['venta' => $venta['id_venta']], $sucursal->id);

            return $venta['id_venta'];
        }, 3);
    }

    private function cliente(Sucursal $sucursal, array $datos): Cliente
    {
        $clientes = Cliente::withTrashed()->where('id_institucion', $sucursal->id_institucion);
        $cliente = isset($datos['id_cliente'])
            ? $clientes->findOrFail($datos['id_cliente'])
            : $clientes->firstOrCreate([
                'id_institucion' => $sucursal->id_institucion,
                'tipo_documento' => isset($datos['documento']) ? 'CI' : 'INTERNO',
                'numero_documento' => isset($datos['documento']) ? mb_strtoupper($datos['documento']) : 'MOSTRADOR',
            ], ['nombre' => $datos['nombre_cliente'] ?? 'Cliente de mostrador', 'telefono' => $datos['telefono'] ?? null]);
        abort_unless($cliente->activo && ! $cliente->trashed(), 422, 'El cliente de la institución está inactivo.');

        return $cliente;
    }

    private function bloquear(UsuarioInterno $actor, Sucursal $sucursal, int $id): Pedido
    {
        $pedido = Pedido::where('id_sucursal', $sucursal->id)->lockForUpdate()->findOrFail($id);
        $this->contexto->autorizarRegistro($actor, 'u', $sucursal, (int) $pedido->id_usuario, self::MODULO);

        return $pedido;
    }

    private function estado(string $codigo): int
    {
        return (int) PedidoEstado::where('codigo', $codigo)->where('activo', true)->firstOrFail()->getKey();
    }

    private function estadoPago(string $codigo): int
    {
        $id = DB::table('pedido_pago_estado')->where('codigo', $codigo)->where('activo', true)->value('id_estado_pago');
        abort_unless($id, 409, 'El estado de pago del pedido no está activo.');

        return (int) $id;
    }
}
