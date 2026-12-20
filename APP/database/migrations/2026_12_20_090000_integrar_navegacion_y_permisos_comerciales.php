<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NUEVOS = [
        'punto-venta' => ['Punto de venta (POS)', 'Caja y POS', 20, true, true],
        'ventas' => ['Ventas y pagos', 'Ventas y pedidos', 10, false, true],
        'clientes' => ['Clientes', 'Clientes y devoluciones', 10, false, false],
        'devoluciones' => ['Devoluciones', 'Clientes y devoluciones', 20, false, false],
    ];

    private const EXISTENTES = [
        'caja' => ['Caja y POS', 10],
        'pedidos' => ['Ventas y pedidos', 20],
        'reportes-comerciales' => ['Ventas y pedidos', 30],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            $origen = DB::table('modulo')->where('codigo', 'operacion-comercial')->firstOrFail();
            $permisos = DB::table('permisos as p')->join('rol_capacidad as rc', function ($join) use ($origen) {
                $join->on('rc.id_rol', '=', 'p.rolid')->where('rc.capacidad', $origen->capacidad_base);
            })->where('p.moduloid', $origen->idmodulo)->get(['p.rolid', 'p.r', 'p.w', 'p.u', 'rc.alcance']);
            $grupos = [];
            $rolesAfectados = [];

            foreach (self::NUEVOS as $codigo => [$titulo, $grupo, $orden, $operativo, $visible]) {
                $ahora = now();
                DB::table('capacidad')->insertOrIgnore(['codigo' => $codigo, 'descripcion' => $titulo, 'activo' => true]);
                DB::table('modulo')->insertOrIgnore([
                    'codigo' => $codigo, 'titulo' => $titulo, 'capacidad_base' => $codigo, 'ruta_nombre' => $codigo.'.index',
                    'status' => true, 'implemented' => true, 'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
                $modulo = DB::table('modulo')->where('codigo', $codigo)->firstOrFail();

                if (! DB::table('menu_item')->where('modulo_id', $modulo->idmodulo)->exists()) {
                    $padre = $grupos[$grupo] ??= $this->grupo($grupo);
                    DB::table('menu_item')->insert([
                        'parent_id' => $padre, 'modulo_id' => $modulo->idmodulo, 'titulo' => $titulo,
                        'ruta_nombre' => $modulo->ruta_nombre, 'orden' => $orden, 'visible' => $visible,
                        'status' => true, 'implemented' => true, 'created_at' => $ahora, 'updated_at' => $ahora,
                    ]);
                }
                foreach ($permisos as $permiso) {
                    $agregoCapacidad = DB::table('rol_capacidad')->insertOrIgnore([
                        'id_rol' => $permiso->rolid, 'capacidad' => $codigo, 'alcance' => $permiso->alcance,
                    ]);
                    $agregoPermiso = DB::table('permisos')->insertOrIgnore([
                        'rolid' => $permiso->rolid, 'moduloid' => $modulo->idmodulo, 'r' => $permiso->r,
                        'w' => $operativo && $permiso->w, 'u' => $operativo && $permiso->u, 'd' => false,
                    ]);
                    if ($agregoCapacidad || $agregoPermiso) {
                        $rolesAfectados[$permiso->rolid] = true;
                    }
                }
            }

            foreach (self::EXISTENTES as $codigo => [$grupo, $orden]) {
                $modulo = DB::table('modulo')->where('codigo', $codigo)->firstOrFail();
                $padre = $grupos[$grupo] ??= $this->grupo($grupo);
                DB::table('menu_item')->where('modulo_id', $modulo->idmodulo)->update([
                    'parent_id' => $padre, 'orden' => $orden, 'updated_at' => now(),
                ]);
            }
            if ($rolesAfectados !== []) {
                DB::table('rol')->whereIn('idrol', array_keys($rolesAfectados))->increment('version_permisos');
            }
        });
    }

    private function grupo(string $titulo): int
    {
        $actual = DB::table('menu_item')->whereNull('parent_id')->whereNull('modulo_id')->where('titulo', $titulo)->value('idmenu_item');

        return $actual ?? DB::table('menu_item')->insertGetId([
            'titulo' => $titulo, 'orden' => 70, 'created_at' => now(), 'updated_at' => now(),
        ], 'idmenu_item');
    }

    public function down(): void
    {
        throw new LogicException('Restaura el respaldo para recuperar los grupos y permisos comerciales anteriores a la integración.');
    }
};
