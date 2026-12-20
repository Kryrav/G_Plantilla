<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const MODULOS = [
        'pedidos' => ['Pedidos anticipados', 'pedidos.index', 30],
        'reportes-comerciales' => ['Reportes comerciales', 'reportes-comerciales.index', 40],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            $origen = DB::table('modulo')->where('codigo', 'operacion-comercial')->firstOrFail();
            $parent = DB::table('menu_item')->where('modulo_id', $origen->idmodulo)->value('parent_id');
            $permisos = DB::table('permisos as p')->join('rol_capacidad as rc', 'rc.id_rol', '=', 'p.rolid')
                ->where('p.moduloid', $origen->idmodulo)->where('rc.capacidad', $origen->capacidad_base)
                ->get(['p.rolid', 'p.r', 'p.w', 'p.u', 'rc.alcance']);

            foreach (self::MODULOS as $codigo => [$titulo, $ruta, $orden]) {
                DB::table('capacidad')->insertOrIgnore(['codigo' => $codigo, 'descripcion' => $titulo, 'activo' => true]);
                DB::table('modulo')->insertOrIgnore([
                    'codigo' => $codigo, 'titulo' => $titulo, 'capacidad_base' => $codigo, 'ruta_nombre' => $ruta,
                    'status' => true, 'implemented' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $id = DB::table('modulo')->where('codigo', $codigo)->value('idmodulo');
                if (! DB::table('menu_item')->where('modulo_id', $id)->exists()) {
                    DB::table('menu_item')->insert([
                        'parent_id' => $parent, 'modulo_id' => $id, 'titulo' => $titulo, 'ruta_nombre' => $ruta,
                        'orden' => $orden, 'visible' => true, 'status' => true, 'implemented' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                foreach ($permisos as $permiso) {
                    DB::table('rol_capacidad')->insertOrIgnore([
                        'id_rol' => $permiso->rolid, 'capacidad' => $codigo, 'alcance' => $permiso->alcance,
                    ]);
                    DB::table('permisos')->insertOrIgnore([
                        'rolid' => $permiso->rolid, 'moduloid' => $id, 'r' => $permiso->r,
                        'w' => $codigo === 'pedidos' && $permiso->w, 'u' => $codigo === 'pedidos' && $permiso->u, 'd' => false,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $codigos = array_keys(self::MODULOS);
            $ids = DB::table('modulo')->whereIn('codigo', $codigos)->pluck('idmodulo');
            $permisos = DB::table('permisos')->whereIn('moduloid', $ids);
            DB::table('rol')->whereIn('idrol', (clone $permisos)->pluck('rolid'))->increment('version_permisos');
            $permisos->delete();
            DB::table('menu_item')->whereIn('modulo_id', $ids)->delete();
            DB::table('modulo')->whereIn('idmodulo', $ids)->delete();
            DB::table('rol_capacidad')->whereIn('capacidad', $codigos)->delete();
            DB::table('capacidad')->whereIn('codigo', $codigos)->delete();
        });
    }
};
