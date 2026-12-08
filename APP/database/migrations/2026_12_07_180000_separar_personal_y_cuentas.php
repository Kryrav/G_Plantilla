<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('usuario_interno') && Schema::hasTable('empleado')
            && Schema::hasColumn('persona', 'id') && Schema::hasColumn('usuario_interno', 'id_persona_datos')
            && ! Schema::hasColumn('usuario_interno', 'nombre')) {
            return;
        }
        if (! Schema::hasTable('persona_datos')) {
            Schema::create('persona_datos', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 80);
                $table->string('apellido', 100);
                $table->string('tipo_documento', 15)->nullable();
                $table->string('numero_documento', 30)->nullable();
                $table->string('correo_contacto')->nullable();
                $table->string('celular', 30)->nullable();
                $table->unique(['tipo_documento', 'numero_documento']);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('empleado')) {
            Schema::create('empleado', function (Blueprint $table) {
                $table->id();
                $table->foreignId('id_persona_datos')->unique()->constrained('persona_datos')->restrictOnDelete();
                $table->string('codigo_empleado', 40)->nullable()->unique();
                $table->string('cargo', 100)->nullable();
                $table->foreignId('id_sucursal_laboral')->nullable()->constrained('sucursal')->restrictOnDelete();
                $table->date('fecha_ingreso')->nullable();
                $table->date('fecha_baja')->nullable();
                $table->string('estado_laboral', 20)->default('activo')->index();
                $table->string('motivo_baja', 255)->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('usuario_interno')) {
            Schema::rename('persona', 'usuario_interno');
        }
        if (! Schema::hasColumn('usuario_interno', 'id_persona_datos')) {
            Schema::table('usuario_interno', function (Blueprint $table) {
                $table->foreignId('id_persona_datos')->nullable()->unique()->constrained('persona_datos')->restrictOnDelete();
            });
        }
        DB::transaction(function () {
            DB::table('usuario_interno')->whereNull('id_persona_datos')->chunkById(200, function ($accounts) {
                foreach ($accounts as $account) {
                    $identity = DB::table('persona_datos')->insertGetId([
                        'nombre' => $account->nombre,
                        'apellido' => $account->apellido,
                        'tipo_documento' => $account->ci !== null ? 'CI' : null,
                        'numero_documento' => $account->ci,
                        'celular' => $account->cel,
                        'created_at' => $account->created_at,
                        'updated_at' => $account->updated_at,
                    ]);
                    if (filled($account->cargo)) {
                        DB::table('empleado')->insert([
                            'id_persona_datos' => $identity,
                            'cargo' => $account->cargo,
                            'estado_laboral' => 'por_confirmar',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                    DB::table('usuario_interno')->where('id_persona', $account->id_persona)->update(['id_persona_datos' => $identity]);
                }
            }, 'id_persona');
        });
    }

    public function down(): void
    {
        throw new LogicException('Para regresar al esquema anterior, restaura el respaldo previo a la migración de personal.');
    }
};
