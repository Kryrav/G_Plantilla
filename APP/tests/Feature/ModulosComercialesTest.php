<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ModulosComercialesTest extends TestCase
{
    use RefreshDatabase;

    private const MODULES = ['catalogo-productos', 'catalogo-categorias', 'catalogo-presentaciones', 'catalogo-unidades',
        'abastecimiento', 'proveedores', 'almacen', 'inventario', 'caja', 'punto-venta', 'ventas', 'pedidos', 'clientes', 'devoluciones'];

    private const BANDERAS = [
        'punto-venta' => [1, 1, 0, 0],
        'ventas' => [1, 0, 0, 0],
        'pedidos' => [1, 1, 1, 0],
        'clientes' => [1, 1, 1, 0],
        'devoluciones' => [1, 0, 1, 0],
    ];

    public function test_commercial_modules_enforce_permissions_and_enable_operational_modules(): void
    {
        $this->seed();
        $this->assertDatabaseMissing('modulo', ['codigo' => 'operacion-comercial']);
        $this->assertDatabaseMissing('capacidad', ['codigo' => 'operacion-comercial']);
        $this->assertDatabaseMissing('rol_capacidad', ['capacidad' => 'operacion-comercial']);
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
            $banderas = self::BANDERAS[$module] ?? [1, 1, 1, 1];
            if (! isset(self::BANDERAS[$module])) {
                $banderas = in_array($module, ['inventario', 'caja'], true) ? [1, 0, 0, 0] : [1, 1, 1, 1];
            }
            [$r, $w, $u, $d] = $banderas;
            $this->assertDatabaseHas('permisos', ['rolid' => $admin->id_rol, 'moduloid' => $id, 'r' => $r, 'w' => $w, 'u' => $u, 'd' => $d]);
            $response = $this->get('/'.$module)->assertOk()
                ->assertSee('data-commercial-theme="original"', false)
                ->assertSee('href="'.route($module.'.index').'"', false);
            if ($catalogo) {
                $response->assertSee('Nuevo producto')->assertDontSee('Vista previa · Datos de ejemplo');
            } elseif ($abastecimiento) {
                $response->assertSee('Registrar compra')->assertDontSee('Vista previa · Datos de ejemplo');
            } elseif (isset(self::BANDERAS[$module])) {
                $response->assertSee(config('plantilla.modules.'.$module.'.titulo'));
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

    public function test_turnos_use_write_permission_and_cotizar_route_requires_it(): void
    {
        $this->seed();
        $admin = $this->account('administrador');
        $branch = Sucursal::where('codigo', 'CENTRAL')->firstOrFail();
        $this->actingAs($admin)->withSession(['sucursal_id' => $branch->getKey()]);

        $this->postJson('/punto-venta/pos/turnos', [
            'id_usuario' => $admin->getKey(),
            'codigo' => 'TURN-TEST',
            'nombre' => 'Turno de prueba',
            'hora_inicio' => '08:00',
            'hora_fin' => '17:00',
            'fecha' => now($branch->zona_horaria)->toDateString(),
        ])->assertOk()->assertJsonStructure(['id_turno', 'id_turno_asignacion']);

        $middleware = Route::getRoutes()->getByName('pos.ventas.cotizar')->gatherMiddleware();
        $this->assertContains("can:module,'punto-venta','w'", $middleware);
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
