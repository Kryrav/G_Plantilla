<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use App\Services\CatalogoProductos;
use Database\Seeders\CatalogoDemostracionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AbastecimientoTest extends TestCase
{
    use RefreshDatabase;

    private Sucursal $sucursal;

    private UsuarioInterno $admin;

    private int $proveedor;

    private object $producto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->seed(CatalogoDemostracionSeeder::class);
        $this->sucursal = Sucursal::where('codigo', 'CENTRAL')->firstOrFail();
        $this->admin = $this->cuenta('administrador', 'ab-admin');
        $this->proveedor = DB::table('proveedor')->value('id_proveedor');
        $this->producto = DB::table('producto_presentacion as pp')->join('producto as p', 'p.id_producto', '=', 'pp.id_producto')
            ->where('p.requiere_vencimiento', true)->where('pp.unidades_por_presentacion', '>', 1)
            ->first(['pp.id', 'p.id_producto', 'pp.unidades_por_presentacion as factor']);
        $this->actingAs($this->admin)->withSession(['sucursal_id' => $this->sucursal->id]);
    }

    public function test_compra_y_recepciones_parciales_con_trazabilidad_y_reversion(): void
    {
        $this->get('/abastecimiento/compras/nuevo')->assertOk()->assertSee('Guardar compra');
        $datos = $this->base() + ['id_proveedor' => $this->proveedor, 'lineas' => [[
            'id_presentacion' => $this->producto->id, 'cantidad' => '3', 'costo' => '50.00',
        ]]];
        $this->post('/abastecimiento/compras', $datos)->assertRedirect('/abastecimiento/compras/1');
        $this->post('/abastecimiento/compras', $datos)->assertRedirect('/abastecimiento/compras/1');
        $this->post('/abastecimiento/compras', array_replace($datos, ['numero_documento' => 'CAMBIA']))->assertConflict();
        $this->assertDatabaseCount('compra', 1);
        $this->assertTrue(app(CatalogoProductos::class)->tieneHistorial($this->producto->id_producto));
        $this->assertDatabaseCount('movimiento_inventario', 0);
        $this->get('/abastecimiento/compras/1')->assertOk()->assertSee('Registrar recepción');
        $this->get('/abastecimiento/recepciones/nuevo?compra=1')->assertOk()->assertSee('3.000 pendientes');

        $detalle = DB::table('detalle_compra')->value('id_detalle_compra');
        $this->post('/abastecimiento/recepciones', $this->base() + ['id_compra' => 1, 'lineas' => [$this->lote($detalle, '4', 'L-X')]])
            ->assertSessionHasErrors('lineas.0.cantidad');
        $this->assertDatabaseCount('entrada_inventario', 0);

        $recepcion = $this->base() + ['id_compra' => 1, 'lineas' => [$this->lote($detalle, '1', 'L-A'), $this->lote($detalle, '1', 'L-B')]];
        $this->post('/abastecimiento/recepciones', $recepcion)->assertRedirect('/abastecimiento/recepciones/1');
        $this->post('/abastecimiento/recepciones', $recepcion)->assertRedirect('/abastecimiento/recepciones/1');
        $this->assertDatabaseHas('compra', ['id_compra' => 1, 'estado' => 'parcial', 'total_compra' => '150']);
        $this->assertDatabaseHas('entrada_inventario', ['id_compra' => 1, 'total_compra' => '100']);
        $this->assertDatabaseCount('movimiento_inventario', 2);
        $this->assertDatabaseCount('lote_inventario', 2);
        $this->assertDatabaseHas('stock_actual', [
            'id_producto' => $this->producto->id_producto, 'id_sucursal' => $this->sucursal->id,
            'cantidad_disponible' => 2 * $this->producto->factor,
        ]);

        $this->post('/abastecimiento/recepciones', $this->base() + ['id_compra' => 1, 'lineas' => [$this->lote($detalle, '1', 'L-C')]])
            ->assertRedirect('/abastecimiento/recepciones/2');
        $this->assertDatabaseHas('compra', ['estado' => 'recibida']);
        $this->get('/abastecimiento/recepciones/2')->assertOk()->assertSee('L-C');
        $anulacion = ['sucursal' => $this->sucursal->id, 'motivo' => 'Corrección de entrega'];
        $this->patch('/abastecimiento/compras/1/anulacion', $anulacion)->assertSessionHasErrors('motivo');
        $this->patch('/abastecimiento/recepciones/2/anulacion', $anulacion)->assertRedirect('/abastecimiento/recepciones/2');
        $this->assertDatabaseHas('compra', ['estado' => 'parcial']);
        $this->assertDatabaseHas('movimiento_inventario', ['tipo' => 'ajuste_salida', 'reversa_de' => 3]);
        $this->patch('/abastecimiento/recepciones/1/anulacion', $anulacion)->assertRedirect('/abastecimiento/recepciones/1');
        $this->assertDatabaseHas('compra', ['estado' => 'registrada']);
        $this->patch('/abastecimiento/compras/1/anulacion', $anulacion)->assertRedirect('/abastecimiento/compras/1');
        $this->assertDatabaseHas('compra', ['estado' => 'anulada']);
        $this->assertDatabaseHas('auditoria_operacion', ['operacion' => 'recepcion.anular']);
        $this->assertDatabaseHas('auditoria_operacion', ['operacion' => 'compra.anular']);
        $this->assertDatabaseCount('movimiento_inventario', 6);
        $this->assertEquals(0, DB::table('stock_actual')->where('id_producto', $this->producto->id_producto)->value('cantidad_disponible'));
    }

    public function test_recepcion_directa_exige_lote_vigente_y_protege_lote_utilizado(): void
    {
        $this->get('/abastecimiento/recepciones/nuevo')->assertOk()->assertSee('Aplicar recepción');
        $renglon = ['id_presentacion' => $this->producto->id, 'cantidad' => '2.5', 'costo' => '23.80'];
        $datos = $this->base() + ['id_proveedor' => $this->proveedor];
        $this->post('/abastecimiento/recepciones', $datos + ['lineas' => [$renglon]])->assertSessionHasErrors('lineas.0.lote');
        $this->post('/abastecimiento/recepciones', $datos + ['lineas' => [$renglon + [
            'lote' => 'DIRECTO', 'vencimiento' => now()->subWeek()->toDateString(),
        ]]])->assertSessionHasErrors('lineas.0.vencimiento');
        $this->post('/abastecimiento/recepciones', $datos + ['lineas' => [$renglon + [
            'lote' => 'DIRECTO', 'vencimiento' => now()->addMonth()->toDateString(),
        ]]])->assertRedirect('/abastecimiento/recepciones/1');
        $this->assertDatabaseHas('entrada_inventario', ['id_compra' => null, 'total_compra' => '59.50']);

        $lote = DB::table('lote_inventario')->first();
        DB::table('movimiento_inventario')->insert([
            'id_producto' => $lote->id_producto, 'id_sucursal' => $lote->id_sucursal, 'id_persona' => $this->admin->getKey(),
            'id_lote' => $lote->id_lote, 'tipo' => 'ajuste_salida', 'motivo' => 'Consumo de prueba', 'cantidad' => 1,
        ]);
        $this->patch('/abastecimiento/recepciones/1/anulacion', ['sucursal' => $this->sucursal->id, 'motivo' => 'Corrección'])
            ->assertSessionHasErrors('motivo');
        $this->assertDatabaseHas('entrada_inventario', ['id_entrada' => 1, 'estado' => 'registrada']);
        $this->assertDatabaseCount('movimiento_inventario', 2);
    }

    public function test_alcance_propio_y_sucursal_activa_resguardan_documentos(): void
    {
        $datos = $this->base() + ['id_proveedor' => $this->proveedor, 'lineas' => [[
            'id_presentacion' => $this->producto->id, 'cantidad' => '1', 'costo' => '10',
        ]]];
        $this->post('/abastecimiento/compras', $datos)->assertRedirect('/abastecimiento/compras/1');
        $lector = $this->cuenta('bodeguero', 'ab-bodega');
        DB::table('rol_capacidad')->insert(['id_rol' => $lector->id_rol, 'capacidad' => 'abastecimiento', 'alcance' => 'propio']);
        DB::table('permisos')->insert([
            'rolid' => $lector->id_rol, 'moduloid' => DB::table('modulo')->where('codigo', 'abastecimiento')->value('idmodulo'),
            'r' => true, 'w' => true, 'd' => false,
        ]);

        DB::table('rol_capacidad')->insert(['id_rol' => $lector->id_rol, 'capacidad' => 'almacen', 'alcance' => 'propio']);
        DB::table('permisos')->insert([
            'rolid' => $lector->id_rol, 'moduloid' => DB::table('modulo')->where('codigo', 'almacen')->value('idmodulo'),
            'r' => true, 'w' => true,
        ]);
        $this->flushSession();
        $this->actingAs($lector)->withSession(['sucursal_id' => $this->sucursal->id]);
        $this->get('/abastecimiento/compras/1')->assertNotFound();
        $this->get('/abastecimiento/recepciones/nuevo?compra=1')->assertNotFound();
        $this->post('/abastecimiento/compras', $datos)->assertRedirect('/abastecimiento/compras/2');
        $this->patch('/abastecimiento/compras/2/anulacion', ['sucursal' => $this->sucursal->id, 'motivo' => 'Corrección'])->assertForbidden();
        $this->get('/abastecimiento/compras/2')->assertOk();
        $norte = Sucursal::where('codigo', 'NORTE')->firstOrFail();
        $this->admin->sucursales()->attach($norte->id, ['activo' => true]);
        $this->flushSession();
        $this->actingAs($this->admin)->withSession(['sucursal_id' => $norte->id]);
        $this->get('/abastecimiento/compras/1')->assertNotFound();
        $this->post('/abastecimiento/compras', $datos)->assertSessionHasErrors('sucursal');
    }

    public function test_bodeguero_recibe_compra_de_la_sucursal_sin_acceder_a_costos_ni_a_compras(): void
    {
        $datos = $this->base() + ['id_proveedor' => $this->proveedor, 'lineas' => [[
            'id_presentacion' => $this->producto->id, 'cantidad' => '1', 'costo' => '87.41',
        ]]];
        $this->post('/abastecimiento/compras', $datos)->assertRedirect('/abastecimiento/compras/1');
        $bodega = $this->cuenta('bodeguero', 'ab-bodega-sucursal');
        DB::table('rol_capacidad')->insert(['id_rol' => $bodega->id_rol, 'capacidad' => 'almacen', 'alcance' => 'sucursal']);
        DB::table('permisos')->insert([
            'rolid' => $bodega->id_rol, 'moduloid' => DB::table('modulo')->where('codigo', 'almacen')->value('idmodulo'),
            'r' => true, 'w' => true,
        ]);

        $this->flushSession();
        $this->actingAs($bodega)->withSession(['sucursal_id' => $this->sucursal->id]);
        $this->get('/abastecimiento/compras/1')->assertForbidden();
        $this->get('/abastecimiento')->assertForbidden();
        $this->get('/abastecimiento?seccion=recepciones')->assertOk()->assertSee('Almacén');
        $this->get('/almacen')->assertOk()->assertSee('Recibir compra')->assertDontSee('Recepción directa');
        $this->get('/almacen/compras-pendientes')->assertOk()->assertSee('Registrar recepción')->assertDontSee('87.41');
        $this->get('/abastecimiento/recepciones/nuevo')->assertForbidden();
        $this->get('/abastecimiento/recepciones/nuevo?compra=1')->assertOk()->assertDontSee('data-costo=', false)->assertDontSee('87.41');
        $this->post('/abastecimiento/recepciones', $datos)->assertForbidden();

        $detalle = DB::table('detalle_compra')->value('id_detalle_compra');
        $this->post('/abastecimiento/recepciones', $this->base() + ['id_compra' => 1, 'lineas' => [$this->lote($detalle, '1', 'SOLO-BODEGA')]])
            ->assertRedirect('/abastecimiento/recepciones/1');
        $this->get('/abastecimiento/recepciones/1')->assertOk()->assertSee('SOLO-BODEGA')->assertDontSee('Costo por presentación')
            ->assertDontSee('87,41')->assertDontSee('href="'.route('abastecimiento.show', ['compras', 1]).'"', false);
        $this->assertDatabaseHas('entrada_inventario', ['id_compra' => 1, 'total_compra' => '87.41']);
    }

    private function cuenta(string $rol, string $usuario): UsuarioInterno
    {
        $cuenta = UsuarioInterno::crearConIdentidad([
            'nombre' => 'Prueba', 'apellido' => 'Abastecimiento', 'usuario' => $usuario, 'email' => $usuario.'@example.test',
            'password' => 'SoloPruebas9!', 'id_rol' => Rol::where('codigo', $rol)->firstOrFail()->getKey(),
            'id_sucursal_default' => $this->sucursal->id, 'must_change_password' => false,
        ]);
        $cuenta->sucursales()->attach($this->sucursal->id, ['activo' => true]);

        return $cuenta;
    }

    private function base(): array
    {
        return ['sucursal' => $this->sucursal->id, 'clave' => (string) Str::uuid()];
    }

    private function lote(int $detalle, string $cantidad, string $lote): array
    {
        return [
            'id_detalle_compra' => $detalle, 'cantidad' => $cantidad, 'lote' => $lote,
            'vencimiento' => now()->addMonth()->toDateString(),
        ];
    }
}
