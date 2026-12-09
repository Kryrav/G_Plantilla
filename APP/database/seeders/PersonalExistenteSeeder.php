<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

class PersonalExistenteSeeder extends Seeder
{
    /**
     * Instantánea de usuarios y empleados de la base local g_plantilla_app.
     * No contiene contraseñas, tokens, secretos 2FA ni fotos.
     */
    private const PERSONAL = [
        [
            'persona_id' => 1,
            'nombre' => 'Admin',
            'apellido' => 'Plantilla',
            'tipo_documento' => null,
            'numero_documento' => null,
            'correo_contacto' => null,
            'celular' => null,
            'empleado' => null,
            'usuario' => [
                'id' => 1,
                'nombre_usuario' => 'admin',
                'email' => 'admin@example.test',
                'status' => 1,
                'must_change_password' => true,
                'rol' => 'administrador',
                'sucursal_default' => 'CENTRAL',
                'sucursales' => [
                    ['codigo' => 'CENTRAL', 'activo' => true],
                    ['codigo' => 'NORTE', 'activo' => true],
                ],
            ],
        ],
        [
            'persona_id' => 2,
            'nombre' => 'Revisor',
            'apellido' => 'Plantilla',
            'tipo_documento' => null,
            'numero_documento' => null,
            'correo_contacto' => null,
            'celular' => null,
            'empleado' => null,
            'usuario' => [
                'id' => 2,
                'nombre_usuario' => 'revisor',
                'email' => 'revisor@example.test',
                'status' => 1,
                'must_change_password' => true,
                'rol' => 'administrador',
                'sucursal_default' => 'CENTRAL',
                'sucursales' => [
                    ['codigo' => 'CENTRAL', 'activo' => true],
                    ['codigo' => 'NORTE', 'activo' => true],
                ],
            ],
        ],
        [
            'persona_id' => 3,
            'nombre' => 'Operador',
            'apellido' => 'Plantilla',
            'tipo_documento' => null,
            'numero_documento' => null,
            'correo_contacto' => null,
            'celular' => null,
            'empleado' => null,
            'usuario' => [
                'id' => 3,
                'nombre_usuario' => 'operador',
                'email' => 'operador@example.test',
                'status' => 1,
                'must_change_password' => true,
                'rol' => 'operador-sucursal',
                'sucursal_default' => 'NORTE',
                'sucursales' => [
                    ['codigo' => 'NORTE', 'activo' => true],
                ],
            ],
        ],
        [
            'persona_id' => 4,
            'nombre' => 'Rene',
            'apellido' => 'Vasquez',
            'tipo_documento' => 'CI',
            'numero_documento' => '7268985',
            'correo_contacto' => 'reneravv1@gmail.com',
            'celular' => '67230414',
            'empleado' => [
                'id' => 1,
                'codigo' => 'adm_test',
                'cargo' => 'Software',
                'sucursal_laboral' => 'CENTRAL',
                'fecha_ingreso' => '2026-12-07',
                'fecha_baja' => null,
                'estado_laboral' => 'activo',
                'motivo_baja' => null,
            ],
            'usuario' => [
                'id' => 4,
                'nombre_usuario' => 'naraservices',
                'email' => 'reneravv1@gmail.com',
                'status' => 1,
                'must_change_password' => true,
                'rol' => 'administrador',
                'sucursal_default' => 'CENTRAL',
                'sucursales' => [
                    ['codigo' => 'CENTRAL', 'activo' => true],
                    ['codigo' => 'NORTE', 'activo' => true],
                ],
            ],
        ],
    ];

    public function run(): void
    {
        $temporaryPassword = env('PERSONAL_SEED_PASSWORD');

        if (! is_string($temporaryPassword) || mb_strlen($temporaryPassword) < 16) {
            throw new LogicException('Define PERSONAL_SEED_PASSWORD con al menos 16 caracteres antes de ejecutar este seeder.');
        }

        DB::transaction(function () use ($temporaryPassword): void {
            $roles = DB::table('rol')->pluck('idrol', 'codigo');
            $branches = DB::table('sucursal')->pluck('id', 'codigo');
            $passwordHash = Hash::make($temporaryPassword);

            foreach (self::PERSONAL as $record) {
                $personaCreatedAt = DB::table('persona')->where('id', $record['persona_id'])->value('created_at') ?? now();
                $identity = [
                    'nombre' => $record['nombre'],
                    'apellido' => $record['apellido'],
                    'tipo_documento' => $record['tipo_documento'],
                    'numero_documento' => $record['numero_documento'],
                    'correo_contacto' => $record['correo_contacto'],
                    'celular' => $record['celular'],
                    'created_at' => $personaCreatedAt,
                    'updated_at' => now(),
                ];

                DB::table('persona')->updateOrInsert(
                    ['id' => $record['persona_id']],
                    $identity,
                );

                if ($record['empleado'] !== null) {
                    $employee = $record['empleado'];
                    $employeeCreatedAt = DB::table('empleado')->where('id', $employee['id'])->value('created_at') ?? now();

                    DB::table('empleado')->updateOrInsert(
                        ['id' => $employee['id']],
                        [
                            'id_persona_datos' => $record['persona_id'],
                            'codigo_empleado' => $employee['codigo'],
                            'cargo' => $employee['cargo'],
                            'id_sucursal_laboral' => $branches[$employee['sucursal_laboral']] ?? null,
                            'fecha_ingreso' => $employee['fecha_ingreso'],
                            'fecha_baja' => $employee['fecha_baja'],
                            'estado_laboral' => $employee['estado_laboral'],
                            'motivo_baja' => $employee['motivo_baja'],
                            'foto_path' => null,
                            'foto_version' => 0,
                            'updated_at' => now(),
                            'created_at' => $employeeCreatedAt,
                        ],
                    );
                }

                if ($record['usuario'] === null) {
                    continue;
                }

                $account = $record['usuario'];
                $this->requireReference($roles, $account['rol'], 'rol');
                $this->requireReference($branches, $account['sucursal_default'], 'sucursal predeterminada');
                $accountCreatedAt = DB::table('usuario_interno')->where('id_persona', $account['id'])->value('created_at') ?? now();

                DB::table('usuario_interno')->updateOrInsert(
                    ['id_persona' => $account['id']],
                    [
                        'id_persona_datos' => $record['persona_id'],
                        'usuario' => $account['nombre_usuario'],
                        'email' => $account['email'],
                        'password' => $passwordHash,
                        'status' => $account['status'],
                        'id_rol' => $roles[$account['rol']],
                        'id_sucursal_default' => $branches[$account['sucursal_default']],
                        'auth_version' => 1,
                        'must_change_password' => true,
                        'email_verified_at' => null,
                        'two_factor_secret' => null,
                        'two_factor_recovery_codes' => null,
                        'two_factor_confirmed_at' => null,
                        'remember_token' => null,
                        'updated_at' => now(),
                        'created_at' => $accountCreatedAt,
                    ],
                );

                DB::table('persona_sucursal')->where('id_usuario', $account['id'])->delete();

                foreach ($account['sucursales'] as $branch) {
                    $this->requireReference($branches, $branch['codigo'], 'sucursal asignada');

                    DB::table('persona_sucursal')->insert([
                        'id_usuario' => $account['id'],
                        'id_sucursal' => $branches[$branch['codigo']],
                        'activo' => $branch['activo'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    private function requireReference(Collection $records, string $code, string $type): void
    {
        if (! $records->has($code)) {
            throw new LogicException("No existe {$type} con código {$code}. Ejecuta primero DatabaseSeeder y revisa el catálogo local.");
        }
    }
}
