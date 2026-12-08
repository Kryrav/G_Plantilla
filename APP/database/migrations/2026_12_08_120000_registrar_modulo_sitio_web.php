<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('capacidad')->insertOrIgnore(['codigo' => 'sitio-web', 'descripcion' => 'Apariencia del sitio web']);
            DB::table('modulo')->insertOrIgnore([
                'codigo' => 'sitio-web', 'titulo' => 'Apariencia', 'capacidad_base' => 'sitio-web',
                'ruta_nombre' => 'sitio-web.index', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $modulo = DB::table('modulo')->where('codigo', 'sitio-web')->value('idmodulo');
            $menu = DB::table('menu_item')->whereNull('parent_id')->where('titulo', 'Sitio web')->value('idmenu_item')
                ?? DB::table('menu_item')->insertGetId([
                    'titulo' => 'Sitio web', 'orden' => 45, 'created_at' => now(), 'updated_at' => now(),
                ], 'idmenu_item');
            if (! DB::table('menu_item')->where('modulo_id', $modulo)->exists()) {
                DB::table('menu_item')->insert([
                    'parent_id' => $menu, 'modulo_id' => $modulo, 'titulo' => 'Apariencia',
                    'ruta_nombre' => 'sitio-web.index', 'orden' => 10, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $admin = DB::table('rol')->where('codigo', 'administrador')->value('idrol');
            if ($admin) {
                DB::table('permisos')->insertOrIgnore(['rolid' => $admin, 'moduloid' => $modulo, 'r' => true, 'u' => true]);
                DB::table('rol_capacidad')->insertOrIgnore(['id_rol' => $admin, 'capacidad' => 'sitio-web', 'alcance' => 'global']);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $modulo = DB::table('modulo')->where('codigo', 'sitio-web')->value('idmodulo');
            if ($modulo) {
                DB::table('menu_item')->where('modulo_id', $modulo)->delete();
                DB::table('permisos')->where('moduloid', $modulo)->delete();
                DB::table('modulo')->where('idmodulo', $modulo)->delete();
            }
            DB::table('rol_capacidad')->where('capacidad', 'sitio-web')->delete();
            DB::table('capacidad')->where('codigo', 'sitio-web')->delete();
            DB::table('menu_item')->whereNull('parent_id')->where('titulo', 'Sitio web')
                ->whereNotIn('idmenu_item', DB::table('menu_item')->whereNotNull('parent_id')->pluck('parent_id'))->delete();
        });
    }
};
