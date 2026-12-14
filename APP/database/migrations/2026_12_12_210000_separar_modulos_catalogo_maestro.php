<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $now = now();
            $origen = DB::table('modulo')->where('codigo', 'catalogo-productos')->first();
            $capacidad = DB::table('capacidad')->where('codigo', $origen->capacidad_base)->first();
            $grupo = DB::table('menu_item')->whereNull('modulo_id')->whereNull('parent_id')
                ->where('titulo', 'Catálogo maestro')->value('idmenu_item')
                ?? DB::table('menu_item')->insertGetId([
                    'titulo' => 'Catálogo maestro', 'orden' => 55, 'created_at' => $now, 'updated_at' => $now,
                ], 'idmenu_item');
            $entrada = DB::table('menu_item')->where('modulo_id', $origen->idmodulo)->orderBy('idmenu_item')->first();
            $permisos = DB::table('permisos as p')->join('rol_capacidad as rc', 'rc.id_rol', '=', 'p.rolid')
                ->where('p.moduloid', $origen->idmodulo)->where('rc.capacidad', $origen->capacidad_base)
                ->select('p.rolid', 'p.r', 'p.w', 'p.u', 'p.d', 'rc.alcance')->get();

            DB::table('modulo')->where('idmodulo', $origen->idmodulo)->update(['titulo' => 'Productos', 'updated_at' => $now]);
            DB::table('menu_item')->where('modulo_id', $origen->idmodulo)->update(['titulo' => 'Productos', 'updated_at' => $now]);

            foreach ([
                'catalogo-categorias' => ['Categorías', 20],
                'catalogo-presentaciones' => ['Presentaciones', 30],
                'catalogo-unidades' => ['Unidades de medida', 40],
            ] as $codigo => [$titulo, $orden]) {
                $ruta = $codigo.'.index';
                DB::table('capacidad')->insertOrIgnore(['codigo' => $codigo, 'descripcion' => $titulo, 'activo' => $capacidad->activo]);
                DB::table('modulo')->insertOrIgnore([
                    'codigo' => $codigo, 'titulo' => $titulo, 'capacidad_base' => $codigo, 'ruta_nombre' => $ruta,
                    'status' => $origen->status, 'implemented' => $origen->implemented, 'created_at' => $now, 'updated_at' => $now,
                ]);
                $id = DB::table('modulo')->where('codigo', $codigo)->value('idmodulo');
                if (! DB::table('menu_item')->where('modulo_id', $id)->exists()) {
                    DB::table('menu_item')->insert([
                        'modulo_id' => $id, 'parent_id' => $grupo, 'titulo' => $titulo, 'ruta_nombre' => $ruta,
                        'orden' => $orden, 'visible' => $entrada?->visible ?? true, 'status' => $entrada?->status ?? true,
                        'implemented' => $entrada?->implemented ?? true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                foreach ($permisos as $permiso) {
                    DB::table('rol_capacidad')->insertOrIgnore(['id_rol' => $permiso->rolid, 'capacidad' => $codigo, 'alcance' => $permiso->alcance]);
                    DB::table('permisos')->insertOrIgnore([
                        'rolid' => $permiso->rolid, 'moduloid' => $id,
                        'r' => $permiso->r, 'w' => $permiso->w, 'u' => $permiso->u, 'd' => $permiso->d,
                    ]);
                }
            }

            DB::table('rol')->whereIn('idrol', $permisos->pluck('rolid'))->increment('version_permisos');
        });
    }

    public function down(): void
    {
        throw new LogicException('Restaura el respaldo anterior para recuperar la matriz de permisos del catálogo.');
    }
};
