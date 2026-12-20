<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatosPruebaInventarioSeeder extends Seeder
{
    /**
     * Datos de PRUEBA para probar el módulo nuevo "Inventario y Almacén".
     * Inserta solo datos (no estructura). Seguro de re-ejecutar.
     *
     * Incluye:
     * - Ajuste de rutas del menú/módulos de inventario/abastecimiento al módulo nuevo aislado (inventario-almacen.*)
     * - Proveedor de prueba
     * - Categorías, productos y presentaciones de prueba
     */
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();

            // 1) Alinear módulos/menú existentes (creados por DatabaseSeeder) al módulo nuevo aislado.
            $map = [
                'inventario' => ['ruta' => 'inventario-almacen.stock', 'titulo' => 'Stock', 'menu' => 'Stock', 'orden' => 10],
                'abastecimiento' => ['ruta' => 'inventario-almacen.compras.index', 'titulo' => 'Compras y recepciones', 'menu' => 'Compras y recepciones', 'orden' => 20],
                'almacen' => ['ruta' => 'inventario-almacen.alertas', 'titulo' => 'Alertas', 'menu' => 'Alertas', 'orden' => 30],
                'proveedores' => ['ruta' => 'inventario-almacen.proveedores.index', 'titulo' => 'Proveedores', 'menu' => 'Proveedores', 'orden' => 40],
            ];

            foreach ($map as $codigo => $cfg) {
                DB::table('modulo')->where('codigo', $codigo)->update([
                    'ruta_nombre' => $cfg['ruta'],
                    'status' => true,
                    'implemented' => true,
                    'updated_at' => $now,
                ]);

                $moduloId = DB::table('modulo')->where('codigo', $codigo)->value('idmodulo');
                if ($moduloId) {
                    DB::table('menu_item')->where('modulo_id', $moduloId)->update([
                        'ruta_nombre' => $cfg['ruta'],
                        'titulo' => $cfg['menu'],
                        'visible' => true,
                        'status' => true,
                        'implemented' => true,
                        'orden' => $cfg['orden'],
                        'updated_at' => $now,
                    ]);
                }
            }

            // Agrupar bajo un solo padre "Inventario y Almacén" (si ya existe el padre por seeder/config).
            $parentId = DB::table('menu_item')
                ->whereNull('parent_id')
                ->whereIn('titulo', ['Inventario y Almacén', 'Inventario y Almacén', 'Compras', 'Almacén', 'Almacén', 'Inventario'])
                ->orderByRaw("CASE WHEN titulo IN ('Inventario y Almacén','Inventario y Almacén') THEN 0 ELSE 1 END")
                ->value('idmenu_item');

            if (! $parentId) {
                $parentId = DB::table('menu_item')->insertGetId([
                    'parent_id' => null,
                    'modulo_id' => null,
                    'titulo' => 'Inventario y Almacén',
                    'ruta_nombre' => null,
                    'orden' => 16,
                    'visible' => true,
                    'status' => true,
                    'implemented' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('menu_item')->where('idmenu_item', $parentId)->update([
                    'titulo' => 'Inventario y Almacén',
                    'ruta_nombre' => null,
                    'visible' => true,
                    'status' => true,
                    'implemented' => true,
                    'orden' => 16,
                    'updated_at' => $now,
                ]);
            }

            foreach (['inventario', 'abastecimiento', 'almacen', 'proveedores'] as $codigo) {
                $moduloId = DB::table('modulo')->where('codigo', $codigo)->value('idmodulo');
                if ($moduloId) {
                    DB::table('menu_item')->where('modulo_id', $moduloId)->update([
                        'parent_id' => $parentId,
                        'updated_at' => $now,
                    ]);
                }
            }

            // 2) Proveedor de prueba
            if (! DB::table('proveedor')->where('ruc', '20123456789')->exists()) {
                DB::table('proveedor')->insert([
                    'ruc' => '20123456789',
                    'razon_social' => 'Proveedor Demo SAC',
                    'nombre_contacto' => 'Contacto Demo',
                    'telefono' => '999888777',
                    'correo' => 'proveedor.demo@example.test',
                    'direccion' => 'Av. Prueba 123',
                    'activo' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 3) Categorías
            foreach ([
                ['nombre' => 'Bebidas', 'descripcion' => 'Categoría de prueba'],
                ['nombre' => 'Abarrotes', 'descripcion' => 'Categoría de prueba'],
                ['nombre' => 'Limpieza', 'descripcion' => 'Categoría de prueba'],
                ['nombre' => 'Lácteos', 'descripcion' => 'Categoría de prueba'],
            ] as $cat) {
                $exists = DB::table('categoria')->where('nombre', $cat['nombre'])->exists();
                if (! $exists) {
                    DB::table('categoria')->insert($cat + ['activo' => true, 'created_at' => $now, 'updated_at' => $now]);
                }
            }

            $cat = DB::table('categoria')->pluck('id_categoria', 'nombre');

            // 4) Productos de prueba
            $productos = [
                ['codigo_barras' => '775000000001', 'nombre' => 'Agua Mineral 2L', 'cat' => 'Bebidas', 'compra' => 4.00, 'venta' => 6.00, 'lote' => 0, 'vence' => 0],
                ['codigo_barras' => '775000000002', 'nombre' => 'Gaseosa 3L', 'cat' => 'Bebidas', 'compra' => 8.00, 'venta' => 12.00, 'lote' => 0, 'vence' => 0],
                ['codigo_barras' => '775000000003', 'nombre' => 'Arroz 1kg', 'cat' => 'Abarrotes', 'compra' => 6.50, 'venta' => 8.50, 'lote' => 0, 'vence' => 0],
                ['codigo_barras' => '775000000004', 'nombre' => 'Aceite 1L', 'cat' => 'Abarrotes', 'compra' => 10.00, 'venta' => 14.00, 'lote' => 1, 'vence' => 1],
                ['codigo_barras' => '775000000005', 'nombre' => 'Detergente 1L', 'cat' => 'Limpieza', 'compra' => 9.00, 'venta' => 13.00, 'lote' => 1, 'vence' => 0],
                ['codigo_barras' => '775000000006', 'nombre' => 'Leche UHT 1L', 'cat' => 'Lácteos', 'compra' => 5.50, 'venta' => 7.50, 'lote' => 1, 'vence' => 1],
            ];

            foreach ($productos as $p) {
                if (DB::table('producto')->where('codigo_barras', $p['codigo_barras'])->exists()) {
                    continue;
                }
                DB::table('producto')->insert([
                    'codigo_barras' => $p['codigo_barras'],
                    'nombre' => $p['nombre'],
                    'descripcion' => 'Producto de prueba para módulo Inventario y Almacén',
                    'imagen_path' => null,
                    'id_categoria' => $cat[$p['cat']] ?? null,
                    'id_proveedor_preferente' => null,
                    'precio_compra' => $p['compra'],
                    'precio_venta' => $p['venta'],
                    'activo' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'eliminado_en' => null,
                    'unidad_base' => 'unidad',
                    'requiere_lote' => $p['lote'],
                    'requiere_vencimiento' => $p['vence'],
                    'publicado_web' => false,
                ]);
            }

            // 5) Presentaciones
            $presentaciones = [
                ['codigo' => '775000000001', 'nombre' => 'Unidad', 'unidades' => 1.000, 'modo' => 'automatico', 'precio' => null, 'umbral' => null, 'descuento' => 0],
                ['codigo' => '775000000001', 'nombre' => 'Pack x6', 'unidades' => 6.000, 'modo' => 'volumen', 'precio' => null, 'umbral' => 6.000, 'descuento' => 5],
                ['codigo' => '775000000002', 'nombre' => 'Unidad', 'unidades' => 1.000, 'modo' => 'automatico', 'precio' => null, 'umbral' => null, 'descuento' => 0],
                ['codigo' => '775000000003', 'nombre' => 'Unidad', 'unidades' => 1.000, 'modo' => 'automatico', 'precio' => null, 'umbral' => null, 'descuento' => 0],
                ['codigo' => '775000000003', 'nombre' => 'Paquete x12', 'unidades' => 12.000, 'modo' => 'volumen', 'precio' => null, 'umbral' => 12.000, 'descuento' => 4],
                ['codigo' => '775000000004', 'nombre' => 'Unidad', 'unidades' => 1.000, 'modo' => 'automatico', 'precio' => null, 'umbral' => null, 'descuento' => 0],
                ['codigo' => '775000000004', 'nombre' => 'Caja x12', 'unidades' => 12.000, 'modo' => 'volumen', 'precio' => null, 'umbral' => 12.000, 'descuento' => 6],
                ['codigo' => '775000000005', 'nombre' => 'Unidad', 'unidades' => 1.000, 'modo' => 'automatico', 'precio' => null, 'umbral' => null, 'descuento' => 0],
                ['codigo' => '775000000006', 'nombre' => 'Unidad', 'unidades' => 1.000, 'modo' => 'automatico', 'precio' => null, 'umbral' => null, 'descuento' => 0],
                ['codigo' => '775000000006', 'nombre' => 'Fardo x12', 'unidades' => 12.000, 'modo' => 'volumen', 'precio' => null, 'umbral' => 12.000, 'descuento' => 5],
            ];

            foreach ($presentaciones as $pp) {
                $productoId = DB::table('producto')->where('codigo_barras', $pp['codigo'])->value('id_producto');
                if (! $productoId) {
                    continue;
                }
                $exists = DB::table('producto_presentacion')
                    ->where('id_producto', $productoId)
                    ->where('nombre', $pp['nombre'])
                    ->exists();
                if ($exists) {
                    continue;
                }

                $row = [
                    'id_producto' => $productoId,
                    'nombre' => $pp['nombre'],
                    'unidades_por_presentacion' => $pp['unidades'],
                    'modo' => $pp['modo'],
                    'precio' => $pp['precio'],
                    'umbral' => $pp['umbral'],
                    'descuento_pct' => $pp['descuento'],
                    'activo' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                // Compatibilidad: algunas BD tienen codigo_barras en presentaciones
                if (DB::getSchemaBuilder()->hasColumn('producto_presentacion', 'codigo_barras')) {
                    $row['codigo_barras'] = null;
                }
                DB::table('producto_presentacion')->insert($row);
            }
        });
    }
}
