<?php

namespace Tests\Feature;

use App\Models\Modulo;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use App\Services\Correlativos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class IntegridadAdministrativaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_counter_is_independent_per_branch_and_respects_closed_periods(): void
    {
        $branches = Sucursal::orderBy('id')->pluck('id');
        $service = app(Correlativos::class);
        $this->assertSame(1, $service->siguientePrueba($branches[0], (int) date('Y')));
        $this->assertSame(2, $service->siguientePrueba($branches[0], (int) date('Y')));
        $this->assertSame(1, $service->siguientePrueba($branches[1], (int) date('Y')));
        DB::table('gestion_sucursal')->where('id_sucursal', $branches[0])->update(['cerrada' => true]);
        $this->expectException(HttpException::class);
        $service->siguientePrueba($branches[0], (int) date('Y'));
    }

    public function test_role_editor_saves_crud_flags_and_dotted_capabilities(): void
    {
        $admin = UsuarioInterno::crearConIdentidad(['nombre' => 'Admin', 'apellido' => 'Prueba', 'usuario' => 'admin', 'email' => 'admin@example.test', 'password' => 'PruebaSegura123!', 'id_rol' => Rol::where('codigo', 'administrador')->value('idrol'), 'must_change_password' => false]);
        $admin->sucursales()->attach(Sucursal::first()->id, ['activo' => true]);
        $module = Modulo::where('codigo', 'dashboard')->firstOrFail();
        $this->actingAs($admin)->post('/roles', [
            'codigo' => 'revisor-configuracion', 'nombrerol' => 'Revisor de configuración', 'descripcion' => 'Prueba RBAC', 'status' => 1,
            'permisos' => [$module->getKey() => ['r' => 1]], 'alcances' => ['dashboard' => 'sucursal', 'configuration.approve' => 'global'],
        ])->assertRedirect('/roles');
        $role = Rol::where('codigo', 'revisor-configuracion')->firstOrFail();
        $this->assertDatabaseHas('rol_capacidad', ['id_rol' => $role->getKey(), 'capacidad' => 'configuration.approve', 'alcance' => 'global']);
        $this->assertDatabaseHas('permisos', ['rolid' => $role->getKey(), 'moduloid' => $module->getKey(), 'r' => 1, 'w' => 0]);
    }

    public function test_seeders_preserve_existing_role_permission_changes(): void
    {
        $admin = Rol::where('codigo', 'administrador')->firstOrFail();
        $module = Modulo::where('codigo', 'terminales')->firstOrFail();
        DB::table('permisos')->where('rolid', $admin->getKey())->where('moduloid', $module->getKey())->update(['w' => false]);
        $this->seed();
        $this->assertDatabaseHas('permisos', ['rolid' => $admin->getKey(), 'moduloid' => $module->getKey(), 'w' => false]);
    }
}
