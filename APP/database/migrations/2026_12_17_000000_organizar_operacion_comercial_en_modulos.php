<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PLAN = [
        'caja' => ['titulo' => 'Caja', 'grupo' => 'Caja y POS', 'orden' => 10, 'w' => false, 'u' => false],
        'punto-venta' => ['titulo' => 'Punto de venta (POS)', 'grupo' => 'Caja y POS', 'orden' => 20, 'w' => true, 'u' => false],
        'ventas' => ['titulo' => 'Ventas y pagos', 'grupo' => 'Ventas y pedidos', 'orden' => 30, 'w' => false, 'u' => false],
        'pedidos' => ['titulo' => 'Pedidos y reservas', 'grupo' => 'Ventas y pedidos', 'orden' => 40, 'w' => true, 'u' => true],
        'clientes' => ['titulo' => 'Clientes', 'grupo' => 'Clientes y devoluciones', 'orden' => 50, 'w' => true, 'u' => true],
        'devoluciones' => ['titulo' => 'Devoluciones', 'grupo' => 'Clientes y devoluciones', 'orden' => 60, 'w' => false, 'u' => true],
    ];

    public function up(): void
    {
        DB::transaction(function () {
            $ahora = now();
            $origen = DB::table('modulo')->where('codigo', 'operacion-comercial')->first();
            $permisosOrigen = $this->permisosOrigen($origen);
            $padres = [];

            foreach (array_unique(array_column(self::PLAN, 'grupo')) as $indice => $titulo) {
                $padres[$titulo] = DB::table('menu_item')->whereNull('parent_id')->whereNull('modulo_id')
                    ->where('titulo', $titulo)->value('idmenu_item')
                    ?? DB::table('menu_item')->insertGetId([
                        'titulo' => $titulo, 'orden' => 60 + ($indice * 10),
                        'created_at' => $ahora, 'updated_at' => $ahora,
                    ], 'idmenu_item');
            }

            $rolesAfectados = [];
            foreach (self::PLAN as $codigo => $definicion) {
                DB::table('capacidad')->insertOrIgnore([
                    'codigo' => $codigo, 'descripcion' => $definicion['titulo'], 'activo' => true,
                ]);
                DB::table('modulo')->updateOrInsert(['codigo' => $codigo], [
                    'titulo' => $definicion['titulo'], 'capacidad_base' => $codigo,
                    'ruta_nombre' => $codigo.'.index', 'status' => true, 'implemented' => true,
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
                $id = DB::table('modulo')->where('codigo', $codigo)->value('idmodulo');
                $entrada = DB::table('menu_item')->where('modulo_id', $id)->orderBy('idmenu_item')->first();
                $datosEntrada = [
                    'parent_id' => $padres[$definicion['grupo']], 'titulo' => $definicion['titulo'],
                    'ruta_nombre' => $codigo.'.index', 'orden' => $definicion['orden'],
                    'visible' => true, 'status' => true, 'implemented' => true,
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ];
                if ($entrada) {
                    DB::table('menu_item')->where('idmenu_item', $entrada->idmenu_item)->update($datosEntrada);
                } else {
                    DB::table('menu_item')->insert(['modulo_id' => $id] + $datosEntrada);
                }

                if ($codigo === 'caja') {
                    continue;
                }

                foreach ($permisosOrigen as $permiso) {
                    DB::table('permisos')->updateOrInsert(
                        ['rolid' => $permiso->rolid, 'moduloid' => $id],
                        ['r' => (bool) $permiso->r, 'w' => $definicion['w'], 'u' => $definicion['u'], 'd' => false],
                    );
                    if ($permiso->r) {
                        DB::table('rol_capacidad')->insertOrIgnore([
                            'id_rol' => $permiso->rolid, 'capacidad' => $codigo, 'alcance' => $permiso->alcance,
                        ]);
                    }
                    $rolesAfectados[$permiso->rolid] = true;
                }
            }

            if ($origen) {
                $roles = DB::table('permisos')->where('moduloid', $origen->idmodulo)->pluck('rolid');
                DB::table('permisos')->where('moduloid', $origen->idmodulo)->delete();
                DB::table('menu_item')->where('modulo_id', $origen->idmodulo)->delete();
                DB::table('modulo')->where('idmodulo', $origen->idmodulo)->delete();
                foreach ($roles as $rol) {
                    $rolesAfectados[$rol] = true;
                }
            }
            DB::table('rol_capacidad')->where('capacidad', 'operacion-comercial')->delete();
            DB::table('capacidad')->where('codigo', 'operacion-comercial')->delete();
            $vacios = DB::table('menu_item')->whereNull('modulo_id')->whereNull('parent_id')->where('titulo', 'Comercial')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))->from('menu_item as hijo')
                        ->whereColumn('hijo.parent_id', 'menu_item.idmenu_item');
                })->pluck('idmenu_item');
            DB::table('menu_item')->whereIn('idmenu_item', $vacios)->delete();

            if ($rolesAfectados !== []) {
                DB::table('rol')->whereIn('idrol', array_keys($rolesAfectados))->increment('version_permisos');
            }
        });
    }

    public function down(): void
    {
        throw new LogicException('Restaura el respaldo anterior para recuperar la estructura de Operación comercial.');
    }

    private function permisosOrigen(?object $origen): \Illuminate\Support\Collection
    {
        if ($origen) {
            return DB::table('permisos as p')
                ->join('rol_capacidad as rc', 'rc.id_rol', '=', 'p.rolid')
                ->where('p.moduloid', $origen->idmodulo)
                ->where('rc.capacidad', $origen->capacidad_base)
                ->get(['p.rolid', 'p.r', 'rc.alcance']);
        }

        $codigos = array_keys(self::PLAN);
        $permisos = DB::table('permisos as p')
            ->join('modulo as m', 'm.idmodulo', '=', 'p.moduloid')
            ->join('rol_capacidad as rc', function ($join) use ($codigos) {
                $join->on('rc.id_rol', '=', 'p.rolid')
                    ->on('rc.capacidad', '=', 'm.capacidad_base')
                    ->whereIn('rc.capacidad', $codigos);
            })
            ->whereIn('m.codigo', $codigos)
            ->orderBy('p.rolid')
            ->orderByRaw("CASE WHEN rc.alcance = 'global' THEN 0 ELSE 1 END")
            ->orderBy('rc.alcance')
            ->orderBy('rc.capacidad')
            ->orderBy('m.codigo')
            ->get(['p.rolid', 'p.r', 'rc.alcance'])
            ->unique('rolid')
            ->values();
        if ($permisos->isEmpty()) {
            $admin = DB::table('rol')->where('codigo', 'administrador')->first();
            if ($admin) {
                $permisos = collect([(object) ['rolid' => $admin->idrol, 'r' => 1, 'alcance' => 'global']]);
            }
        }

        return $permisos;
    }
};
