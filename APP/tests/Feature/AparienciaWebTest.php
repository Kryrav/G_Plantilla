<?php

namespace Tests\Feature;

use App\Models\Institucion;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AparienciaWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_and_publication_use_independent_settings_and_reject_a_stale_version(): void
    {
        $this->seed();
        $this->actingAs($this->cuenta('administrador'));
        $this->get('/sitio-web/apariencia/vista-previa?tema=ferreteria&formato=catalogo-tecnico&categoria=Equipamiento')
            ->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertSee('data-tema="ferreteria"', false)->assertSee('Juego de herramientas')
            ->assertDontSee('Estación de trabajo');
        $this->get('/')->assertOk()->assertSee('data-tema="institucional"', false);
        $this->assertDatabaseMissing('configuracion', ['clave' => 'sitio_web.apariencia']);

        $seleccion = ['tema' => 'abarrotes', 'formato' => 'institucional', 'mostrar_muestra_publica' => 1,
            'mostrar_contacto' => 0, 'version' => 0];
        $this->put('/sitio-web/apariencia', array_replace($seleccion, ['formato' => 'catalogo-visual']))
            ->assertSessionHasErrors('formato');
        $this->put('/sitio-web/apariencia', $seleccion)->assertRedirect('/sitio-web/apariencia');
        $this->assertDatabaseHas('auditoria_operacion', ['operacion' => 'sitio_web.publicar_apariencia']);
        $this->put('/sitio-web/apariencia', array_replace($seleccion, ['tema' => 'hotel']))->assertSessionHasErrors('version');
        $this->get('/')->assertOk()->assertSee('data-tema="abarrotes"', false)->assertSee('Contenido de referencia');
        $this->get('/parametros')->assertOk()->assertDontSee('sitio_web.apariencia');
    }

    public function test_branch_operator_cannot_preview_or_publish_the_institutional_site(): void
    {
        $this->seed();
        $this->actingAs($this->cuenta('operador-sucursal'));

        $this->get('/sitio-web/apariencia')->assertForbidden();
        $this->get('/sitio-web/apariencia/vista-previa?tema=hotel&formato=institucional')->assertForbidden();
        $this->post('/sitio-web/apariencia/vista-previa', ['tema' => 'hotel', 'formato' => 'institucional'])->assertForbidden();
        $this->put('/sitio-web/apariencia', ['tema' => 'hotel'])->assertForbidden();
        $this->assertDatabaseMissing('configuracion', ['clave' => 'sitio_web.apariencia']);
    }

    public function test_cover_edits_can_be_previewed_published_and_cleared(): void
    {
        $this->seed();
        Institucion::firstOrFail()->update([
            'eslogan' => 'Eslogan de la institución', 'descripcion' => 'Descripción institucional',
            'mision' => 'Misión institucional de prueba',
        ]);
        $this->actingAs($this->cuenta('administrador'));
        $basicos = ['tema' => 'hotel', 'formato' => 'institucional', 'mostrar_muestra_publica' => 0, 'mostrar_contacto' => 0];
        $portada = ['titulo_portada' => 'Portal <personalizado>', 'descripcion_portada' => 'Descripción de portada',
            'imagen_portada' => 'ferreteria', 'mostrar_mision_vision' => 0];

        $this->post('/sitio-web/apariencia/vista-previa', $basicos + $portada)
            ->assertOk()->assertSee('Portal <personalizado>')->assertDontSee('Portal <personalizado>', false)
            ->assertSee('ferreteria-portada.webp')->assertDontSee('Misión institucional de prueba');
        $this->get('/')->assertOk()->assertDontSee('Descripción de portada');
        $this->assertDatabaseMissing('configuracion', ['clave' => 'sitio_web.apariencia']);

        $this->put('/sitio-web/apariencia', $basicos + ['imagen_portada' => '../archivo', 'version' => 0])
            ->assertSessionHasErrors('imagen_portada');
        $this->put('/sitio-web/apariencia', $basicos + $portada + ['version' => 0])->assertRedirect('/sitio-web/apariencia');
        $this->put('/sitio-web/apariencia', $basicos + ['version' => 1])->assertRedirect('/sitio-web/apariencia');
        $this->get('/')->assertOk()->assertSee('Portal <personalizado>')->assertSee('Descripción de portada')
            ->assertSee('ferreteria-portada.webp')->assertDontSee('Misión institucional de prueba');

        $this->put('/sitio-web/apariencia', $basicos + [
            'titulo_portada' => '', 'descripcion_portada' => '', 'imagen_portada' => '',
            'mostrar_mision_vision' => 1, 'version' => 2,
        ])->assertRedirect('/sitio-web/apariencia');
        $this->get('/')->assertOk()->assertSee('Eslogan de la institución')->assertSee('Descripción institucional')
            ->assertSee('hotel-portada.webp')->assertSee('Misión institucional de prueba');
    }

    public function test_public_portal_uses_a_local_fallback_during_database_failure_and_recovers(): void
    {
        $this->seed();
        $conexion = config('database.default');
        config([
            'session.driver' => 'database',
            'database.connections.sitio_sin_base' => [
                'driver' => 'sqlite', 'database' => database_path('archivo-inexistente-sitio-web.sqlite'),
            ],
            'database.default' => 'sitio_sin_base',
        ]);
        try {
            $this->withCookie(config('session.cookie'), 'sesion-inaccesible')->get('/')
                ->assertStatus(503)->assertHeader('Cache-Control', 'no-store, private')
                ->assertSee('El sitio no está disponible temporalmente')
                ->assertSee('sitio-web/referencia/academia-portada.webp')
                ->assertDontSee('Ingresar al sistema')
                ->assertDontSee('archivo-inexistente-sitio-web.sqlite');
        } finally {
            config(['database.default' => $conexion]);
        }

        $this->assertFileExists(public_path('sitio-web/referencia/academia-portada.webp'));
        $this->get('/')->assertOk()->assertSee(Institucion::firstOrFail()->nombre);
    }

    private function cuenta(string $codigoRol): UsuarioInterno
    {
        $sucursal = Sucursal::firstOrFail();
        $user = UsuarioInterno::crearConIdentidad([
            'nombre' => 'Usuario', 'apellido' => 'Prueba', 'usuario' => 'apariencia',
            'email' => 'apariencia@example.test', 'password' => 'ContrasenaDePrueba42!',
            'id_rol' => Rol::where('codigo', $codigoRol)->firstOrFail()->getKey(),
            'id_sucursal_default' => $sucursal->getKey(), 'must_change_password' => false,
        ]);
        $user->sucursales()->attach($sucursal->getKey(), ['activo' => true]);

        return $user;
    }
}
