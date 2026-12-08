<?php

namespace Tests\Feature;

use App\Models\Institucion;
use App\Models\Modulo;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use App\Services\Auditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InstitucionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('institution_logos');
        $this->seed();
    }

    private function user(string $role = 'administrador', string $username = 'admin'): UsuarioInterno
    {
        $branch = Sucursal::firstOrFail();
        $user = UsuarioInterno::crearConIdentidad(['nombre' => ucfirst($username), 'apellido' => 'Prueba', 'usuario' => $username,
            'email' => $username.'@example.test', 'password' => 'PruebaSegura123!',
            'id_rol' => Rol::where('codigo', $role)->value('idrol'), 'must_change_password' => false,
            'id_sucursal_default' => $branch->id]);
        $user->sucursales()->attach($branch->id, ['activo' => true]);

        return $user;
    }

    private function values(array $override = []): array
    {
        return array_replace(['codigo' => 'NARA', 'nombre' => 'Institución Piloto', 'razon_social' => 'Organización piloto',
            'identificacion_tributaria' => '123456789', 'email' => 'institucion@example.test',
            'sigla' => 'IP', 'eslogan' => 'Una organización conectada', 'descripcion' => 'Descripción institucional.',
            'mision' => "Primera línea\nSegunda línea", 'vision' => 'Visión de la institución.',
            'sitio_web' => 'https://example.test', 'maps_url' => 'https://maps.example.test/sede',
            'telefono' => '+591 70000000', 'direccion' => 'Calle de prueba 123', 'horario_atencion' => 'Lun a vie 08:00 a 18:00',
            'version' => Institucion::firstOrFail()->version], $override);
    }

    private function save(array $override = [])
    {
        return $this->put(route('institucion.update', Institucion::firstOrFail()), $this->values($override));
    }

    public function test_institution_profile_and_editing_are_available_to_admin(): void
    {
        $this->actingAs($this->user());
        $this->get('/institucion')->assertOk()->assertSee('Editar institución')->assertSee('Por configurar');
        $this->get(route('institucion.edit', Institucion::first()))->assertOk()->assertSee('multipart/form-data', false)->assertSee('Logo institucional');
        $this->save(['codigo' => '  nara  '])->assertRedirect('/institucion');
        $this->assertDatabaseHas('institucion', ['codigo' => 'NARA', 'nombre' => 'Institución Piloto', 'version' => 2, 'sigla' => 'IP']);
        $this->get('/institucion')->assertOk()->assertSee('Primera línea')->assertSee('example.test')
            ->assertSee('href="https://example.test"', false)->assertSee('href="https://maps.example.test/sede"', false);
        $event = DB::table('auditoria_operacion')->where('operacion', 'institucion.actualizar')->first();
        $changes = json_decode($event->datos, true);
        $this->assertSame('NaraServices', $changes['antes']['nombre']);
        $this->assertSame('Institución Piloto', $changes['despues']['nombre']);
        $this->assertSame(auth()->id(), $event->id_usuario);
    }

    public function test_png_logo_is_stored_with_an_opaque_name_and_served_to_authenticated_users(): void
    {
        $this->actingAs($this->user());
        $this->save(['logo' => UploadedFile::fake()->image('mi-logo.png', 96, 96)])->assertRedirect('/institucion');
        $record = Institucion::firstOrFail();
        $this->assertMatchesRegularExpression('/^[a-f0-9-]{36}\.png$/', $record->logo_path);
        Storage::disk('institution_logos')->assertExists($record->logo_path);
        $this->get('/institucion/logo')->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/dashboard')->assertOk()->assertSee('Logo de Institución Piloto');
        $this->assertCount(1, Storage::disk('institution_logos')->allFiles());
    }

    public function test_saving_without_new_file_keeps_the_current_logo(): void
    {
        $this->actingAs($this->user());
        $this->save(['logo' => UploadedFile::fake()->image('logo.png', 96, 96)]);
        $old = Institucion::first()->logo_path;
        $this->save(['nombre' => 'Nombre actualizado'])->assertRedirect('/institucion');
        $this->assertSame($old, Institucion::first()->logo_path);
        Storage::disk('institution_logos')->assertExists($old);
        $this->assertCount(1, Storage::disk('institution_logos')->allFiles());
    }

    public function test_reencoding_keeps_only_the_image_bytes(): void
    {
        $this->actingAs($this->user());
        $image = UploadedFile::fake()->image('logo.png', 96, 96);
        file_put_contents($image->getRealPath(), 'CONTENIDO_ADJUNTO_A_LA_IMAGEN', FILE_APPEND);
        $this->save(['logo' => $image])->assertRedirect('/institucion');
        $stored = Storage::disk('institution_logos')->get(Institucion::first()->logo_path);
        $this->assertStringNotContainsString('CONTENIDO_ADJUNTO_A_LA_IMAGEN', $stored);
        $this->assertNotFalse(getimagesizefromstring($stored));
    }

    public function test_repeating_seeders_does_not_duplicate_an_institution_with_an_edited_code(): void
    {
        $this->actingAs($this->user());
        $this->save(['codigo' => 'PILOTO', 'logo' => UploadedFile::fake()->image('logo.png', 96, 96)])->assertRedirect('/institucion');
        $before = Institucion::first()->toArray();
        $this->seed();
        $this->assertDatabaseCount('institucion', 1);
        $this->assertSame($before, Institucion::first()->toArray());
        Storage::disk('institution_logos')->assertExists($before['logo_path']);
    }

    public function test_replacing_and_removing_logo_delete_only_the_previous_file_after_commit(): void
    {
        $this->actingAs($this->user());
        $this->save(['logo' => UploadedFile::fake()->image('primero.png', 96, 96)]);
        $first = Institucion::first()->logo_path;
        $this->save(['logo' => UploadedFile::fake()->image('segundo.jpg', 128, 128)])->assertRedirect('/institucion');
        $second = Institucion::first()->logo_path;
        $this->assertNotSame($first, $second);
        Storage::disk('institution_logos')->assertMissing($first)->assertExists($second);
        $this->get('/institucion/logo')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->save(['eliminar_logo' => 1])->assertRedirect('/institucion');
        $this->assertNull(Institucion::first()->logo_path);
        Storage::disk('institution_logos')->assertMissing($second);
        $this->get('/institucion/logo')->assertNotFound();
        $this->assertCount(0, Storage::disk('institution_logos')->allFiles());
    }

    public function test_invalid_files_sizes_and_dimensions_do_not_change_records_or_audit(): void
    {
        $this->actingAs($this->user());
        $files = [UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
            UploadedFile::fake()->createWithContent('archivo.png', '<?php echo "invalido";'),
            UploadedFile::fake()->image('grande.png', 96, 96)->size(2049),
            UploadedFile::fake()->image('pequeno.png', 16, 16),
            UploadedFile::fake()->image('ancho.png', 2001, 40)];
        foreach ($files as $file) {
            $this->save(['logo' => $file])->assertSessionHasErrors('logo');
        }
        $this->assertDatabaseHas('institucion', ['nombre' => 'NaraServices', 'version' => 1, 'logo_path' => null]);
        $this->assertDatabaseCount('auditoria_operacion', 0);
        $this->assertCount(0, Storage::disk('institution_logos')->allFiles());
    }

    public function test_image_disguised_with_php_extension_is_rejected(): void
    {
        $this->actingAs($this->user());
        $image = UploadedFile::fake()->image('real.png', 96, 96);
        $disguised = new UploadedFile($image->getRealPath(), 'logo.php', 'image/png', null, true);
        $this->save(['logo' => $disguised])->assertSessionHasErrors('logo');
        $this->assertNull(Institucion::first()->logo_path);
    }

    public function test_invalid_institution_fields_preserve_the_previous_data_and_logo(): void
    {
        $this->actingAs($this->user());
        $this->save(['logo' => UploadedFile::fake()->image('logo.png', 96, 96)]);
        $record = Institucion::first();
        foreach (['nombre' => '', 'email' => 'sin-correo', 'sitio_web' => 'javascript:alert(1)', 'maps_url' => 'ftp://example.test', 'codigo' => 'codigo con espacios', 'mision' => str_repeat('x', 3001)] as $field => $invalid) {
            $this->save([$field => $invalid])->assertSessionHasErrors($field);
        }
        $this->assertSame($record->toArray(), Institucion::first()->toArray());
        Storage::disk('institution_logos')->assertExists($record->logo_path);
        $this->assertDatabaseCount('auditoria_operacion', 1);
    }

    public function test_read_only_role_can_consult_but_cannot_edit_or_upload(): void
    {
        $role = Rol::create(['codigo' => 'consulta', 'nombrerol' => 'Consulta institucional']);
        $module = Modulo::where('codigo', 'institucion')->firstOrFail();
        DB::table('permisos')->insert(['rolid' => $role->getKey(), 'moduloid' => $module->getKey(), 'r' => 1]);
        DB::table('rol_capacidad')->insert(['id_rol' => $role->getKey(), 'capacidad' => 'organization', 'alcance' => 'global']);
        $this->actingAs($this->user('consulta', 'lector'));
        $this->get('/institucion')->assertOk()->assertDontSee('Editar institución');
        $this->get(route('institucion.edit', Institucion::first()))->assertForbidden();
        $this->save(['logo' => UploadedFile::fake()->image('logo.png', 96, 96)])->assertForbidden();
        $this->assertDatabaseCount('auditoria_operacion', 0);
        $this->assertCount(0, Storage::disk('institution_logos')->allFiles());
    }

    public function test_guest_and_branch_operator_cannot_change_institution(): void
    {
        $this->save()->assertRedirect('/login');
        $this->get('/institucion/logo')->assertRedirect('/login');
        $this->actingAs($this->user('operador-sucursal'));
        $this->get('/institucion')->assertForbidden();
        $this->save()->assertForbidden();
        $this->assertDatabaseCount('auditoria_operacion', 0);
    }

    public function test_logo_preview_does_not_let_a_database_path_read_arbitrary_files(): void
    {
        Institucion::first()->update(['logo_path' => '../../.env']);
        $this->actingAs($this->user())->get('/institucion/logo')->assertNotFound();
        $this->get('/institucion')->assertOk()->assertDontSee('../../.env');
    }

    public function test_simultaneous_upload_and_removal_are_rejected(): void
    {
        $this->actingAs($this->user());
        $this->save(['logo' => UploadedFile::fake()->image('logo.png', 96, 96), 'eliminar_logo' => 1])->assertSessionHasErrors('logo');
        $this->assertCount(0, Storage::disk('institution_logos')->allFiles());
    }

    public function test_stale_form_cannot_overwrite_data_and_does_not_leave_an_uploaded_file(): void
    {
        $this->actingAs($this->user());
        $this->save(['nombre' => 'Cambio de otra persona'])->assertRedirect('/institucion');
        $this->save(['version' => 1, 'logo' => UploadedFile::fake()->image('obsoleto.png', 96, 96)])->assertSessionHasErrors('version');
        $this->assertDatabaseHas('institucion', ['nombre' => 'Cambio de otra persona', 'version' => 2, 'logo_path' => null]);
        $this->assertCount(0, Storage::disk('institution_logos')->allFiles());
        $this->assertDatabaseCount('auditoria_operacion', 1);
    }

    public function test_audit_failure_rolls_back_data_and_removes_only_the_new_upload(): void
    {
        $this->actingAs($this->user());
        $this->save(['logo' => UploadedFile::fake()->image('actual.png', 96, 96)]);
        $before = Institucion::first()->toArray();
        $this->mock(Auditoria::class)->shouldReceive('registrar')->once()->andThrow(new \RuntimeException('Auditoría no disponible'));
        $this->withoutExceptionHandling();
        try {
            $this->save(['nombre' => 'Cambio que debe revertirse', 'logo' => UploadedFile::fake()->image('nuevo.png', 96, 96)]);
            $this->fail('Debió fallar el registro de auditoría.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Auditoría no disponible', $exception->getMessage());
        }
        $this->assertSame($before, Institucion::first()->toArray());
        Storage::disk('institution_logos')->assertExists($before['logo_path']);
        $this->assertCount(1, Storage::disk('institution_logos')->allFiles());
    }

    public function test_unvalidated_attributes_cannot_change_state_or_logo_path(): void
    {
        $this->actingAs($this->user());
        $this->save(['status' => 0, 'logo_path' => '../../.env', 'id_institucion' => 999])->assertRedirect('/institucion');
        $this->assertDatabaseHas('institucion', ['id_institucion' => 1, 'status' => 1, 'logo_path' => null]);
        $this->assertDatabaseCount('institucion', 1);
    }

    public function test_institutional_text_is_escaped_when_rendered(): void
    {
        $this->actingAs($this->user());
        $this->save(['descripcion' => '<script>alert("prueba")</script>'])->assertRedirect('/institucion');
        Institucion::firstOrFail()->update(['sitio_web' => 'javascript:alert(1)', 'maps_url' => 'data:text/html,<script>alert(1)</script>']);
        $this->get('/institucion')->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert("prueba")</script>', false)
            ->assertDontSee('href="javascript:', false)->assertDontSee('href="data:', false);
    }

    public function test_administration_does_not_create_or_edit_a_second_institution(): void
    {
        $this->actingAs($this->user());
        $second = Institucion::create(['codigo' => 'OTRA', 'nombre' => 'Otra institución']);
        $this->get(route('institucion.edit', $second))->assertNotFound();
        $this->put(route('institucion.update', $second), $this->values())->assertForbidden();
        $this->post('/institucion', $this->values())->assertStatus(405);
    }

    public function test_institutional_contacts_are_saved_validated_and_audited(): void
    {
        $this->actingAs($this->user());
        $contact = ['tipo' => 'Administración', 'nombre' => 'Contacto institucional', 'email' => 'contacto@example.test', 'telefono' => '70000001', 'direccion' => '', 'observaciones' => '', 'activo' => 1];
        $this->post('/contactos', $contact)->assertRedirect('/contactos');
        $this->assertDatabaseHas('institucion_contacto', ['nombre' => 'Contacto institucional', 'id_institucion' => 1]);
        $this->post('/contactos', array_replace($contact, ['email' => 'incorrecto']))->assertSessionHasErrors('email');
        $this->assertDatabaseCount('institucion_contacto', 1);
        $this->assertDatabaseHas('auditoria_operacion', ['operacion' => 'contactos.crear']);
    }
}
