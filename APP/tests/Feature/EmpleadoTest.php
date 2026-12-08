<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
}
