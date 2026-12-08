<?php

namespace Tests\Feature;

use App\Models\Autorizacion;
use App\Models\MenuItem;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PerfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_shortcuts_follow_role_permissions_and_menu_visibility(): void
    {
        $this->seed();
        $operator = $this->account('operador', 'operador-sucursal');

        $this->actingAs($operator)->get('/perfil')->assertOk()
            ->assertViewHas('shortcuts', fn (array $links) => array_column($links, 'codigo') === ['sucursales', 'terminales', 'parametros']);

        MenuItem::where('ruta_nombre', 'terminales.index')->update(['visible' => false]);
        $this->get('/perfil')->assertOk()
            ->assertViewHas('shortcuts', fn (array $links) => array_column($links, 'codigo') === ['sucursales', 'parametros'])
            ->assertDontSee(route('terminales.index'));
        $this->get('/usuarios')->assertForbidden();
    }

    public function test_approval_summary_counts_pending_requests_from_other_accounts_for_reviewers(): void
    {
        $this->seed();
        $reviewer = $this->account('revisor', 'administrador');
        $operator = $this->account('operador', 'operador-sucursal');
        foreach ([[$operator, now()->addHour()], [$operator, now()->subHour()], [$reviewer, now()->addHour()]] as [$requester, $expiration]) {
            Autorizacion::create([
                'solicitante' => $requester->getKey(),
                'accion' => 'configuration.update',
                'documento' => 'configuracion:1',
                'motivo' => 'Cambio de prueba',
                'payload' => [],
                'huella' => hash('sha256', '[]'),
                'expira_en' => $expiration,
            ]);
        }

        $this->actingAs($reviewer)->get('/perfil')->assertOk()
            ->assertViewHas('approvals', 1)->assertSee('Por revisar')
            ->assertViewHas('shortcuts', fn (array $links) => array_column($links, 'codigo') === ['empleados', 'usuarios', 'roles']);
        DB::table('rol_capacidad')->where('id_rol', $reviewer->id_rol)->where('capacidad', 'configuration.approve')->delete();
        $this->get('/perfil')->assertOk()->assertViewHas('approvals', fn ($count) => $count === null)->assertDontSee('Por revisar');
    }

    public function test_profile_shows_only_own_activity_without_audit_details(): void
    {
        $this->seed();
        $owner = $this->account('propio');
        $other = $this->account('ajeno');
        $date = now()->startOfMinute();
        foreach (range(1, 9) as $number) {
            DB::table('auditoria_operacion')->insert([
                'id_usuario' => $owner->getKey(),
                'operacion' => $number === 1 ? 'usuario.cambiar_password' : 'sesion.iniciar',
                'referencia' => 'REFERENCIA-PRIVADA',
                'datos' => json_encode(['detalle' => 'CARGA-PRIVADA']),
                'request_id' => (string) Str::uuid(),
                'fecha' => $date->copy()->addSeconds($number),
            ]);
        }
        DB::table('auditoria_operacion')->insert([
            'id_usuario' => $other->getKey(), 'operacion' => 'empleado.baja',
            'referencia' => 'empleado:99', 'datos' => '{}', 'request_id' => (string) Str::uuid(), 'fecha' => now(),
        ]);

        $response = $this->actingAs($owner)->get('/perfil?id_usuario='.$other->getKey())
            ->assertOk()
            ->assertSee('Propio Piloto')->assertSee('Iniciaste sesión')->assertSee('Más antigua')
            ->assertDontSee('Registraste una baja laboral')->assertDontSee('REFERENCIA-PRIVADA')
            ->assertDontSee('CARGA-PRIVADA')->assertDontSee('Cambiaste tu contraseña');
        $cache = array_map('trim', explode(',', $response->headers->get('Cache-Control')));
        $this->assertContains('no-store', $cache);
        $this->assertContains('private', $cache);
        $this->get('/perfil?actividad=2')->assertOk()->assertSee('Cambiaste tu contraseña')
            ->assertSee('Más reciente')->assertDontSee('Registraste una baja laboral');
    }

    public function test_own_profile_photo_is_available_without_staff_access_and_is_not_selectable_by_id(): void
    {
        $this->seed();
        $disk = Storage::fake('employee_photos');
        $owner = $this->account('propio');
        $other = $this->account('ajeno');
        $filename = '3b9e01a0-382d-4312-90d9-b4eb4a38c730.png';
        $employee = $owner->datos->empleado()->create([
            'codigo_empleado' => 'PER-001', 'cargo' => 'Técnico',
            'estado_laboral' => 'activo', 'foto_path' => $filename,
        ]);
        $disk->put($filename, UploadedFile::fake()->image('foto.png', 80, 100)->getContent());
        $this->get('/perfil/foto')->assertRedirect('/login');
        $this->actingAs($other)->get('/perfil/foto?id='.$employee->id)->assertNotFound();

        $this->actingAs($owner)->withSession([
            'auth_version' => [$owner->auth_version, $owner->id_rol, $owner->rol->version_permisos],
            'sucursal_id' => $owner->id_sucursal_default,
        ])->get('/perfil')->assertOk()->assertSee('Foto de Propio Piloto')->assertSee('PER-001');
        $this->get('/perfil/foto')->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('empleados.photo', $employee))->assertForbidden();

        $owner->update(['must_change_password' => true]);
        $this->get('/perfil')->assertOk()->assertSee('Actualizar contraseña')->assertDontSee('Mi actividad')
            ->assertDontSee('Foto de Propio Piloto')->assertDontSee('PER-001');
        $this->get('/perfil/foto')->assertForbidden();
    }

    private function account(string $login, string $role = 'usuario'): UsuarioInterno
    {
        $branch = Sucursal::firstOrFail();
        $account = UsuarioInterno::crearConIdentidad([
            'nombre' => ucfirst($login), 'apellido' => 'Piloto', 'usuario' => $login,
            'email' => $login.'@example.test', 'password' => 'SoloPruebas234!',
            'id_rol' => Rol::where('codigo', $role)->value('idrol'),
            'id_sucursal_default' => $branch->id, 'must_change_password' => false,
        ]);
        $account->sucursales()->attach($branch->id, ['activo' => true]);

        return $account;
    }
}
