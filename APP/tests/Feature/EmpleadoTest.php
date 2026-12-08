<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Modulo;
use App\Models\PersonaDatos;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmpleadoTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $name, string $role): UsuarioInterno
    {
        $branch = Sucursal::firstOrFail();
        $user = UsuarioInterno::crearConIdentidad([
            'nombre' => ucfirst($name), 'apellido' => 'Prueba', 'usuario' => $name, 'email' => $name.'@example.test',
            'password' => 'EjemploSeguro123!', 'id_rol' => Rol::where('codigo', $role)->value('idrol'),
            'id_sucursal_default' => $branch->id, 'must_change_password' => false,
        ]);
        $user->sucursales()->attach($branch->id, ['activo' => true]);

        return $user;
    }

    public function test_employee_closure_revokes_account_and_reentry_preserves_inactive_status(): void
    {
        $this->seed();
        $admin = $this->account('admin', 'administrador');
        $worker = $this->account('trabajador', 'usuario');
        $employee = $worker->datos->empleado()->create([
            'codigo_empleado' => 'E-1', 'cargo' => 'Cajero', 'id_sucursal_laboral' => $worker->id_sucursal_default,
            'fecha_ingreso' => today()->subMonth(), 'estado_laboral' => 'activo',
        ]);
        DB::table('sessions')->insert(['id' => 'sesion-personal-prueba', 'user_id' => $worker->getKey(), 'payload' => '', 'last_activity' => time()]);
        $identity = $worker->id_persona_datos;
        $this->actingAs($admin)->post(route('empleados.close', $employee), [
            'fecha_baja' => today()->toDateString(), 'motivo_baja' => 'Fin del vínculo',
        ])->assertRedirect()->assertSessionHas('status_type', 'success');

        $this->assertDatabaseHas('empleado', ['id' => $employee->id, 'estado_laboral' => 'baja', 'id_persona_datos' => $identity]);
        $this->assertDatabaseHas('usuario_interno', ['id_persona' => $worker->getKey(), 'status' => 0, 'auth_version' => 2, 'id_persona_datos' => $identity]);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-personal-prueba']);
        $this->assertDatabaseHas('auditoria_operacion', ['operacion' => 'empleado.baja', 'referencia' => 'empleado:'.$employee->id]);

        $this->post(route('empleados.reopen', $employee))->assertRedirect();
        $this->assertDatabaseHas('empleado', ['id' => $employee->id, 'estado_laboral' => 'activo']);
        $this->assertDatabaseHas('usuario_interno', ['id_persona' => $worker->getKey(), 'status' => 0]);
    }

    public function test_employee_actions_respect_permissions_and_protect_the_current_administrator(): void
    {
        $this->seed();
        $admin = $this->account('admin', 'administrador');
        $operator = $this->account('operador', 'operador-sucursal');
        $employee = Empleado::create([
            'id_persona_datos' => $admin->id_persona_datos, 'codigo_empleado' => 'E-2', 'cargo' => 'Administración',
            'id_sucursal_laboral' => $admin->id_sucursal_default, 'fecha_ingreso' => today()->subMonth(), 'estado_laboral' => 'activo',
        ]);
        $closure = ['fecha_baja' => today()->toDateString(), 'motivo_baja' => 'Prueba'];
        $this->actingAs($operator)->get('/empleados')->assertForbidden();
        $this->post(route('empleados.close', $employee), $closure)->assertForbidden();
        $this->actingAs($admin)->withSession([
            'auth_version' => [$admin->auth_version, $admin->id_rol, $admin->rol->version_permisos],
            'sucursal_id' => $admin->id_sucursal_default,
        ])->post(route('empleados.close', $employee), $closure)->assertForbidden();
        $this->assertDatabaseHas('empleado', ['id' => $employee->id, 'estado_laboral' => 'activo']);
        $this->assertDatabaseHas('usuario_interno', ['id_persona' => $admin->getKey(), 'status' => 1]);
    }

    public function test_photo_replacement_removal_and_stale_submission_keep_storage_consistent(): void
    {
        $this->seed();
        $disk = Storage::fake('employee_photos');
        $this->actingAs($this->account('admin', 'administrador'));
        $employee = $this->credentialEmployee();
        $route = route('empleados.photo.update', $employee);

        $this->putJson($route, ['foto_version' => 0, 'foto' => UploadedFile::fake()->image('insuficiente.png', 24, 24)])
            ->assertUnprocessable()->assertJsonValidationErrors('foto');
        $this->assertSame([], $disk->allFiles());
        $this->put($route, ['foto_version' => 0, 'foto' => UploadedFile::fake()->image('primera.png', 96, 96)])
            ->assertRedirect(route('empleados.show', $employee));
        $first = $employee->fresh()->foto_path;
        $disk->assertExists($first);
        $this->get(route('empleados.photo', $employee))->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->putJson($route, ['foto_version' => 0, 'foto' => UploadedFile::fake()->image('desactualizada.png', 96, 96)])
            ->assertUnprocessable()->assertJsonValidationErrors('foto');
        $this->assertSame([$first], $disk->allFiles());
        $this->put($route, ['foto_version' => 1, 'foto' => UploadedFile::fake()->image('segunda.png', 96, 96)])
            ->assertRedirect();
        $disk->assertMissing($first);
        $disk->assertExists($employee->fresh()->foto_path);
        $this->delete(route('empleados.photo.delete', $employee), ['foto_version' => 2])->assertRedirect();
        $this->assertSame([], $disk->allFiles());
        $this->get(route('empleados.photo', $employee))->assertNotFound();
        $this->assertDatabaseHas('auditoria_operacion', ['referencia' => 'empleado:'.$employee->id, 'operacion' => 'empleado.foto.retirada']);
    }

    public function test_credential_requires_explicit_permission_and_an_active_employee(): void
    {
        $this->seed();
        $disk = Storage::fake('employee_photos');
        $employee = $this->credentialEmployee();
        $filename = '3b9e01a0-382d-4312-90d9-b4eb4a38c730.png';
        $disk->put($filename, UploadedFile::fake()->image('foto.png', 96, 96)->getContent());
        $employee->update(['foto_path' => $filename]);
        $card = route('empleados.credential', $employee);
        $photo = route('empleados.photo', $employee);
        $this->get($photo)->assertRedirect('/login');
        $this->get($card)->assertRedirect('/login');
        $reader = $this->account('operador', 'operador-sucursal');
        DB::table('rol_capacidad')->insert(['id_rol' => $reader->id_rol, 'capacidad' => 'staff', 'alcance' => 'global']);
        DB::table('permisos')->where('rolid', $reader->id_rol)
            ->where('moduloid', Modulo::where('codigo', 'empleados')->value('idmodulo'))->update(['r' => true]);
        $this->actingAs($reader)->get($photo)->assertOk();
        $this->get($card)->assertForbidden();
        $this->put($photo, ['foto_version' => 0])->assertForbidden();

        $admin = $this->account('admin', 'administrador');
        $this->actingAs($admin)->withSession(['auth_version' => [$admin->auth_version, $admin->id_rol, $admin->rol->version_permisos]])
            ->get($card)->assertOk()->assertSee('FOTO-1')->assertSee('Credencial del personal')
            ->assertDontSee('DOC-PRIVADO')->assertDontSee('contacto-privado@example.test');
        $employee->update(['estado_laboral' => 'baja']);
        $this->get($card)->assertForbidden();
    }

    private function credentialEmployee(): Empleado
    {
        return PersonaDatos::create([
            'nombre' => 'Empleado', 'apellido' => 'Piloto', 'tipo_documento' => 'CI', 'numero_documento' => 'DOC-PRIVADO',
            'correo_contacto' => 'contacto-privado@example.test',
        ])->empleado()->create([
            'codigo_empleado' => 'FOTO-1', 'cargo' => 'Cajero', 'estado_laboral' => 'activo',
            'id_sucursal_laboral' => Sucursal::firstOrFail()->id,
        ]);
    }
}
