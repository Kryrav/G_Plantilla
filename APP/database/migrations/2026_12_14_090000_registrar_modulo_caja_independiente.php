<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $ahora = now();
            $origen = DB::table('modulo')->where('codigo', 'operacion-comercial')->firstOrFail();
            $capacidadOrigen = DB::table('capacidad')->where('codigo', $origen->capacidad_base)->firstOrFail();
            $entrada = DB::table('menu_item')->where('modulo_id', $origen->idmodulo)->orderBy('idmenu_item')->first();
            $parentId = $entrada?->parent_id
                ?? DB::table('menu_item')->whereNull('modulo_id')->whereNull('parent_id')->where('titulo', 'Comercial')->value('idmenu_item')
                ?? DB::table('menu_item')->insertGetId([
                    'titulo' => 'Comercial', 'orden' => 70, 'created_at' => $ahora, 'updated_at' => $ahora,
                ], 'idmenu_item');

            DB::table('capacidad')->insertOrIgnore(['codigo' => 'caja', 'descripcion' => 'Caja', 'activo' => $capacidadOrigen->activo]);
            DB::table('modulo')->insertOrIgnore([
                'codigo' => 'caja', 'titulo' => 'Caja', 'capacidad_base' => 'caja', 'ruta_nombre' => 'caja.index',
                'status' => $origen->status, 'implemented' => $origen->implemented,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
            $id = DB::table('modulo')->where('codigo', 'caja')->value('idmodulo');
            if (! DB::table('menu_item')->where('modulo_id', $id)->exists()) {
                DB::table('menu_item')->insert([
                    'parent_id' => $parentId, 'modulo_id' => $id, 'titulo' => 'Caja', 'ruta_nombre' => 'caja.index',
                    'orden' => ($entrada?->orden ?? 10) + 5, 'visible' => $entrada?->visible ?? true,
                    'status' => $entrada?->status ?? true, 'implemented' => $entrada?->implemented ?? true,
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
            }

            $permisos = DB::table('permisos as p')->join('rol_capacidad as rc', 'rc.id_rol', '=', 'p.rolid')
                ->where('p.moduloid', $origen->idmodulo)->where('rc.capacidad', $origen->capacidad_base)
                ->get(['p.rolid', 'p.r', 'p.w', 'p.u', 'p.d', 'rc.alcance']);
            foreach ($permisos as $permiso) {
                DB::table('rol_capacidad')->insertOrIgnore(['id_rol' => $permiso->rolid, 'capacidad' => 'caja', 'alcance' => $permiso->alcance]);
                DB::table('permisos')->insertOrIgnore([
                    'rolid' => $permiso->rolid, 'moduloid' => $id, 'r' => $permiso->r,
                    'w' => $permiso->w, 'u' => $permiso->u, 'd' => $permiso->d,
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $id = DB::table('modulo')->where('codigo', 'caja')->value('idmodulo');
            if ($id === null) {
                return;
            }
            $permisos = DB::table('permisos')->where('moduloid', $id);
            DB::table('rol')->whereIn('idrol', (clone $permisos)->pluck('rolid'))->increment('version_permisos');
            $permisos->delete();
            DB::table('menu_item')->where('modulo_id', $id)->delete();
            DB::table('modulo')->where('idmodulo', $id)->delete();
            DB::table('rol_capacidad')->where('capacidad', 'caja')->delete();
            DB::table('capacidad')->where('codigo', 'caja')->delete();
        });
    }
};
