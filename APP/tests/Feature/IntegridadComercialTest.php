<?php

namespace Tests\Feature;

use App\Models\CajaSesion;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Closure;
use Database\Seeders\CatalogosComercialesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntegridadComercialTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $database = DB::connection()->getDatabaseName();
        if (DB::getDriverName() === 'mysql' && ($database !== getenv('COMERCIAL_TEST_DB')
            || ! preg_match('/^codex_com_limpia_\d{8}_\d{6}_[a-f0-9]{6}$/D', $database))) {
            throw new \LogicException('Las pruebas comerciales de MySQL requieren una base de ensayo limpia y explícita.');
        }
    }

    public function test_pos_enforces_permissions_and_commits_fefo_cash_and_the_ticket_once(): void
    {
        $d = $this->preparar();
        $this->actingAs($d['actor']);
        $apertura = ['id_turno_asignacion' => $d['asignacion'], 'id_terminal' => $d['terminal'], 'monto_inicial' => '50.00'];
        $this->postJson('/operacion-comercial/pos/cajas', $apertura)->assertForbidden();
        $this->habilitar($d['actor']);
        $caja = $this->postJson('/operacion-comercial/pos/cajas', $apertura)->assertOk()->json('id_sesion');
        $this->postJson('/operacion-comercial/pos/cajas', $apertura)->assertOk()->assertJsonPath('id_sesion', $caja);

        $venta = [
            'clave' => 'venta-prueba-1', 'id_sesion' => $caja,
            'lineas' => [['id_producto' => $d['producto'], 'cantidad' => '5.000']],
            'pagos' => [['id_forma_pago' => $d['efectivo'], 'monto' => '27.50', 'recibido' => '30.00']],
        ];
        $respuesta = $this->postJson('/operacion-comercial/pos/ventas', $venta)->assertOk()->assertJsonPath('total', '27.50')->json();
        $this->postJson('/operacion-comercial/pos/ventas', $venta)->assertOk()->assertExactJson($respuesta);
        $this->postJson('/operacion-comercial/pos/ventas', array_replace($venta, ['id_cliente' => 42]))->assertConflict();
        $this->assertDatabaseHas('venta', ['id_venta' => $respuesta['id_venta'], 'estado' => 'pagada']);
        $this->assertDatabaseHas('pago_venta', ['monto' => 27.5, 'monto_recibido' => 30, 'cambio' => 2.5]);
        $this->assertDatabaseCount('venta', 1);
        $this->assertDatabaseCount('caja_movimiento', 1);
        $this->assertDatabaseCount('movimiento_origen', 2);
        $this->assertDatabaseHas('lote_inventario', ['id_lote' => $d['primero'], 'cantidad_disponible' => 0]);
        $this->assertDatabaseHas('lote_inventario', ['id_lote' => $d['segundo'], 'cantidad_disponible' => 2]);
        $this->assertDatabaseHas('stock_actual', ['id_producto' => $d['producto'], 'id_sucursal' => $d['branch']->id, 'cantidad_disponible' => 2]);
        $this->assertDatabaseHas('auditoria_operacion', ['operacion' => 'comercial.venta.registrar']);

        $this->postJson("/operacion-comercial/pos/cajas/{$caja}/cierre", ['monto_final_declarado' => '70.00'])->assertUnprocessable();
        $this->postJson("/operacion-comercial/pos/cajas/{$caja}/cierre", ['monto_final_declarado' => '77.50'])->assertOk()
            ->assertJsonPath('estado', 'cerrada')->assertJsonPath('efectivo_esperado', '77.50');
        $this->postJson('/operacion-comercial/pos/ventas', $venta)->assertOk()->assertExactJson($respuesta);
        $this->postJson('/operacion-comercial/pos/ventas', array_replace($venta, ['clave' => 'otra']))->assertConflict();
        $this->rechaza(fn () => DB::table('venta')->where('id_venta', $respuesta['id_venta'])->update(['total' => 1]));
        $this->rechaza(fn () => DB::table('movimiento_origen')->delete());
    }

    public function test_cash_module_can_open_and_close_its_own_session_without_sales_permission(): void
    {
        $d = $this->preparar();
        $actor = $d['actor'];
        $this->actingAs($actor);
        $permisos = DB::table('permisos')->where('rolid', $actor->id_rol);
        (clone $permisos)->whereIn('moduloid', DB::table('modulo')->whereIn('codigo', ['operacion-comercial', 'punto-venta'])->select('idmodulo'))
            ->update(['r' => false, 'w' => false, 'u' => false]);

        $apertura = ['id_turno_asignacion' => $d['asignacion'], 'id_terminal' => $d['terminal'], 'monto_inicial' => '50.00'];
        $this->get('/caja')->assertOk()->assertSee('Caja')->assertDontSee('Abrir caja');
        $this->post('/caja/sesiones', $apertura)->assertForbidden();
        $this->postJson('/operacion-comercial/pos/cajas', $apertura)->assertForbidden();

        $permisos->where('moduloid', DB::table('modulo')->where('codigo', 'caja')->value('idmodulo'))->update(['w' => true, 'u' => true]);
        $this->get('/operacion-comercial')->assertForbidden();
        $this->get('/caja')->assertOk()->assertSee('Abrir caja')->assertSee('Terminal administrativa 1');
        $this->post('/caja/sesiones', $apertura)->assertRedirect('/caja');
        $sesion = CajaSesion::where('id_usuario', $actor->getKey())->firstOrFail();

        $this->get('/caja')->assertOk()->assertSee('Sesión #'.$sesion->id_sesion)->assertSee('Cerrar caja');
        $this->postJson('/operacion-comercial/pos/ventas', ['id_sesion' => $sesion->id_sesion])->assertForbidden();
        $this->from('/caja')->post('/caja/sesiones/'.$sesion->id_sesion.'/cierre', ['monto_final_declarado' => '48.00'])
            ->assertRedirect('/caja')->assertSessionHasErrors('caja');
        $this->post('/caja/sesiones/'.$sesion->id_sesion.'/cierre', ['monto_final_declarado' => '50.00'])->assertRedirect('/caja');
        $this->get('/caja')->assertOk()->assertSee('Cerrada')->assertSee('Bs 50,00');
    }

    public function test_database_rejects_context_crossings_and_pos_cannot_use_reserved_stock(): void
    {
        $d = $this->preparar();
        $this->actingAs($d['actor']);
        $this->habilitar($d['actor']);
        $this->rechaza(fn () => DB::table('turno_asignacion')->insert([
            'id_institucion' => $d['branch']->id_institucion, 'id_sucursal' => Sucursal::where('codigo', 'NORTE')->value('id'),
            'id_turno' => $d['turno'], 'id_usuario' => $d['actor']->getKey(), 'fecha' => $d['fecha'],
        ]));
        $this->postJson('/operacion-comercial/pos/cajas', [
            'id_turno_asignacion' => $d['asignacion'], 'id_terminal' => $d['otraTerminal'], 'monto_inicial' => '0.00',
        ])->assertUnprocessable()->assertJsonPath('message', 'La terminal no está activa en la sucursal.');
        $caja = $this->postJson('/operacion-comercial/pos/cajas', [
            'id_turno_asignacion' => $d['asignacion'], 'id_terminal' => $d['terminal'], 'monto_inicial' => '0.00',
        ])->assertOk()->json('id_sesion');

        $reserva = $this->detallePedido($d);
        $this->rechaza(fn () => DB::table('reserva_inventario')->insert(array_replace($reserva, ['cantidad' => 9])));
        DB::table('reserva_inventario')->insert($reserva);
        $this->postJson('/operacion-comercial/pos/ventas', [
            'clave' => 'prueba-reserva', 'id_sesion' => $caja,
            'lineas' => [['id_producto' => $d['producto'], 'cantidad' => 6]],
            'pagos' => [['id_forma_pago' => $d['efectivo'], 'monto' => '33.00']],
        ])->assertUnprocessable()->assertJsonPath('message', 'Existencia vendible insuficiente para Producto POS.');
        $this->assertDatabaseCount('venta', 0);
        $this->assertDatabaseCount('pago_venta', 0);
        $this->assertDatabaseCount('caja_movimiento', 0);
        $this->assertDatabaseCount('movimiento_origen', 0);
        $this->assertDatabaseHas('stock_actual', ['id_producto' => $d['producto'], 'cantidad_disponible' => 7]);
        $this->rechaza(fn () => DB::table('movimiento_origen')->insert(['id_movimiento' => DB::table('movimiento_inventario')->min('id_movimiento')]));

        $pedidoId = (int) DB::table('pedido')->value('id_pedido');
        $this->postJson("/operacion-comercial/pedidos/{$pedidoId}/cancelacion")->assertOk()->assertJsonPath('estado', 'cancelado');
        $this->assertDatabaseCount('reserva_inventario', 1);
        $this->assertDatabaseHas('reserva_inventario', ['estado' => 'liberada']);
        $this->detallePedido($d, 'PED-TEST-2');
        $otroPedido = (int) DB::table('pedido')->max('id_pedido');
        $vence = now($d['branch']->zona_horaria)->addDay()->toDateTimeString();
        $this->postJson("/operacion-comercial/pedidos/{$otroPedido}/reserva", ['vence_en' => $vence])
            ->assertOk()->assertJsonPath('estado', 'confirmado')->assertJsonPath('reservas', 2);
        $this->assertDatabaseHas('reserva_inventario', ['id_lote' => $d['primero'], 'estado' => 'activa', 'cantidad' => 2]);
        $this->assertDatabaseHas('reserva_inventario', ['id_lote' => $d['segundo'], 'estado' => 'activa', 'cantidad' => 1]);
        $this->postJson("/operacion-comercial/pedidos/{$otroPedido}/reserva", ['vence_en' => $vence])->assertOk()->assertJsonPath('reservas', 2);

        $initial = DB::table('pedido_estado')->where('codigo', 'pendiente')->first();
        $this->rechaza(fn () => DB::table('pedido_estado')->insert([
            'codigo' => 'otro-inicial', 'nombre' => 'Otro inicial', 'es_inicial' => true,
        ]));
        DB::table('pedido_estado')->where('id_estado_pedido', $initial->id_estado_pedido)->update(['nombre' => 'Personalizado']);
        $this->seed(CatalogosComercialesSeeder::class);
        $this->assertDatabaseHas('pedido_estado', ['codigo' => 'pendiente', 'nombre' => 'Personalizado']);
    }

    public function test_pedido_se_reserva_y_se_entrega_con_un_solo_cobro(): void
    {
        $d = $this->preparar();
        $this->actingAs($d['actor']);
        $entrada = [
            'clave' => 'pedido-demostracion', 'entrega' => $d['fecha'].'T14:00',
            'documento' => 'CI-PRUEBA', 'nombre_cliente' => 'Cliente del kiosco',
            'lineas' => [['id_producto' => $d['producto'], 'cantidad' => '3']],
        ];
        $this->postJson('/pedidos', $entrada)->assertForbidden();
        $this->habilitar($d['actor']);
        $this->get('/pedidos/crear')->assertOk()->assertSee('Nuevo pedido');
        $caja = $this->postJson('/caja/sesiones', [
            'id_turno_asignacion' => $d['asignacion'], 'id_terminal' => $d['terminal'], 'monto_inicial' => '20.00',
        ])->assertOk()->json('id_sesion');
        $id = $this->postJson('/pedidos', $entrada)->assertOk()->json('id_pedido');
        $this->postJson('/pedidos', $entrada)->assertOk()->assertJsonPath('id_pedido', $id);
        $this->get('/pedidos')->assertOk()->assertSee('Cliente del kiosco');
        $this->get("/pedidos/{$id}")->assertOk()->assertSee('Confirmar reserva');
        $this->postJson("/pedidos/{$id}/reserva", ['vence_en' => $d['fecha'].'T16:00'])->assertOk()->assertJsonPath('reservas', 2);
        $this->assertDatabaseHas('stock_actual', ['id_producto' => $d['producto'], 'cantidad_disponible' => 7]);
        $this->getJson('/operacion-comercial/pos/productos?q=Producto')->assertOk()->assertJsonPath('0.vendible', '4');
        $this->postJson("/pedidos/{$id}/listo")->assertOk();
        $pago = ['id_sesion' => $caja, 'id_forma_pago' => $d['efectivo'], 'recibido' => '20.00'];
        $venta = $this->postJson("/pedidos/{$id}/entrega", $pago)->assertOk()->json('id_venta');
        $this->postJson("/pedidos/{$id}/entrega", $pago)->assertOk()->assertJsonPath('id_venta', $venta);
        $this->postJson("/pedidos/{$id}/cancelacion")->assertConflict();
        $this->assertDatabaseHas('pedido', ['id_pedido' => $id, 'id_venta' => $venta]);
        $this->assertDatabaseHas('pedido_programacion', ['id_pedido' => $id, 'estado' => 'entregado']);
        $this->assertDatabaseCount('venta', 1);
        $this->assertDatabaseCount('caja_movimiento', 1);
        $this->assertDatabaseCount('movimiento_origen', 2);
        $this->assertSame(2, DB::table('reserva_inventario')->where('estado', 'consumida')->count());
        $this->assertDatabaseHas('stock_actual', ['id_producto' => $d['producto'], 'cantidad_disponible' => 4]);
        $this->get("/operacion-comercial/pos/ventas/{$venta}/comprobante")->assertOk()->assertSee('Comprobante interno')->assertSee('Cliente del kiosco');
        $this->get('/reportes-comerciales?tipo=ventas')->assertOk()->assertSee('16,50');
    }

    public function test_venta_fraccionada_y_egresos_cuadran_con_el_arqueo(): void
    {
        $d = $this->preparar('kg');
        $this->actingAs($d['actor']);
        $this->habilitar($d['actor']);
        $caja = $this->postJson('/caja/sesiones', [
            'id_turno_asignacion' => $d['asignacion'], 'id_terminal' => $d['terminal'], 'monto_inicial' => '50.00',
        ])->assertOk()->json('id_sesion');
        $negocio = ['id_sesion' => $caja, 'lineas' => [['id_producto' => $d['producto'], 'cantidad' => '0.500']]];
        $discreto = DB::table('producto')->insertGetId([
            'id_categoria' => DB::table('producto')->where('id_producto', $d['producto'])->value('id_categoria'),
            'nombre' => 'Empaque individual', 'unidad_base' => 'unidad', 'precio_venta' => 5.5,
        ], 'id_producto');
        $this->postJson('/operacion-comercial/pos/ventas/cotizacion', [
            'id_sesion' => $caja, 'lineas' => [['id_producto' => $discreto, 'cantidad' => '0.500']],
        ])->assertUnprocessable()->assertJsonPath('message', 'Este producto se vende en unidades enteras.');
        $this->postJson('/operacion-comercial/pos/ventas/cotizacion', $negocio)->assertOk()->assertJsonPath('total', '2.75');
        $this->postJson('/operacion-comercial/pos/ventas', $negocio + [
            'clave' => 'venta-medio-kilo', 'pagos' => [['id_forma_pago' => $d['efectivo'], 'monto' => '2.75']],
        ])->assertOk();
        $this->assertDatabaseHas('stock_actual', ['id_producto' => $d['producto'], 'cantidad_disponible' => 6.5]);
        $movimiento = ['clave' => 'efectivo-adicional', 'tipo' => 'ingreso', 'monto' => '10.00', 'motivo' => 'Cambio chico'];
        $registro = $this->postJson("/caja/sesiones/{$caja}/movimientos", $movimiento)->assertOk()->json();
        $this->postJson("/caja/sesiones/{$caja}/movimientos", $movimiento)->assertOk()->assertExactJson($registro);
        $retiro = ['clave' => 'pago-bolsa', 'tipo' => 'retiro', 'monto' => '5.00', 'motivo' => 'Bolsas para pedidos'];
        $this->postJson("/caja/sesiones/{$caja}/movimientos", $retiro)->assertOk();
        $this->postJson("/caja/sesiones/{$caja}/movimientos", array_replace($retiro, ['clave' => 'retiro-invalido', 'monto' => '999.00']))->assertUnprocessable();
        $this->get('/caja')->assertOk()->assertSee('Bs 57,75');
        $this->postJson("/caja/sesiones/{$caja}/cierre", ['monto_final_declarado' => '57.50', 'motivo' => 'Faltante registrado'])
            ->assertOk()->assertJsonPath('efectivo_esperado', '57.75')->assertJsonPath('diferencia', '-0.25');
        $this->get('/caja')->assertOk()->assertSee('Faltante registrado');
        $this->get('/reportes-comerciales?tipo=caja')->assertOk()->assertSee('57.75');
        $this->assertDatabaseCount('caja_movimiento', 3);
    }

    private function preparar(string $unidad = 'unidad'): array
    {
        $this->travelTo(now('America/La_Paz')->startOfYear()->addDays(10)->setHour(12));
        $this->seed();
        $branch = Sucursal::where('codigo', 'CENTRAL')->firstOrFail();
        $actor = UsuarioInterno::crearConIdentidad([
            'nombre' => 'Cajero', 'apellido' => 'Prueba', 'usuario' => 'caja-test', 'email' => 'caja-test@example.test',
            'password' => 'Caja9!Prueba', 'id_rol' => Rol::where('codigo', 'administrador')->value('idrol'),
            'id_sucursal_default' => $branch->id, 'must_change_password' => false,
        ]);
        $actor->sucursales()->attach($branch->id, ['activo' => true]);
        $fecha = now($branch->zona_horaria)->toDateString();
        $turno = DB::table('turno')->insertGetId([
            'id_institucion' => $branch->id_institucion, 'id_sucursal' => $branch->id, 'codigo' => 'T1',
            'nombre' => 'Prueba', 'hora_inicio' => '08:00:00', 'hora_fin' => '17:00:00', 'orden' => 1,
        ], 'id_turno');
        $asignacion = DB::table('turno_asignacion')->insertGetId([
            'id_institucion' => $branch->id_institucion, 'id_sucursal' => $branch->id, 'id_turno' => $turno,
            'id_usuario' => $actor->getKey(), 'fecha' => $fecha,
        ], 'id_asignacion');
        $terminal = DB::table('terminal')->where('id_sucursal', $branch->id)->value('id');
        $otraTerminal = DB::table('terminal')->where('id_sucursal', '<>', $branch->id)->value('id');
        $efectivo = DB::table('forma_pago')->where('codigo', 'efectivo')->value('id_forma_pago');
        $category = DB::table('categoria')->insertGetId(['nombre' => 'Abarrotes'], 'id_categoria');
        $producto = DB::table('producto')->insertGetId([
            'id_categoria' => $category, 'nombre' => 'Producto POS', 'unidad_base' => $unidad, 'precio_venta' => 5.5, 'requiere_lote' => true, 'requiere_vencimiento' => true,
        ], 'id_producto');
        $lote = function (string $code, int $days, int $amount) use ($branch, $actor, $producto, $fecha): int {
            $id = DB::table('lote_inventario')->insertGetId([
                'id_producto' => $producto, 'id_sucursal' => $branch->id, 'codigo_lote' => $code,
                'fecha_vencimiento' => now($branch->zona_horaria)->addDays($days)->toDateString(), 'costo_unitario' => 2,
            ], 'id_lote');
            DB::table('movimiento_inventario')->insert([
                'id_producto' => $producto, 'id_sucursal' => $branch->id, 'id_lote' => $id,
                'id_persona' => $actor->getKey(), 'tipo' => 'ajuste_entrada', 'cantidad' => $amount, 'fecha_movimiento' => $fecha.' 10:00:00',
            ]);

            return $id;
        };
        $segundo = $lote('L2', 5, 5);
        $primero = $lote('L1', 3, 2);

        return compact('branch', 'actor', 'fecha', 'turno', 'asignacion', 'terminal', 'otraTerminal', 'efectivo', 'producto', 'primero', 'segundo');
    }

    private function detallePedido(array $d, string $numero = 'PED-TEST'): array
    {
        $cliente = DB::table('cliente')->insertGetId([
            'id_institucion' => $d['branch']->id_institucion, 'nombre' => 'Cliente de prueba', 'numero_documento' => 'CI-'.$numero,
        ], 'id_cliente');
        $pedido = DB::table('pedido')->insertGetId([
            'id_institucion' => $d['branch']->id_institucion, 'id_sucursal' => $d['branch']->id,
            'id_cliente' => $cliente, 'id_usuario' => $d['actor']->getKey(),
            'gestion' => (int) substr($d['fecha'], 0, 4), 'numero_pedido' => $numero,
            'id_estado_pedido' => DB::table('pedido_estado')->where('codigo', 'pendiente')->value('id_estado_pedido'),
            'id_estado_pago' => DB::table('pedido_pago_estado')->where('codigo', 'sin_pago')->value('id_estado_pago'),
        ], 'id_pedido');
        $detalle = DB::table('detalle_pedido')->insertGetId([
            'id_pedido' => $pedido, 'id_producto' => $d['producto'], 'cantidad' => 3,
            'cantidad_base' => 3, 'factor' => 1, 'precio_unitario' => 5.5, 'subtotal' => 16.5,
        ], 'id_detalle_pedido');

        return [
            'id_detalle_pedido' => $detalle, 'id_lote' => $d['segundo'], 'id_producto' => $d['producto'],
            'id_sucursal' => $d['branch']->id, 'id_usuario' => $d['actor']->getKey(), 'cantidad' => 3,
            'vence_en' => now($d['branch']->zona_horaria)->addDay()->toDateTimeString(),
            'created_at' => now($d['branch']->zona_horaria)->toDateTimeString(),
        ];
    }

    private function habilitar(UsuarioInterno $actor): void
    {
        DB::table('permisos')->where('rolid', $actor->id_rol)->whereIn('moduloid',
            DB::table('modulo')->whereIn('codigo', ['punto-venta', 'caja', 'pedidos'])->select('idmodulo'))->update(['w' => true, 'u' => true]);
    }

    private function rechaza(Closure $operation): void
    {
        try {
            $operation();
            $this->fail('La base aceptó una operación inválida.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }
}
