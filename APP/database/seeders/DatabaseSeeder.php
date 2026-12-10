<?php

namespace Database\Seeders;

use App\Models\Institucion;
use App\Models\MenuItem;
use App\Models\Modulo;
use App\Models\Parametro;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Terminal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $org = Institucion::orderBy('id_institucion')->first()
                ?? Institucion::create(['codigo' => 'NARA', 'nombre' => 'NaraServices', 'razon_social' => 'Organización de prueba', 'email' => 'contacto@example.test']);
            foreach (['CENTRAL' => 'Casa matriz', 'NORTE' => 'Sucursal Norte'] as $codigo => $nombre) {
                $branch = Sucursal::firstOrCreate(['id_institucion' => $org->getKey(), 'codigo' => $codigo], ['nombre' => $nombre, 'direccion' => 'Dirección por configurar']);
                Terminal::firstOrCreate(['id_sucursal' => $branch->id, 'codigo' => 'T01'], ['nombre' => 'Terminal administrativa 1']);
            }
            $roles = [];
            foreach (['administrador' => 'Administrador', 'cajero' => 'Cajero', 'bodeguero' => 'Bodeguero', 'usuario' => 'Usuario', 'operador-sucursal' => 'Operador de sucursal'] as $codigo => $nombre) {
                $roles[$codigo] = Rol::firstOrCreate(['codigo' => $codigo], ['nombrerol' => $nombre, 'descripcion' => 'Perfil administrativo de la primera entrega']);
            }
            $parents = [];
            foreach (config('plantilla.modules') as $code => $module) {
                $soloConsulta = $module['consulta'] ?? false;
                if ($soloConsulta) {
                    DB::table('capacidad')->insertOrIgnore(['codigo' => $module['capacidad'], 'descripcion' => $module['titulo'], 'activo' => true]);
                } else {
                    DB::table('capacidad')->updateOrInsert(['codigo' => $module['capacidad']], ['descripcion' => $module['capacidad'] === 'staff' ? 'Gestión de empleados' : $module['capacidad'], 'activo' => true]);
                }
                $m = Modulo::firstOrCreate(['codigo' => $code], ['titulo' => $module['titulo'], 'capacidad_base' => $module['capacidad'], 'ruta_nombre' => $code.'.index']);
                $parent = $parents[$module['grupo']] ??= MenuItem::firstOrCreate(['titulo' => $module['grupo'], 'parent_id' => null], ['orden' => count($parents) * 10]);
                MenuItem::firstOrCreate(['modulo_id' => $m->getKey()], ['titulo' => $module['titulo'], 'parent_id' => $parent->getKey(), 'ruta_nombre' => $code.'.index', 'orden' => $m->getKey() * 10]);
                // firstOrCreate mantiene las modificaciones administrativas al repetir el seeder.
                if (! DB::table('permisos')->where('rolid', $roles['administrador']->getKey())->where('moduloid', $m->getKey())->exists()) {
                    DB::table('permisos')->insert(['rolid' => $roles['administrador']->getKey(), 'moduloid' => $m->getKey(), 'r' => true, 'w' => ! $soloConsulta, 'u' => ! $soloConsulta, 'd' => ! $soloConsulta]);
                }
                DB::table('rol_capacidad')->insertOrIgnore(['id_rol' => $roles['administrador']->getKey(), 'capacidad' => $module['capacidad'], 'alcance' => 'global']);
                if ($soloConsulta) {
                    continue;
                }
                foreach (['usuario', 'operador-sucursal'] as $roleCode) {
                    $allowed = $code === 'dashboard' || ($roleCode === 'operador-sucursal' && in_array($code, ['sucursales', 'terminales', 'parametros'], true));
                    DB::table('permisos')->insertOrIgnore(['rolid' => $roles[$roleCode]->getKey(), 'moduloid' => $m->getKey(), 'r' => $allowed, 'w' => 0, 'u' => $roleCode === 'operador-sucursal' && $code === 'parametros', 'd' => 0]);
                    if ($allowed) {
                        DB::table('rol_capacidad')->insertOrIgnore(['id_rol' => $roles[$roleCode]->getKey(), 'capacidad' => $module['capacidad'], 'alcance' => 'sucursal']);
                    }
                }
            }
            DB::table('capacidad')->updateOrInsert(['codigo' => 'configuration.approve'], ['descripcion' => 'Aprobar parámetros institucionales protegidos', 'activo' => true]);
            DB::table('rol_capacidad')->insertOrIgnore(['id_rol' => $roles['administrador']->getKey(), 'capacidad' => 'configuration.approve', 'alcance' => 'global']);
            DB::table('rol_capacidad')->insertOrIgnore(['id_rol' => $roles['administrador']->getKey(), 'capacidad' => 'staff.credential', 'alcance' => 'global']);
            foreach (config('plantilla.parameters') as $clave => $def) {
                Parametro::firstOrCreate(['id_institucion' => $org->getKey(), 'id_sucursal' => null, 'clave' => $clave], [
                    'grupo' => explode('.', $clave)[0], 'tipo_dato' => $def['tipo'], 'valor' => $def['default'],
                    'permite_sobrescritura' => $def['override'], 'protegido' => $def['protected'],
                ]);
            }
            $year = (int) date('Y');
            DB::table('gestion')->insertOrIgnore(['gestion' => $year, 'fecha_inicio' => "$year-01-01", 'fecha_fin' => "$year-12-31", 'descripcion' => 'Gestión administrativa']);
            foreach (Sucursal::all() as $branch) {
                DB::table('gestion_sucursal')->insertOrIgnore(['id_sucursal' => $branch->id, 'gestion' => $year]);
                DB::table('correlativo')->insertOrIgnore(['id_sucursal' => $branch->id, 'gestion' => $year, 'clave' => 'PRUEBA_ADMINISTRATIVA', 'ultimo' => 0]);
            }

            // Catalogos de estados: insertOrIgnore respeta cambios hechos por el administrador.
            DB::table('pedido_estado')->insertOrIgnore([
                ['codigo' => 'pendiente', 'nombre' => 'Pendiente', 'descripcion' => 'Pedido registrado, aun no confirmado', 'color' => '#6B7280', 'orden' => 1, 'es_inicial' => 1, 'es_final' => 0, 'permite_recojo' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'confirmado', 'nombre' => 'Confirmado', 'descripcion' => 'Pedido confirmado y con stock comprometido', 'color' => '#2563EB', 'orden' => 2, 'es_inicial' => 0, 'es_final' => 0, 'permite_recojo' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'listo', 'nombre' => 'Listo para recoger', 'descripcion' => 'Pedido preparado para entrega', 'color' => '#D97706', 'orden' => 3, 'es_inicial' => 0, 'es_final' => 0, 'permite_recojo' => 1, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'recogido', 'nombre' => 'Recogido', 'descripcion' => 'Pedido entregado al cliente', 'color' => '#16A34A', 'orden' => 4, 'es_inicial' => 0, 'es_final' => 1, 'permite_recojo' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'no_recogido', 'nombre' => 'No recogido', 'descripcion' => 'Pedido no retirado en la fecha programada', 'color' => '#DC2626', 'orden' => 5, 'es_inicial' => 0, 'es_final' => 0, 'permite_recojo' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'cancelado', 'nombre' => 'Cancelado', 'descripcion' => 'Pedido cancelado', 'color' => '#991B1B', 'orden' => 6, 'es_inicial' => 0, 'es_final' => 1, 'permite_recojo' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'entregado', 'nombre' => 'Entregado', 'descripcion' => 'Pedido entregado a domicilio', 'color' => '#059669', 'orden' => 7, 'es_inicial' => 0, 'es_final' => 1, 'permite_recojo' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
            ]);

            DB::table('pedido_pago_estado')->insertOrIgnore([
                ['codigo' => 'sin_pago', 'nombre' => 'Sin pago', 'descripcion' => 'El pedido no tiene pagos registrados', 'color' => '#6B7280', 'orden' => 1, 'es_final' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'pendiente', 'nombre' => 'Pendiente', 'descripcion' => 'Pago registrado pendiente de cobro', 'color' => '#D97706', 'orden' => 2, 'es_final' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'parcial', 'nombre' => 'Pago parcial', 'descripcion' => 'El pedido tiene un pago parcial', 'color' => '#2563EB', 'orden' => 3, 'es_final' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'pagado', 'nombre' => 'Pagado', 'descripcion' => 'El pedido esta pagado en su totalidad', 'color' => '#16A34A', 'orden' => 4, 'es_final' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'devuelto', 'nombre' => 'Devuelto', 'descripcion' => 'El pago fue devuelto al cliente', 'color' => '#DC2626', 'orden' => 5, 'es_final' => 1, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'cancelado', 'nombre' => 'Cancelado', 'descripcion' => 'El pago fue cancelado', 'color' => '#991B1B', 'orden' => 6, 'es_final' => 1, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
            ]);
        });
    }
}
