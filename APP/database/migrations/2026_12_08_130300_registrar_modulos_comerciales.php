<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $now = now();
            $admin = DB::table('rol')->where('codigo', 'administrador')->value('idrol');
            foreach ([
                'Inventario' => ['catalogo-productos' => 'Catálogo de productos', 'abastecimiento' => 'Abastecimiento'],
                'Comercial' => ['operacion-comercial' => 'Operación comercial'],
            ] as $group => $modules) {
                $parent = DB::table('menu_item')->whereNull('parent_id')->whereNull('modulo_id')->where('titulo', $group)->value('idmenu_item')
                    ?? DB::table('menu_item')->insertGetId([
                        'titulo' => $group, 'orden' => $group === 'Inventario' ? 60 : 70,
                        'created_at' => $now, 'updated_at' => $now,
                    ], 'idmenu_item');

                $order = 10;
                foreach ($modules as $code => $title) {
                    $route = $code.'.index';
                    DB::table('capacidad')->insertOrIgnore(['codigo' => $code, 'descripcion' => $title, 'activo' => true]);
                    DB::table('modulo')->insertOrIgnore([
                        'codigo' => $code, 'titulo' => $title, 'capacidad_base' => $code, 'ruta_nombre' => $route,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $module = DB::table('modulo')->where('codigo', $code)->value('idmodulo');
                    if (! DB::table('menu_item')->where('modulo_id', $module)->exists()) {
                        DB::table('menu_item')->insert([
                            'parent_id' => $parent, 'modulo_id' => $module, 'titulo' => $title, 'ruta_nombre' => $route,
                            'orden' => $order, 'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }
                    $order += 10;

                    if ($admin !== null) {
                        DB::table('permisos')->insertOrIgnore(['rolid' => $admin, 'moduloid' => $module, 'r' => true, 'w' => false, 'u' => false, 'd' => false]);
                        DB::table('rol_capacidad')->insertOrIgnore(['id_rol' => $admin, 'capacidad' => $code, 'alcance' => 'global']);
                    }
                }
            }

            foreach (DB::table('institucion')->pluck('id_institucion') as $institution) {
                DB::table('configuracion')->insertOrIgnore([
                    'id_institucion' => $institution, 'id_sucursal' => null, 'clave' => 'interfaz.tema_comercial',
                    'grupo' => 'interfaz', 'tipo_dato' => 'string', 'valor' => json_encode('original', JSON_THROW_ON_ERROR),
                    'permite_sobrescritura' => false, 'protegido' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        });
    }

    public function down(): void
    {
        throw new LogicException('Restaura el respaldo previo para revertir el registro de los módulos comerciales y sus permisos.');
    }
};
