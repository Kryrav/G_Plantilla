<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $historial = DB::table('migrations')->where('migration', '2026_12_17_000000_organizar_operacion_comercial_en_modulos');
            if (! $historial->exists() || DB::table('modulo')->where('codigo', 'operacion-comercial')->exists()) {
                return;
            }

            $hoy = now();
            DB::table('capacidad')->insertOrIgnore(['codigo' => 'operacion-comercial', 'descripcion' => 'Operación comercial', 'activo' => true]);
            $modulo = DB::table('modulo')->insertGetId([
                'codigo' => 'operacion-comercial', 'titulo' => 'Operación comercial', 'capacidad_base' => 'operacion-comercial',
                'ruta_nombre' => 'operacion-comercial.index', 'status' => true, 'implemented' => true,
                'created_at' => $hoy, 'updated_at' => $hoy,
            ], 'idmodulo');

            // Recupera sólo el contexto de lectura que necesita la migración compartida de Pedidos y Reportes.
            $permisos = DB::table('permisos as p')->join('modulo as m', 'm.idmodulo', '=', 'p.moduloid')
                ->join('rol_capacidad as rc', function ($join) {
                    $join->on('rc.id_rol', '=', 'p.rolid')->on('rc.capacidad', '=', 'm.capacidad_base');
                })
                ->where('m.codigo', 'punto-venta')->where('p.r', true)->get(['p.rolid', 'rc.alcance']);
            foreach ($permisos as $permiso) {
                DB::table('rol_capacidad')->insertOrIgnore([
                    'id_rol' => $permiso->rolid, 'capacidad' => 'operacion-comercial', 'alcance' => $permiso->alcance,
                ]);
                DB::table('permisos')->insertOrIgnore([
                    'rolid' => $permiso->rolid, 'moduloid' => $modulo, 'r' => true, 'w' => false, 'u' => false, 'd' => false,
                ]);
            }
        });
    }

    public function down(): void
    {
        // El contexto recuperado sigue siendo requerido por instalaciones con Pedidos y Reportes.
    }
};
