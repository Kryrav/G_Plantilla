<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MensajesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $role = 'administrador'): UsuarioInterno
    {
        $branch = Sucursal::firstOrFail();
        $user = UsuarioInterno::crearConIdentidad(['nombre' => 'Prueba', 'apellido' => 'Mensajes', 'usuario' => 'prueba', 'email' => 'prueba@example.test',
            'password' => 'PruebaSegura123!', 'id_rol' => Rol::where('codigo', $role)->value('idrol'),
            'id_sucursal_default' => $branch->id, 'must_change_password' => false]);
        $user->sucursales()->attach($branch->id, ['activo' => true]);

        return $user;
    }

    public function test_success_message_has_toast_metadata_and_readable_fallback(): void
    {
        $this->actingAs($this->user())->withSession(['status' => 'Cambios guardados correctamente.', 'status_type' => 'success'])
            ->get('/dashboard')->assertOk()->assertSee('data-app-notification', false)->assertSee('data-type="success"', false)->assertSee('Cambios guardados correctamente.');
    }

    public function test_required_password_change_is_persistent_warning(): void
    {
        $user = $this->user();
        $user->update(['must_change_password' => true]);
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/perfil')->assertSessionHas('status_type', 'warning');
        $this->get('/perfil')->assertOk()->assertSee('Debes cambiar tu contraseña')->assertDontSee('data-app-notification', false);
    }

    public function test_unknown_messages_and_validation_errors_remain_visible(): void
    {
        $this->actingAs($this->user())->withSession(['status' => 'Recarga antes de continuar.'])->get('/dashboard')
            ->assertOk()->assertSee('Recarga antes de continuar.')->assertDontSee('data-app-notification', false);
        $this->withCookie(config('session.cookie'), session()->getId())->from('/contactos/nuevo')
            ->post('/contactos', ['tipo' => 'Prueba', 'nombre' => '', 'activo' => 1])->assertSessionHasErrors('nombre');
        $this->get('/contactos/nuevo')->assertOk()->assertSee('Revisa los datos ingresados.')->assertSee('role="alert"', false);
    }

    public function test_message_attributes_escape_html_and_authentication_statuses_are_translated(): void
    {
        $this->actingAs($this->user())->withSession(['status' => '<img src=x onerror=alert(1)>', 'status_type' => 'success'])->get('/dashboard')
            ->assertOk()->assertSee('&lt;img', false)->assertDontSee('<img src=x onerror=alert(1)>', false);
        $this->withSession(['status' => 'two-factor-authentication-enabled', 'status_type' => null])->get('/perfil')
            ->assertOk()->assertSee('Escanea el código y confirma')->assertDontSee('data-app-notification', false);
    }

    public function test_denied_page_preserves_http_status_and_contains_a_safe_modal_message(): void
    {
        $this->actingAs($this->user('operador-sucursal'))->get('/institucion')->assertForbidden()
            ->assertSee('Acceso restringido')->assertSee('data-mode="modal"', false)->assertSee('Tu cuenta no tiene permiso');
    }

    public function test_protected_parameter_request_is_information_and_not_execution_success(): void
    {
        $this->actingAs($this->user())->post('/parametros', ['clave' => 'seguridad.sesion_minutos', 'valor' => '45', 'motivo' => 'Prueba de aviso informativo'])
            ->assertRedirect()->assertSessionHas('status_type', 'info');
        $this->assertDatabaseHas('configuracion', ['clave' => 'seguridad.sesion_minutos', 'valor' => '120']);
    }

    public function test_revoking_another_session_keeps_current_access_and_marks_success(): void
    {
        $user = $this->user();
        DB::table('sessions')->insert(['id' => 'sesion-externa-prueba', 'user_id' => $user->getKey(), 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($user)->delete('/sesiones/sesion-externa-prueba')->assertRedirect()->assertSessionHas('status_type', 'success');
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-externa-prueba']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_revoking_own_session_logs_out_instead_of_recreating_access(): void
    {
        $user = $this->user();
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $id = session()->getId();
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->getKey(), 'payload' => '', 'last_activity' => time()]);
        $this->withCookie(config('session.cookie'), $id)->delete('/sesiones/'.$id)->assertRedirect('/login')->assertSessionHas('status_type', 'success');
        $this->assertDatabaseMissing('sessions', ['id' => $id]);
        $this->assertGuest();
    }
}
