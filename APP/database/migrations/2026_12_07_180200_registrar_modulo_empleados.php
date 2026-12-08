<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('capacidad')->insertOrIgnore(['codigo' => 'staff', 'descripcion' => 'Gestión de empleados', 'activo' => true]);
            DB::table('modulo')->insertOrIgnore([
                'codigo' => 'empleados', 'titulo' => 'Empleados', 'capacidad_base' => 'staff',
                'ruta_nombre' => 'empleados.index', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $module = DB::table('modulo')->where('codigo', 'empleados')->value('idmodulo');
            $organization = DB::table('menu_item')->whereNull('parent_id')->where('titulo', 'Organización')->value('idmenu_item');
            if ($organization && ! DB::table('menu_item')->where('modulo_id', $module)->exists()) {
                DB::table('menu_item')->insert([
                    'parent_id' => $organization, 'modulo_id' => $module, 'titulo' => 'Empleados',
                    'ruta_nombre' => 'empleados.index', 'orden' => 45, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $admin = DB::table('rol')->where('codigo', 'administrador')->value('idrol');
            if ($admin) {
                DB::table('permisos')->insertOrIgnore(['rolid' => $admin, 'moduloid' => $module, 'r' => 1, 'w' => 1, 'u' => 1, 'd' => 1]);
                DB::table('rol_capacidad')->insertOrIgnore(['id_rol' => $admin, 'capacidad' => 'staff', 'alcance' => 'global']);
            }
        });
    }

    public function down(): void
    {
        throw new LogicException('El módulo se retira restaurando el respaldo previo a la migración de personal.');
    }
};
