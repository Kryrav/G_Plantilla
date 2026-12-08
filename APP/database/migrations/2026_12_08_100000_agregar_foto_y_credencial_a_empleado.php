<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleado', function (Blueprint $table) {
            $table->string('foto_path', 80)->nullable();
            $table->unsignedInteger('foto_version')->default(0);
        });

        DB::table('capacidad')->insertOrIgnore(['codigo' => 'staff.credential', 'descripcion' => 'Imprimir credenciales del personal', 'activo' => true]);
        $admin = DB::table('rol')->where('codigo', 'administrador')->value('idrol');
        if ($admin) {
            DB::table('rol_capacidad')->insertOrIgnore(['id_rol' => $admin, 'capacidad' => 'staff.credential', 'alcance' => 'global']);
        }
    }

    public function down(): void
    {
        if (DB::table('empleado')->whereNotNull('foto_path')->exists()) {
            throw new LogicException('No se puede revertir mientras existan fotos de empleados registradas.');
        }

        DB::table('rol_capacidad')->where('capacidad', 'staff.credential')->delete();
        DB::table('capacidad')->where('codigo', 'staff.credential')->delete();
        Schema::table('empleado', fn (Blueprint $table) => $table->dropColumn(['foto_path', 'foto_version']));
    }
};
