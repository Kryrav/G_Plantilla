<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ModulosComercialesTest extends TestCase
{
    use RefreshDatabase;

    private const MODULES = ['catalogo-productos', 'catalogo-categorias', 'catalogo-presentaciones', 'catalogo-unidades',
        'abastecimiento', 'proveedores', 'almacen', 'inventario', 'punto-venta', 'caja'];

    public function test_commercial_modules_enforce_permissions_and_enable_operational_modules(): void
    {
        $this->seed();
        $admin = $this->account('administrador');
        $operator = $this->account('operador-sucursal');

        foreach (self::MODULES as $module) {
            $this->get('/'.$module)->assertRedirect(route('login'));
        }
        $this->actingAs($admin);
        foreach (self::MODULES as $module) {
            $id = DB::table('modulo')->where('codigo', $module)->value('idmodulo');
            $catalogo = $module === 'catalogo-productos';
            $abastecimiento = $module === 'abastecimiento';
            $operativo = ! in_array($module, ['inventario', 'punto-venta', 'caja'], true);
            $this->assertDatabaseHas('permisos', ['rolid' => $admin->id_rol, 'moduloid' => $id, 'r' => 1, 'w' => (int) $operativo, 'u' => (int) $operativo, 'd' => (int) $operativo]);
            $response = $this->get('/'.$module)->assertOk()
                ->assertSee('data-commercial-theme="original"', false)
                ->assertSee('href="'.route($module.'.index').'"', false);
            if ($catalogo) {
                $response->assertSee('Nuevo producto')->assertDontSee('Vista previa · Datos de ejemplo');
            } elseif ($abastecimiento) {
                $response->assertSee('Registrar compra')->assertDontSee('Vista previa · Datos de ejemplo');
            } elseif ($module === 'punto-venta') {
                $response->assertSee('Punto de venta')->assertSee('Buscar por nombre')->assertDontSee('Datos de ejemplo');
            } else {
                $response->assertDontSee('Vista previa · Datos de ejemplo');
            }
        }
        $this->flushSession();
        $this->actingAs($operator)->get('/dashboard')->assertOk()->assertDontSee('href="'.route('catalogo-productos.index').'"', false);
        foreach (self::MODULES as $module) {
            $this->get('/'.$module)->assertForbidden();
        }
        foreach (['producto', 'entrada_inventario', 'movimiento_inventario'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_theme_preview_does_not_persist_and_only_institutional_editors_can_save(): void
    {
        $this->seed();
        $this->actingAs($this->account('administrador'));
        $preview = '/parametros/estilo-comercial/vista-previa/catalogo-productos';
        $change = ['clave' => 'interfaz.tema_comercial', 'valor' => 'naraservices'];

        $this->get($preview.'?tema=naraservices')->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertSee('data-commercial-theme="naraservices"', false)->assertDontSee('id="sidebar"', false);
        $this->get($preview.'?tema=invalido')->assertStatus(422);
        $this->get('/parametros/estilo-comercial/vista-previa/usuarios?tema=original')->assertNotFound();
        $this->get('/catalogo-productos')->assertSee('data-commercial-theme="original"', false);
        $this->from('/parametros')->post('/parametros', array_replace($change, ['valor' => 'invalido']))->assertSessionHasErrors('valor');
        $this->from('/parametros')->post('/parametros', $change)->assertRedirect('/parametros');

        foreach (self::MODULES as $module) {
            $this->get('/'.$module.'?tema=original')->assertOk()->assertSee('data-commercial-theme="naraservices"', false);
        }
        $this->assertDatabaseHas('auditoria_operacion', ['operacion' => 'parametro.actualizar']);
        $this->assertDatabaseMissing('configuracion', ['clave' => 'sitio_web.apariencia']);
        $this->from('/parametros')->post('/parametros', array_replace($change, ['valor' => 'original']))->assertRedirect('/parametros');
        $this->get('/catalogo-productos')->assertSee('data-commercial-theme="original"', false);

        $this->flushSession();
        $this->actingAs($this->account('operador-sucursal'));
        $this->get($preview.'?tema=naraservices')->assertForbidden();
        $this->post('/parametros', $change)->assertForbidden();
        $this->post('/parametros', $change + ['id_sucursal' => session('sucursal_id')])->assertStatus(422);
    }

    public function test_split_routes_use_real_pages_and_keep_legacy_urls(): void
    {
        $this->seed();
        $admin = $this->account('administrador');
        $this->actingAs($admin);
        $this->get('/operacion-comercial')->assertOk()->assertSee('Punto de venta (POS)');
        $this->get('/ventas')->assertOk()->assertSee('Ventas y comprobantes');
        $this->get('/pedidos')->assertOk()->assertSee('Pedidos anticipados');
        $this->get('/reportes-comerciales')->assertOk()->assertSee('Reportes comerciales');
        $this->get('/clientes')->assertOk()->assertSee('Datos de ejemplo');

        $sucursal = Sucursal::where('codigo', 'CENTRAL')->firstOrFail();
        $datos = [
            'id_usuario' => $admin->getKey(), 'codigo' => 'T-POS', 'nombre' => 'Turno de prueba',
            'hora_inicio' => '08:00', 'hora_fin' => '17:00',
            'fecha' => now($sucursal->zona_horaria)->toDateString(),
        ];
        $pos = DB::table('modulo')->where('codigo', 'punto-venta')->value('idmodulo');
        $permisos = DB::table('permisos')->where('rolid', $admin->id_rol)->where('moduloid', $pos);
        $permisos->update(['w' => true]);
        $this->postJson('/punto-venta/pos/turnos', $datos)->assertForbidden();
        $permisos->update(['u' => true]);
        $turno = $this->postJson('/punto-venta/pos/turnos', $datos)->assertOk()->json('id_turno_asignacion');
        $this->postJson('/operacion-comercial/pos/turnos', $datos)->assertOk()->assertJsonPath('id_turno_asignacion', $turno);
    }

    public function test_menu_transition_preserves_explicit_grants_and_scope(): void
    {
        $this->seed();
        $rol = Rol::firstOrCreate(['codigo' => 'vendedor'], ['nombrerol' => 'Vendedor']);
        $origen = DB::table('modulo')->where('codigo', 'operacion-comercial')->value('idmodulo');
        $pedidos = DB::table('modulo')->where('codigo', 'pedidos')->value('idmodulo');
        DB::table('rol_capacidad')->insert([
            ['id_rol' => $rol->getKey(), 'capacidad' => 'operacion-comercial', 'alcance' => 'propio'],
            ['id_rol' => $rol->getKey(), 'capacidad' => 'pedidos', 'alcance' => 'propio'],
        ]);
        DB::table('permisos')->insert([
            ['rolid' => $rol->getKey(), 'moduloid' => $origen, 'r' => true, 'w' => true, 'u' => false, 'd' => false],
            ['rolid' => $rol->getKey(), 'moduloid' => $pedidos, 'r' => true, 'w' => false, 'u' => true, 'd' => false],
        ]);

        $migracion = require database_path('migrations/2026_12_20_090000_integrar_navegacion_y_permisos_comerciales.php');
        $migracion->up();
        $pos = DB::table('modulo')->where('codigo', 'punto-venta')->value('idmodulo');
        $ventas = DB::table('modulo')->where('codigo', 'ventas')->value('idmodulo');
        $this->assertDatabaseHas('permisos', ['rolid' => $rol->getKey(), 'moduloid' => $pos, 'r' => true, 'w' => true, 'u' => false]);
        $this->assertDatabaseHas('permisos', ['rolid' => $rol->getKey(), 'moduloid' => $ventas, 'r' => true, 'w' => false]);
        $this->assertDatabaseHas('permisos', ['rolid' => $rol->getKey(), 'moduloid' => $pedidos, 'r' => true, 'w' => false, 'u' => true]);
        $this->assertDatabaseHas('rol_capacidad', ['id_rol' => $rol->getKey(), 'capacidad' => 'punto-venta', 'alcance' => 'propio']);

        DB::table('permisos')->where('rolid', $rol->getKey())->where('moduloid', $pos)->update(['w' => false]);
        $migracion->up();
        $this->assertDatabaseHas('permisos', ['rolid' => $rol->getKey(), 'moduloid' => $pos, 'w' => false]);
    }

    private function account(string $code): UsuarioInterno
    {
        $branch = Sucursal::where('codigo', 'CENTRAL')->firstOrFail();
        $user = UsuarioInterno::crearConIdentidad([
            'nombre' => 'Prueba', 'apellido' => 'Comercial', 'usuario' => $code, 'email' => $code.'@example.test',
            'password' => 'Comercial9!Prueba', 'id_rol' => Rol::where('codigo', $code)->firstOrFail()->getKey(),
            'id_sucursal_default' => $branch->getKey(), 'must_change_password' => false,
        ]);
        $user->sucursales()->attach($branch->getKey(), ['activo' => true]);

        return $user;
    }
}
