<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $now = now();
            $areas = [
                ['catalogo-productos', 'Catálogo maestro', 'Productos y presentaciones', 55, 10, null],
                ['abastecimiento', 'Compras', 'Órdenes de compra', 56, 10, null],
                ['proveedores', 'Compras', 'Proveedores', 56, 20, 'catalogo-productos'],
                ['almacen', 'Almacén', 'Recepciones', 57, 10, 'abastecimiento'],
                ['inventario', 'Inventario', 'Existencias, lotes y kardex', 60, 10, 'catalogo-productos'],
            ];
            $roles = [];
            foreach ($areas as [$codigo, $grupo, $titulo, $orden, $posicion, $origen]) {
                $ruta = $codigo.'.index';
                DB::table('capacidad')->insertOrIgnore(['codigo' => $codigo, 'descripcion' => $titulo, 'activo' => true]);
                DB::table('modulo')->insertOrIgnore([
                    'codigo' => $codigo, 'titulo' => $titulo, 'capacidad_base' => $codigo, 'ruta_nombre' => $ruta,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $modulo = DB::table('modulo')->where('codigo', $codigo)->first();
                DB::table('modulo')->where('idmodulo', $modulo->idmodulo)->update(['titulo' => $titulo, 'updated_at' => $now]);

                $padre = DB::table('menu_item')->whereNull('modulo_id')->whereNull('parent_id')->where('titulo', $grupo)->value('idmenu_item')
                    ?? DB::table('menu_item')->insertGetId(['titulo' => $grupo, 'orden' => $orden, 'created_at' => $now, 'updated_at' => $now], 'idmenu_item');
                $menu = ['parent_id' => $padre, 'titulo' => $titulo, 'ruta_nombre' => $ruta, 'orden' => $posicion, 'updated_at' => $now];
                $entradas = DB::table('menu_item')->where('modulo_id', $modulo->idmodulo);
                if ($entradas->exists()) {
                    $entradas->update($menu);
                } else {
                    DB::table('menu_item')->insert($menu + ['modulo_id' => $modulo->idmodulo, 'created_at' => $now]);
                }

                if ($origen) {
                    array_push($roles, ...$this->conservarPermisos($origen, $modulo, $codigo === 'inventario'));
                }
            }
            if ($roles !== []) {
                DB::table('rol')->whereIn('idrol', array_unique($roles))->increment('version_permisos');
            }
        });
    }

    private function conservarPermisos(string $origen, object $destino, bool $consulta): array
    {
        $modulo = DB::table('modulo')->where('codigo', $origen)->first();
        if (! $modulo || ! $modulo->status || ! $modulo->implemented) {
            return [];
        }
        $permisos = DB::table('permisos as p')
            ->join('rol_capacidad as rc', 'rc.id_rol', '=', 'p.rolid')
            ->join('capacidad as c', 'c.codigo', '=', 'rc.capacidad')
            ->where('p.moduloid', $modulo->idmodulo)->where('rc.capacidad', $modulo->capacidad_base)
            ->where('p.r', true)->where('c.activo', true)
            ->select('p.rolid', 'p.w', 'p.u', 'p.d', 'rc.alcance')->get();

        $roles = [];
        foreach ($permisos as $permiso) {
            if ($consulta && $permiso->alcance === 'propio') {
                continue;
            }
            DB::table('permisos')->insertOrIgnore([
                'rolid' => $permiso->rolid, 'moduloid' => $destino->idmodulo, 'r' => true,
                'w' => ! $consulta && $permiso->w, 'u' => ! $consulta && $permiso->u, 'd' => ! $consulta && $permiso->d,
            ]);
            DB::table('rol_capacidad')->insertOrIgnore([
                'id_rol' => $permiso->rolid, 'capacidad' => $destino->capacidad_base, 'alcance' => $permiso->alcance,
            ]);
            $roles[] = $permiso->rolid;
        }

        return $roles;
    }

    public function down(): void
    {
        throw new LogicException('Restaura el respaldo anterior para recuperar la distribución original de módulos y permisos.');
    }
};
