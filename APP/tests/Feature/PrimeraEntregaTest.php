<?php

namespace Tests\Feature;

use App\Livewire\SelectorSucursal;
use App\Models\Autorizacion;
use App\Models\MenuItem;
use App\Models\Parametro;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use App\Services\Auditoria;
use App\Services\Parametros;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class PrimeraEntregaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $role = 'administrador', string $name = 'admin', ?int $branch = null): UsuarioInterno
    {
        $branch ??= Sucursal::where('codigo', 'CENTRAL')->value('id');
        $user = UsuarioInterno::crearConIdentidad(['nombre' => ucfirst($name), 'apellido' => 'Prueba', 'usuario' => $name, 'email' => $name.'@example.test', 'password' => 'PruebaSegura123!', 'id_rol' => Rol::where('codigo', $role)->value('idrol'), 'id_sucursal_default' => $branch, 'must_change_password' => false]);
        $user->sucursales()->attach($branch, ['activo' => true]);

        return $user;
    }

    public function test_public_page_login_and_private_redirect(): void
    {
        $this->get('/')->assertOk()->assertSee('Tu organización');
        $this->get('/login')->assertOk()->assertSee('Inicia sesión');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
    }

    public function test_login_and_failed_attempts_are_recorded_without_passwords(): void
    {
        $user = $this->user();
        $this->post('/login', ['usuario' => 'admin', 'password' => 'incorrecta'])->assertSessionHasErrors();
        $this->assertDatabaseHas('login_intentos', ['usuario' => 'admin', 'exitoso' => false]);
        $this->post('/login', ['usuario' => 'admin', 'password' => 'PruebaSegura123!'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('login_intentos', ['usuario' => 'admin', 'exitoso' => true]);
        $this->assertStringNotContainsString('PruebaSegura', DB::table('auditoria_operacion')->pluck('datos')->implode(' '));
    }

    public function test_inactive_and_pending_accounts_cannot_login(): void
    {
        $user = $this->user();
        foreach ([0, 2] as $status) {
            $user->update(['status' => $status]);
            $this->post('/login', ['usuario' => 'admin', 'password' => 'PruebaSegura123!'])->assertSessionHasErrors();
            $this->assertGuest();
        }
    }

    public function test_rate_limiting_blocks_repeated_login_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['usuario' => 'inexistente', 'password' => 'incorrecta']);
        }
        $this->post('/login', ['usuario' => 'inexistente', 'password' => 'incorrecta'])->assertStatus(429);
    }

    public function test_admin_can_open_every_menu_page_and_forms(): void
    {
        $this->actingAs($this->user());
        $dashboard = $this->get('/dashboard')->assertOk();
        foreach (config('plantilla.modules') as $module => $definition) {
            $navOption = 'data-nav-option="'.$module.'"';
            if ($definition['navegacion'] ?? true) {
                $dashboard->assertSee($navOption, false);
            } else {
                $dashboard->assertDontSee($navOption, false);
            }

            $this->get(route($module.'.index'))->assertOk();
        }
        foreach (['sucursales', 'terminales', 'contactos', 'usuarios', 'roles'] as $module) {
            $this->get(route($module.'.create'))->assertOk();
        }
        $this->get(route('sucursales.edit', Sucursal::first()->id))->assertOk();
        $this->get('/perfil')->assertOk();
    }

    public function test_branch_operator_cannot_access_security_or_other_branches(): void
    {
        $user = $this->user('operador-sucursal');
        $this->actingAs($user)->get('/sucursales')->assertOk()->assertSee('Casa matriz')->assertDontSee('Sucursal Norte');
        $this->get('/usuarios')->assertForbidden();
        $this->get('/auditoria')->assertForbidden();
        $this->get('/sucursales/'.Sucursal::where('codigo', 'NORTE')->value('id').'/editar')->assertForbidden();
        $this->post('/contexto/sucursal', ['sucursal_id' => Sucursal::where('codigo', 'NORTE')->value('id')])->assertForbidden();
    }

    public function test_livewire_selector_rejects_unassigned_branch(): void
    {
        $this->actingAs($this->user('operador-sucursal'));
        Livewire::test(SelectorSucursal::class)->set('sucursal', (string) Sucursal::where('codigo', 'NORTE')->value('id'))->assertForbidden();
    }

    public function test_permission_version_change_revokes_existing_session(): void
    {
        $user = $this->user();
        $this->actingAs($user)->withSession(['auth_version' => [$user->auth_version, $user->id_rol, $user->rol->version_permisos]]);
        $user->rol->increment('version_permisos');
        $user->unsetRelation('rol');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_initial_password_must_change_before_dashboard(): void
    {
        $user = $this->user();
        $user->update(['must_change_password' => true]);
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/perfil');
        $this->post('/perfil/password', ['current_password' => 'PruebaSegura123!', 'password' => 'NuevaClaveSegura987!', 'password_confirmation' => 'NuevaClaveSegura987!'])->assertRedirect('/dashboard');
        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('NuevaClaveSegura987!', $user->fresh()->password));
    }

    public function test_branch_creation_and_edit_are_persisted_and_audited(): void
    {
        $this->actingAs($this->user());
        $data = ['codigo' => 'SUR', 'nombre' => 'Sucursal Sur', 'direccion' => 'Prueba', 'telefono' => '', 'zona_horaria' => 'America/La_Paz', 'activo' => 1];
        $this->post('/sucursales', $data)->assertRedirect('/sucursales');
        $branch = Sucursal::where('codigo', 'SUR')->firstOrFail();
        $this->assertDatabaseHas('auditoria_operacion', ['operacion' => 'sucursales.crear', 'id_sucursal' => $branch->id]);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->post('/login', ['usuario' => 'admin', 'password' => 'PruebaSegura123!'])->assertRedirect('/dashboard');
        $this->put('/sucursales/'.$branch->id, array_replace($data, ['nombre' => 'Sucursal Sur editada']))->assertRedirect('/sucursales');
        $this->assertDatabaseHas('sucursal', ['id' => $branch->id, 'nombre' => 'Sucursal Sur editada']);
    }

    public function test_scoped_parameter_preserves_false_and_blocks_protected_override(): void
    {
        $user = $this->user('operador-sucursal');
        $this->actingAs($user)->withSession(['sucursal_id' => $user->id_sucursal_default]);
        $this->post('/parametros', ['clave' => 'interfaz.mostrar_contacto', 'valor' => 'false', 'id_sucursal' => $user->id_sucursal_default])->assertRedirect();
        $this->assertFalse(app(Parametros::class)->valor('interfaz.mostrar_contacto', $user->id_sucursal_default));
        $this->assertTrue(app(Parametros::class)->valor('interfaz.mostrar_contacto'));
        $this->post('/parametros', ['clave' => 'seguridad.sesion_minutos', 'valor' => '30', 'id_sucursal' => $user->id_sucursal_default])->assertStatus(422);
        $this->post('/parametros', ['clave' => 'interfaz.nombre_corto', 'valor' => 'Otra sucursal', 'id_sucursal' => Sucursal::where('codigo', 'NORTE')->value('id')])->assertForbidden();
    }

    public function test_protected_parameter_requires_another_person_and_executes_once(): void
    {
        $first = $this->user();
        $second = $this->user('administrador', 'revisor');
        $this->actingAs($first)->post('/parametros', ['clave' => 'seguridad.sesion_minutos', 'valor' => '45', 'motivo' => 'Cambio administrativo de prueba'])->assertRedirect();
        $approval = Autorizacion::firstOrFail();
        $this->assertSame(120, app(Parametros::class)->valor('seguridad.sesion_minutos'));
        $this->post('/autorizaciones/'.$approval->id, ['decision' => 'aprobar'])->assertForbidden();
        $this->actingAs($second)->post('/autorizaciones/'.$approval->id, ['decision' => 'aprobar'])->assertRedirect();
        $this->assertSame(45, app(Parametros::class)->valor('seguridad.sesion_minutos'));
        $this->post('/autorizaciones/'.$approval->id, ['decision' => 'aprobar'])->assertRedirect();
        $this->assertDatabaseCount('operacion_idempotente', 1);
        $this->assertDatabaseCount('auditoria_operacion', 2);
    }

    public function test_stale_approval_does_not_overwrite_a_newer_parameter(): void
    {
        $first = $this->user();
        $second = $this->user('administrador', 'revisor');
        $this->actingAs($first)->post('/parametros', ['clave' => 'seguridad.sesion_minutos', 'valor' => '45', 'motivo' => 'Cambio administrativo de prueba']);
        Parametro::where('clave', 'seguridad.sesion_minutos')->increment('version');
        $this->actingAs($second)->post('/autorizaciones/'.Autorizacion::first()->id, ['decision' => 'aprobar'])->assertStatus(422);
        $this->assertSame(120, app(Parametros::class)->valor('seguridad.sesion_minutos'));
    }

    public function test_menu_configuration_cannot_form_a_cycle(): void
    {
        $this->actingAs($this->user());
        $group = MenuItem::where('titulo', 'Seguridad')->firstOrFail();
        $child = MenuItem::where('parent_id', $group->getKey())->firstOrFail();
        $this->post('/menu/'.$group->getKey(), ['titulo' => 'Seguridad', 'orden' => 40, 'visible' => 1, 'parent_id' => $child->getKey()])->assertStatus(422);
    }

    public function test_removing_menu_visibility_does_not_grant_access(): void
    {
        $this->actingAs($this->user('usuario'))->get('/dashboard')->assertOk()->assertDontSee('Roles y permisos');
        $this->get('/roles')->assertForbidden();
    }

    public function test_menu_keeps_authorized_items_moved_to_root_and_respects_visibility(): void
    {
        $admin = $this->user();
        $operator = $this->user('operador-sucursal', 'operador');
        $item = MenuItem::where('ruta_nombre', 'roles.index')->firstOrFail();
        $this->actingAs($admin)->post('/menu/'.$item->getKey(), [
            'titulo' => $item->titulo, 'orden' => $item->orden, 'visible' => true, 'parent_id' => null,
        ])->assertRedirect();
        $this->get('/dashboard')->assertOk()->assertSee('Accesos directos')->assertSee('data-nav-option="roles"', false);

        $this->post('/logout')->assertRedirect();
        $this->actingAs($operator)->get('/dashboard')->assertOk()->assertDontSee('data-nav-option="roles"', false);
        $this->get('/roles')->assertForbidden();
        $this->post('/logout')->assertRedirect();

        $item->update(['visible' => false]);
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertDontSee('data-nav-option="roles"', false);
        $this->get('/roles')->assertOk();
    }

    public function test_admin_cannot_edit_their_own_role(): void
    {
        $user = $this->user();
        $this->actingAs($user)->put('/roles/'.$user->id_rol, ['codigo' => 'administrador'])->assertForbidden();
    }

    public function test_audit_filters_and_recorded_changes(): void
    {
        $this->actingAs($this->user());
        app(Auditoria::class)->registrar('prueba.uno', 'institucion:1', ['password' => 'secreto', 'antes' => ['token' => 'privado', 'nombre' => 'Anterior']]);
        $this->get('/auditoria?operacion=prueba.uno')->assertOk()->assertSee('prueba.uno')->assertDontSee('secreto')->assertDontSee('privado');
        $this->get('/auditoria?operacion=otra')->assertOk()->assertDontSee('prueba.uno');
    }

    public function test_password_reset_uses_persona_and_invalidates_old_credentials(): void
    {
        Notification::fake();
        $user = $this->user();
        $token = Password::createToken($user);
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'ClaveRecuperada321!', 'password_confirmation' => 'ClaveRecuperada321!'])->assertRedirect('/login');
        $this->assertTrue(Hash::check('ClaveRecuperada321!', $user->fresh()->password));
        $this->assertSame(2, $user->fresh()->auth_version);
    }

    public function test_second_factor_enrollment_and_confirmation(): void
    {
        $user = $this->user();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
        $this->post('/user/two-factor-authentication')->assertRedirect();
        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret));
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $code])->assertRedirect();
        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);
        $user->refresh();
        $recoveryCode = $user->recoveryCodes()[0];
        $this->withSession(['auth.password_confirmed_at' => 0])->get('/perfil')->assertOk()->assertDontSee($recoveryCode);
        $this->get('/perfil/confirmar')->assertRedirect('/user/confirm-password');
        $this->withSession(['auth.password_confirmed_at' => time()])->get('/perfil')->assertOk()->assertSee($recoveryCode);
    }
}
