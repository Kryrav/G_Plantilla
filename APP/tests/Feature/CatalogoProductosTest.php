<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogoProductosTest extends TestCase
{
    use RefreshDatabase;

    private const RUTA = '/catalogo-productos';

    protected function beforeRefreshingDatabase(): void
    {
        $database = DB::connection()->getDatabaseName();
        if (DB::getDriverName() === 'mysql' && ($database !== getenv('CATALOGO_TEST_DB')
            || ! preg_match('/^codex_cat_limpia_\d{8}_\d{6}_[a-f0-9]{6}$/D', $database))) {
            throw new \LogicException('Las pruebas del catálogo requieren una base MySQL de ensayo explícita.');
        }
    }

    public function test_catalog_registers_valid_records_and_preserves_lifecycle_and_audit(): void
    {
        $this->seed();
        $this->actingAs($this->usuario('administrador'));
        $this->get(self::RUTA.'/productos/nuevo')->assertOk()->assertSee('Unidad base');
        $this->post(self::RUTA.'/categorias', ['nombre' => 'Alimentos'])->assertRedirect();
        $this->post(self::RUTA.'/unidades', ['codigo' => 'bolsa', 'nombre' => 'Bolsa', 'simbolo' => 'bls'])->assertRedirect();
        $this->post(self::RUTA.'/proveedores', ['razon_social' => 'Proveedor piloto', 'ruc' => 'NIT-001'])->assertRedirect();
        $this->post(self::RUTA.'/proveedores', ['razon_social' => 'Duplicado', 'ruc' => 'NIT-001'])->assertSessionHasErrors('ruc');

        $categoria = DB::table('categoria')->where('nombre', 'Alimentos')->value('id_categoria');
        $proveedor = DB::table('proveedor')->where('ruc', 'NIT-001')->value('id_proveedor');
        $producto = [
            'nombre' => 'Arroz de prueba', 'codigo_barras' => 'TEST-ARROZ', 'id_categoria' => $categoria,
            'id_proveedor_preferente' => $proveedor, 'unidad_base' => 'bolsa', 'precio_compra' => '4.10', 'precio_venta' => '6.49',
            'requiere_lote' => 0, 'requiere_vencimiento' => 1, 'publicado_web' => 0,
        ];
        $this->post(self::RUTA.'/productos', array_replace($producto, ['unidad_base' => 'inventada']))->assertSessionHasErrors('unidad_base');
        $this->post(self::RUTA.'/productos', $producto)->assertRedirect();
        $id = DB::table('producto')->where('codigo_barras', 'TEST-ARROZ')->value('id_producto');
        $this->assertDatabaseHas('producto', ['id_producto' => $id, 'unidad_base' => 'bolsa', 'requiere_lote' => 1, 'requiere_vencimiento' => 1]);
        $this->assertDatabaseHas('stock_actual', [
            'id_producto' => $id,
            'id_sucursal' => Sucursal::where('codigo', 'CENTRAL')->value('id'),
            'cantidad_disponible' => 0,
        ]);
        $this->get(self::RUTA.'?q=TEST-ARROZ')->assertOk()->assertSee('Arroz de prueba');
        $this->get(self::RUTA.'?q=sin-resultados')->assertOk()->assertDontSee('Arroz de prueba');
        $this->get(self::RUTA."/presentaciones/nuevo?producto={$id}")->assertOk()->assertSee('Arroz de prueba');

        $presentacion = ['id_producto' => $id, 'nombre' => 'Caja 12', 'unidades_por_presentacion' => '12.000', 'modo' => 'independiente'];
        $this->post(self::RUTA.'/presentaciones', $presentacion)->assertSessionHasErrors('precio');
        $this->post(self::RUTA.'/presentaciones', $presentacion + ['precio' => '49.90'])->assertRedirect();
        $this->post(self::RUTA.'/presentaciones', $presentacion + ['precio' => '25.00'])->assertSessionHasErrors('nombre');
        $p = DB::table('producto_presentacion')->where('id_producto', $id)->value('id');
        $this->put(self::RUTA."/presentaciones/{$p}", [
            'nombre' => 'Caja 12', 'unidades_por_presentacion' => '12', 'modo' => 'volumen', 'umbral' => '3', 'descuento_pct' => '5.50',
        ])->assertRedirect();
        $this->assertDatabaseHas('producto_presentacion', ['id' => $p, 'modo' => 'volumen', 'precio' => null, 'umbral' => 3]);
        $this->get(self::RUTA."?seccion=presentaciones&producto=$id")->assertOk()->assertSee('Caja 12');

        $this->patch(self::RUTA."/categorias/{$categoria}/estado", ['activo' => 0])->assertSessionHasErrors('activo');
        $this->patch(self::RUTA."/productos/{$id}/estado", ['activo' => 0])->assertRedirect();
        $this->patch(self::RUTA."/categorias/{$categoria}/estado", ['activo' => 0])->assertRedirect();
        $this->patch(self::RUTA."/productos/{$id}/estado", ['activo' => 1])->assertSessionHasErrors('id_categoria');
        $this->patch(self::RUTA."/categorias/{$categoria}/estado", ['activo' => 1])->assertRedirect();
        $this->patch(self::RUTA."/productos/{$id}/estado", ['activo' => 1])->assertRedirect();
        $this->assertDatabaseHas('auditoria_operacion', ['operacion' => 'catalogo.activar', 'referencia' => 'producto:'.$id]);
        $this->assertDatabaseCount('movimiento_inventario', 0);
    }

    public function test_product_sale_price_must_cover_the_reference_cost(): void
    {
        $this->seed();
        $this->actingAs($this->usuario('administrador'));
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Productos con costo referencial'], 'id_categoria');
        $producto = [
            'nombre' => 'Bebida con costo referencial', 'id_categoria' => $categoria, 'unidad_base' => 'unidad',
            'precio_compra' => '12.50', 'precio_venta' => '12.50', 'requiere_lote' => 0, 'requiere_vencimiento' => 0,
            'publicado_web' => 0,
        ];
        $mensaje = 'El precio de venta debe ser igual o mayor al costo referencial.';
        $this->post(self::RUTA.'/productos', array_replace($producto, ['precio_venta' => '12.49']))
            ->assertSessionHasErrors(['precio_venta' => $mensaje]);
        $this->assertDatabaseMissing('producto', ['nombre' => $producto['nombre']]);

        $this->post(self::RUTA.'/productos', $producto)->assertSessionHasNoErrors()->assertRedirect(self::RUTA);
        $id = DB::table('producto')->where('nombre', $producto['nombre'])->value('id_producto');
        $this->put(self::RUTA.'/productos/'.$id, array_replace($producto, ['precio_compra' => '12.51']))
            ->assertSessionHasErrors(['precio_venta' => $mensaje]);
        $this->assertDatabaseHas('producto', ['id_producto' => $id, 'precio_compra' => '12.50', 'precio_venta' => '12.50']);
        $this->assertDatabaseCount('historial_precio_catalogo', 1);
    }

    public function test_product_creation_modal_reopens_with_validation_errors_and_old_input(): void
    {
        $this->seed();
        $this->actingAs($this->usuario('administrador'));
        $ruta = route('catalogo-productos.create', ['entidad' => 'productos', 'estado' => 'activo']);
        $this->from($ruta)->post(self::RUTA.'/productos', ['nombre' => 'Nombre conservado'])
            ->assertRedirect($ruta)
            ->assertSessionHasErrors('id_categoria')
            ->assertSessionHasInput('nombre', 'Nombre conservado');
    }

    public function test_inventory_is_local_to_the_assigned_branch_and_products_keep_their_base_unit(): void
    {
        $this->seed();
        $admin = $this->usuario('administrador');
        $this->actingAs($admin);
        $central = Sucursal::where('codigo', 'CENTRAL')->value('id');
        $norte = Sucursal::where('codigo', 'NORTE')->value('id');
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Inventario de ensayo'], 'id_categoria');

        $productos = [];
        foreach ([$central => 'Producto CENTRAL', $norte => 'Producto NORTE'] as $id => $nombre) {
            $producto = DB::table('producto')->insertGetId(['nombre' => $nombre, 'id_categoria' => $categoria], 'id_producto');
            $productos[$id] = $producto;
            $lote = DB::table('lote_inventario')->insertGetId([
                'id_producto' => $producto, 'id_sucursal' => $id, 'codigo_lote' => 'LOTE-'.$id,
            ], 'id_lote');
            DB::table('movimiento_inventario')->insert([
                'id_producto' => $producto, 'id_sucursal' => $id, 'id_lote' => $lote, 'id_persona' => $admin->getKey(),
                'tipo' => 'ajuste_entrada', 'cantidad' => 5, 'referencia' => 'AJUSTE-'.$id,
            ]);
        }
        DB::table('stock_actual')->where('id_sucursal', $central)->where('id_producto', $productos[$central])
            ->update(['stock_minimo' => 10]);
        DB::table('stock_actual')->where('id_sucursal', $norte)->where('id_producto', $productos[$norte])
            ->update(['stock_minimo' => 10]);

        foreach (['stock', 'lotes', 'kardex'] as $seccion) {
            $this->get(self::RUTA.'?seccion='.$seccion)->assertOk()->assertSee('Producto CENTRAL')->assertDontSee('Producto NORTE');
        }
        $this->get(self::RUTA)->assertOk()->assertSee('Producto CENTRAL')->assertDontSee('Producto NORTE')
            ->assertViewHas('sucursalCatalogo', fn (Sucursal $sucursal) => $sucursal->id === $central)
            ->assertViewHas('resumenProductos', fn (array $resumen) => $resumen['bajo_stock'] === 1);
        $this->get(self::RUTA.'?por_pagina=10')->assertOk()->assertSee('Producto CENTRAL')
            ->assertDontSee('Producto NORTE')->assertViewHas('registros', fn ($registros) => $registros->perPage() === 10)
            ->assertViewHas('resumenProductos', fn (array $resumen) => $resumen['total'] === 1);
        $this->get(self::RUTA.'?stock=bajo')->assertOk()->assertSee('Producto CENTRAL')->assertDontSee('Producto NORTE');
        $this->get(self::RUTA.'?sucursal='.$norte)->assertOk()->assertSee('Producto CENTRAL')->assertDontSee('Producto NORTE');

        $admin->sucursales()->attach($norte, ['activo' => true]);
        $this->withSession(['sucursal_id' => $norte])->get(self::RUTA)->assertOk()
            ->assertSee('Producto NORTE')->assertDontSee('Producto CENTRAL');
        $this->withSession(['sucursal_id' => $central]);
        $this->get(self::RUTA.'?seccion=kardex&tipo=salida')->assertOk()->assertDontSee('Producto CENTRAL');
        $ficha = $this->get(self::RUTA.'/'.$productos[$central])->assertOk()
            ->assertSee('Inventario en Casa matriz')->assertSee('5,000 unidad');
        foreach (['stock', 'lotes', 'kardex'] as $seccion) {
            $link = route('inventario.index', ['seccion' => $seccion, 'producto' => $productos[$central]]);
            $ficha->assertSee(e($link), false);
            $this->get($link)->assertOk()->assertSee('Producto CENTRAL');
            $this->get(route('inventario.index', ['seccion' => $seccion, 'producto' => $productos[$norte]]))->assertOk()
                ->assertDontSee('Producto CENTRAL')->assertDontSee('Producto NORTE');
        }
        $this->put(self::RUTA.'/productos/'.$productos[$central], [
            'nombre' => 'Producto CENTRAL', 'id_categoria' => $categoria, 'unidad_base' => 'kg',
            'precio_compra' => 1, 'precio_venta' => 2, 'requiere_lote' => 0, 'requiere_vencimiento' => 0, 'publicado_web' => 0,
        ])->assertSessionHasErrors('unidad_base');
        $this->assertDatabaseHas('producto', ['id_producto' => $productos[$central], 'unidad_base' => 'unidad']);
    }

    public function test_read_only_and_branch_scopes_cannot_write_the_shared_catalog(): void
    {
        $this->seed();
        $usuario = $this->usuario('operador-sucursal');
        $this->actingAs($usuario)->get(self::RUTA)->assertForbidden();
        $modulo = DB::table('modulo')->where('codigo', 'catalogo-productos')->value('idmodulo');
        DB::table('rol_capacidad')->insert(['id_rol' => $usuario->id_rol, 'capacidad' => 'catalogo-productos', 'alcance' => 'sucursal']);
        DB::table('permisos')->insert(['rolid' => $usuario->id_rol, 'moduloid' => $modulo, 'r' => true, 'w' => true]);
        $this->get(self::RUTA)->assertOk()->assertDontSee('Nuevo producto')->assertDontSee('name="sucursal"', false)
            ->assertDontSee('Stock vendible');
        $this->get(self::RUTA.'?stock=bajo')->assertForbidden();
        $this->get(self::RUTA.'/categorias/nuevo')->assertForbidden();
        $this->post(self::RUTA.'/categorias', ['nombre' => 'No autorizada'])->assertForbidden();
        $this->assertDatabaseMissing('categoria', ['nombre' => 'No autorizada']);
    }

    public function test_catalog_modules_have_independent_navigation_and_crud_permissions(): void
    {
        $this->seed();
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Base para presentación'], 'id_categoria');
        $producto = DB::table('producto')->insertGetId(['nombre' => 'Producto de referencia', 'id_categoria' => $categoria], 'id_producto');
        $modulos = [
            'catalogo-categorias' => ['operador-sucursal', 'categorias', 'categoria', 'id_categoria', ['nombre' => 'Temporada'], 'Nueva categoría'],
            'catalogo-unidades' => ['bodeguero', 'unidades', 'unidad_medida', 'id_unidad', ['codigo' => 'rollo-prueba', 'nombre' => 'Rollo', 'simbolo' => 'rl'], 'Nueva unidad'],
            'catalogo-presentaciones' => ['cajero', 'presentaciones', 'producto_presentacion', 'id', [
                'id_producto' => $producto, 'nombre' => 'Paquete de prueba', 'unidades_por_presentacion' => '5', 'modo' => 'automatico',
            ], 'Nueva presentación'],
        ];

        foreach ($modulos as $modulo => [$rol, $entidad, $tabla, $clave, $datos, $accion]) {
            $usuario = $this->usuario($rol);
            DB::table('rol_capacidad')->insert(['id_rol' => $usuario->id_rol, 'capacidad' => $modulo, 'alcance' => 'global']);
            DB::table('permisos')->updateOrInsert(
                ['rolid' => $usuario->id_rol, 'moduloid' => DB::table('modulo')->where('codigo', $modulo)->value('idmodulo')],
                ['r' => true, 'w' => true, 'u' => true, 'd' => true],
            );

            $this->flushSession();
            $this->actingAs($usuario);
            $this->get('/'.$modulo.'?seccion=productos')->assertOk()->assertSee($accion)->assertDontSee('Nuevo producto');
            $this->get(self::RUTA.'?seccion='.$entidad)->assertOk()->assertSee($accion);
            $this->get('/'.$modulo.'/nuevo')->assertOk();
            $indice = '/'.$modulo;
            $this->post($indice, $datos)->assertRedirect($indice.($entidad === 'presentaciones' ? '?producto='.$producto : ''));
            $id = DB::table($tabla)->where('nombre', $datos['nombre'])->value($clave);
            $this->get($indice.'/'.$id.'/editar')->assertOk()->assertSee($datos['nombre']);
            $edicion = array_diff_key($datos, ['codigo' => true, 'id_producto' => true]);
            $edicion['nombre'] .= ' editado';
            $this->put($indice.'/'.$id, $edicion)->assertSessionHasNoErrors()->assertRedirect();
            $this->patch($indice.'/'.$id.'/estado', ['activo' => false])->assertRedirect($indice);
            $this->assertDatabaseHas($tabla, [$clave => $id, 'nombre' => $edicion['nombre'], 'activo' => false]);
            $this->patch($indice.'/'.$id.'/estado', ['activo' => true])->assertRedirect($indice);
            $this->assertDatabaseHas($tabla, [$clave => $id, 'activo' => true]);
            if ($entidad === 'presentaciones') {
                $this->get('/'.$modulo.'/nuevo?producto='.$producto)->assertOk()->assertSee('Producto de referencia');
            }

            $panel = $this->get($indice)->assertOk()->assertSee('href="'.route($modulo.'.index').'"', false);
            foreach (array_diff(['catalogo-productos', ...array_keys($modulos)], [$modulo]) as $otro) {
                $panel->assertDontSee('href="'.route($otro.'.index').'"', false);
                $this->get('/'.$otro)->assertForbidden();
            }
            $this->post(self::RUTA.'/productos', [])->assertForbidden();
            $this->get(self::RUTA.'?seccion='.($entidad === 'categorias' ? 'unidades' : 'categorias'))->assertForbidden();
        }
    }

    public function test_product_photo_is_private_and_can_be_replaced_removed_or_kept_after_a_failure(): void
    {
        Storage::fake('product_photos');
        $this->seed();
        $admin = $this->usuario('administrador');
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Productos con foto'], 'id_categoria');
        $producto = [
            'nombre' => 'Producto con foto', 'id_categoria' => $categoria, 'unidad_base' => 'unidad',
            'precio_compra' => '3.50', 'precio_venta' => '5.00', 'requiere_lote' => 0,
            'requiere_vencimiento' => 0, 'publicado_web' => 0,
        ];
        $this->actingAs($admin);
        $this->post(self::RUTA.'/productos', $producto + ['foto' => UploadedFile::fake()->create('no-es-foto.svg', 1, 'image/svg+xml')])
            ->assertSessionHasErrors('foto');
        $this->post(self::RUTA.'/productos', $producto + ['foto' => UploadedFile::fake()->image('original.png', 1600, 1200)])
            ->assertSessionHasNoErrors()->assertRedirect(self::RUTA);

        $registro = DB::table('producto')->where('nombre', $producto['nombre'])->first();
        $foto = $registro->imagen_path;
        $id = $registro->id_producto;
        $fotos = Storage::disk('product_photos');
        $fotos->assertExists($foto);
        $this->assertNotSame('original.png', $foto);
        $this->assertSame([1200, 900], array_slice(getimagesize($fotos->path($foto)), 0, 2));
        $rutaFoto = route('catalogo-productos.foto', $id);
        $this->get($rutaFoto)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(self::RUTA)->assertOk()->assertSee('src="'.$rutaFoto.'"', false);

        $rutaEdicion = self::RUTA.'/productos/'.$id;
        $this->put($rutaEdicion, $producto)->assertRedirect(self::RUTA);
        $this->assertDatabaseHas('producto', ['id_producto' => $id, 'imagen_path' => $foto]);
        $this->put($rutaEdicion, array_replace($producto, ['unidad_base' => 'no-existe']) + ['foto' => UploadedFile::fake()->image('fallida.jpg')])
            ->assertSessionHasErrors('unidad_base');
        $this->assertSame([$foto], $fotos->allFiles());

        $this->put($rutaEdicion, $producto + ['quitar_foto' => '1', 'foto' => UploadedFile::fake()->image('conflicto.jpg')])
            ->assertSessionHasErrors('foto');
        $this->put($rutaEdicion, $producto + ['foto' => UploadedFile::fake()->image('nueva.jpg')])
            ->assertSessionHasNoErrors()->assertRedirect(self::RUTA);
        $nueva = DB::table('producto')->where('id_producto', $id)->value('imagen_path');
        $this->assertNotSame($foto, $nueva);
        $fotos->assertExists($nueva);
        $fotos->assertMissing($foto);

        $this->flushSession();
        $this->actingAs($this->usuario('operador-sucursal'))->get($rutaFoto)->assertForbidden();
        $this->flushSession();
        $this->actingAs($admin)->put($rutaEdicion, $producto + ['quitar_foto' => '1'])->assertRedirect(self::RUTA);
        $this->assertDatabaseHas('producto', ['id_producto' => $id, 'imagen_path' => null]);
        $fotos->assertMissing($nueva);
        $this->get($rutaFoto)->assertNotFound();
    }

    public function test_product_filters_combine_and_the_detail_link_keeps_the_results_page(): void
    {
        Storage::fake('product_photos');
        $this->seed();
        $this->actingAs($this->usuario('administrador'));
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Bebidas retiradas', 'activo' => false], 'id_categoria');
        $otraCategoria = DB::table('categoria')->insertGetId(['nombre' => 'Otra categoría'], 'id_categoria');
        $base = ['id_categoria' => $categoria, 'activo' => false];
        $foto = '93d9b145-5275-4905-b690-890e8cf1a04d.png';
        Storage::disk('product_photos')->put($foto, 'foto');

        DB::table('producto')->insert([
            ['nombre' => 'Bebida activa', 'imagen_path' => null, 'activo' => true] + $base,
            ['nombre' => 'Bebida de otra categoría', 'imagen_path' => null, 'id_categoria' => $otraCategoria] + $base,
            ['nombre' => 'Bebida con foto', 'imagen_path' => $foto] + $base,
        ]);
        foreach (range(1, 20) as $numero) {
            DB::table('producto')->insert(['nombre' => sprintf('Bebida de ensayo %02d', $numero)] + $base);
        }
        $id = DB::table('producto')->insertGetId(['nombre' => 'Bebida final', 'imagen_path' => ''] + $base, 'id_producto');

        $filtros = ['q' => 'Bebida', 'estado' => 'inactivo', 'categoria' => $categoria, 'foto' => 'sin'];
        $ruta = route('catalogo-productos.index', $filtros);

        DB::table('producto')->insert([
            'nombre' => 'Bebida eliminada', 'eliminado_en' => now(),
        ] + $base);
        DB::table('stock_actual')->insertUsing(['id_producto', 'id_sucursal'], DB::table('producto')
            ->select('id_producto')->selectRaw('? as id_sucursal', [Sucursal::where('codigo', 'CENTRAL')->value('id')])
            ->where('nombre', 'like', 'Bebida%'));
        $this->get($ruta)->assertOk()->assertSee('Bebidas retiradas')->assertSee('21 productos')
            ->assertViewHas('resumenProductos', fn (array $resumen) => array_intersect_key($resumen, array_flip([
                'total', 'activos', 'inactivos', 'sin_foto',
            ])) === ['total' => 24, 'activos' => 1, 'inactivos' => 23, 'sin_foto' => 23])
            ->assertDontSee('Bebida con foto')->assertDontSee('Bebida activa')->assertDontSee('Bebida de otra categoría');
        $this->get($ruta.'&page=2')->assertOk()->assertSee('Bebida final')->assertDontSee('Bebida de ensayo 01')
            ->assertSee(e(route('catalogo-productos.show', ['id' => $id] + $filtros + ['page' => 2])), false);
        $this->get(route('catalogo-productos.show', ['id' => $id] + $filtros + ['page' => 2]))
            ->assertOk()->assertSee('Bebida final')->assertSee('Sin foto')->assertSee(e($ruta.'&page=2'), false);
        $this->get(route('catalogo-productos.index', array_replace($filtros, ['foto' => 'con'])))
            ->assertOk()->assertSee('1 producto')->assertSee('Bebida con foto')->assertDontSee('Bebida final');
        $this->getJson(self::RUTA.'?foto=otro')->assertUnprocessable()->assertJsonValidationErrors('foto');
    }

    public function test_product_detail_can_be_read_without_edit_permission_and_respects_related_module_access(): void
    {
        Storage::fake('product_photos');
        $this->seed();
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Categoría de ficha'], 'id_categoria');
        $foto = '93d9b145-5275-4905-b690-890e8cf1a04d.png';
        Storage::disk('product_photos')->put($foto, 'foto');
        $id = DB::table('producto')->insertGetId([
            'nombre' => 'Producto para consulta', 'id_categoria' => $categoria, 'imagen_path' => $foto,
            'precio_venta' => '7.50', 'precio_compra' => '3.25', 'descripcion' => 'Descripción de catálogo',
        ], 'id_producto');
        $productoNorte = DB::table('producto')->insertGetId([
            'nombre' => 'Producto exclusivo de Norte', 'id_categoria' => $categoria,
        ], 'id_producto');
        DB::table('stock_actual')->insert([
            ['id_producto' => $id, 'id_sucursal' => Sucursal::where('codigo', 'CENTRAL')->value('id')],
            ['id_producto' => $productoNorte, 'id_sucursal' => Sucursal::where('codigo', 'NORTE')->value('id')],
        ]);
        DB::table('producto_presentacion')->insert([
            'id_producto' => $id, 'nombre' => 'Caja de consulta', 'unidades_por_presentacion' => 12,
            'modo' => 'independiente', 'precio' => '85.25',
        ]);

        $ruta = route('catalogo-productos.show', $id);
        $this->actingAs($this->usuario('administrador'))->get($ruta)->assertOk()
            ->assertSee('Categoría de ficha')->assertSee('Descripción de catálogo')->assertSee('Bs 7.50')->assertSee('Bs 3.25')
            ->assertSee('Editar producto')->assertSee('Caja de consulta')->assertSee('Bs 85.25')
            ->assertSee('src="'.route('catalogo-productos.foto', $id).'"', false);

        $lector = $this->usuario('operador-sucursal');
        $this->flushSession();
        $this->actingAs($lector)->get($ruta)->assertForbidden();
        foreach (['catalogo-productos', 'catalogo-presentaciones'] as $modulo) {
            DB::table('rol_capacidad')->updateOrInsert(
                ['id_rol' => $lector->id_rol, 'capacidad' => $modulo],
                ['alcance' => 'global'],
            );
            DB::table('permisos')->updateOrInsert(
                ['rolid' => $lector->id_rol, 'moduloid' => DB::table('modulo')->where('codigo', $modulo)->value('idmodulo')],
                ['r' => true, 'w' => false, 'u' => false, 'd' => false],
            );
            $ficha = $this->get($ruta)->assertOk()->assertSee('Bs 7.50')
                ->assertDontSee('Bs 3.25')->assertDontSee('Editar producto')->assertDontSee('Cambiar foto');
            if ($modulo === 'catalogo-productos') {
                $ficha->assertDontSee('Caja de consulta');
            } else {
                $ficha->assertSee('Caja de consulta')->assertSee('Bs 85.25');
            }
        }

        $this->get(self::RUTA)->assertOk()->assertSee('href="'.$ruta.'"', false)
            ->assertDontSee('Producto exclusivo de Norte')->assertDontSee('Stock vendible');
        $this->get(self::RUTA.'/productos/'.$id.'/editar')->assertForbidden();
        $this->get(self::RUTA.'/999999')->assertNotFound();
    }

    public function test_barcodes_are_unique_across_units_and_presentations_and_resolve_the_correct_package(): void
    {
        $this->seed();
        $this->actingAs($this->usuario('administrador'));
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Bebidas con código'], 'id_categoria');
        $producto = [
            'nombre' => 'Bebida 355 ml', 'id_categoria' => $categoria, 'codigo_barras' => '049000006346', 'unidad_base' => 'unidad',
            'precio_venta' => '6.50', 'precio_compra' => '4.00', 'requiere_lote' => 0, 'requiere_vencimiento' => 0, 'publicado_web' => 0,
        ];
        $this->post(self::RUTA.'/productos', $producto)->assertRedirect(self::RUTA);
        $id = DB::table('producto')->where('nombre', $producto['nombre'])->value('id_producto');
        $presentacion = ['id_producto' => $id, 'nombre' => 'Pack de 6', 'unidades_por_presentacion' => '6', 'modo' => 'independiente', 'precio' => '36.00'];
        $codigoPack = '000PACK-006';

        $this->post('/catalogo-presentaciones', $presentacion + ['codigo_barras' => $producto['codigo_barras']])
            ->assertSessionHasErrors('codigo_barras');
        $this->post('/catalogo-presentaciones', $presentacion + ['codigo_barras' => $codigoPack])
            ->assertSessionHasNoErrors()->assertRedirect('/catalogo-presentaciones?producto='.$id);
        $pack = DB::table('producto_presentacion')->where('nombre', $presentacion['nombre'])->value('id');
        $this->get('/catalogo-presentaciones?q='.$codigoPack)->assertOk()->assertSee($codigoPack);
        $this->get(self::RUTA.'/'.$id)->assertOk()->assertSee($codigoPack);

        $this->put(self::RUTA.'/productos/'.$id, array_replace($producto, ['codigo_barras' => $codigoPack]))
            ->assertSessionHasErrors('codigo_barras');
        $edicion = array_diff_key($presentacion, ['id_producto' => true]);
        $this->put('/catalogo-presentaciones/'.$pack, $edicion + ['codigo_barras' => $producto['codigo_barras']])
            ->assertSessionHasErrors('codigo_barras');
        $this->put('/catalogo-presentaciones/'.$pack, $edicion + ['codigo_barras' => $codigoPack])
            ->assertSessionHasNoErrors();

        $buscar = fn (string $codigo) => $this->getJson(route('pos.codigo', ['codigo' => $codigo]));
        $buscar($producto['codigo_barras'])->assertOk()->assertJsonPath('id_presentacion', null)->assertJsonPath('unidades_por_presentacion', '1');
        $buscar($codigoPack)->assertOk()->assertJsonPath('id_producto', $id)->assertJsonPath('id_presentacion', $pack)
            ->assertJsonPath('presentacion', 'Pack de 6')->assertJsonPath('precio_regular', (string) DB::table('producto_presentacion')->where('id', $pack)->value('precio'));
        $this->assertEquals(6, $buscar($codigoPack)->json('unidades_por_presentacion'));
        $buscar('PACK-006')->assertNotFound();

        $this->patch('/catalogo-presentaciones/'.$pack.'/estado', ['activo' => false])->assertRedirect();
        $buscar($codigoPack)->assertNotFound();
        $this->put('/catalogo-presentaciones/'.$pack, $edicion + ['codigo_barras' => ''])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('codigo_barra_catalogo', ['codigo' => $codigoPack]);

        try {
            DB::table('producto_presentacion')->where('id', $pack)->update(['codigo_barras' => $producto['codigo_barras']]);
            $this->fail('El índice común debe impedir que una importación reuse un código.');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseHas('producto_presentacion', ['id' => $pack, 'codigo_barras' => null]);
        }

        $this->flushSession();
        $this->actingAs($this->usuario('operador-sucursal'));
        $buscar($producto['codigo_barras'])->assertForbidden();
    }

    public function test_presentation_pricing_covers_reference_cost_and_keeps_legacy_records_editable(): void
    {
        $this->seed();
        $this->actingAs($this->usuario('administrador'));
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Precios por empaque'], 'id_categoria');
        $producto = DB::table('producto')->insertGetId([
            'id_categoria' => $categoria, 'nombre' => 'Lata de referencia', 'unidad_base' => 'unidad',
            'precio_compra' => '4.00', 'precio_venta' => '5.00',
        ], 'id_producto');
        $ruta = '/catalogo-presentaciones';
        $pack = [
            'id_producto' => $producto, 'nombre' => 'Paquete regular', 'unidades_por_presentacion' => '6',
            'modo' => 'independiente', 'precio' => '23.99',
        ];

        $this->post($ruta, $pack)->assertSessionHasErrors('precio');
        $this->post($ruta, array_replace($pack, ['precio' => '24.00']))->assertSessionHasNoErrors();
        $id = DB::table('producto_presentacion')->where('id_producto', $producto)->value('id');

        $volumen = [
            'nombre' => 'Paquete regular', 'unidades_por_presentacion' => '6', 'modo' => 'volumen',
            'umbral' => '3', 'descuento_pct' => '20.05',
        ];
        $this->put($ruta.'/'.$id, $volumen)->assertSessionHasErrors('descuento_pct');
        $this->put($ruta.'/'.$id, array_replace($volumen, ['descuento_pct' => '20.00']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('producto_presentacion', ['id' => $id, 'modo' => 'volumen', 'precio' => null, 'descuento_pct' => 20]);

        $this->post($ruta, array_replace($pack, [
            'nombre' => 'Paquete fuera de rango', 'modo' => 'automatico', 'unidades_por_presentacion' => '999999999999.999',
        ]))->assertSessionHasErrors('unidades_por_presentacion');

        DB::table('producto_presentacion')->where('id', $id)->update(['descuento_pct' => '20.05']);
        $this->put($ruta.'/'.$id, array_replace($volumen, ['nombre' => 'Paquete existente']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('producto_presentacion', ['id' => $id, 'nombre' => 'Paquete existente', 'descuento_pct' => 20.05]);

        $this->get($ruta.'?modo=volumen&producto='.$producto)->assertOk()->assertSee('Paquete existente');
        $this->get($ruta.'?modo=independiente&producto='.$producto)->assertOk()->assertDontSee('Paquete existente');
    }

    public function test_catalog_price_history_tracks_actual_changes_and_respects_cost_and_presentation_permissions(): void
    {
        $this->seed();
        $admin = $this->usuario('administrador');
        $this->actingAs($admin);
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Bebidas para historial'], 'id_categoria');
        $datos = [
            'nombre' => 'Lata de prueba', 'id_categoria' => $categoria, 'unidad_base' => 'unidad',
            'precio_compra' => '5.00', 'precio_venta' => '6.50', 'requiere_lote' => 0,
            'requiere_vencimiento' => 0, 'publicado_web' => 0,
        ];
        $this->post(self::RUTA.'/productos', $datos)->assertRedirect();
        $id = DB::table('producto')->where('nombre', $datos['nombre'])->value('id_producto');
        $datos['nombre'] = 'Lata de prueba 355 ml';
        $this->put(self::RUTA.'/productos/'.$id, $datos)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('historial_precio_catalogo', 1);
        $datos['precio_venta'] = '7.00';
        $this->put(self::RUTA.'/productos/'.$id, $datos)->assertSessionHasNoErrors();
        $datos['precio_compra'] = '5.50';
        $this->put(self::RUTA.'/productos/'.$id, $datos)->assertSessionHasNoErrors();
        $this->post('/catalogo-presentaciones', [
            'id_producto' => $id, 'nombre' => 'Caja de 24', 'unidades_por_presentacion' => 24, 'modo' => 'independiente', 'precio' => '144.00',
        ])->assertSessionHasNoErrors();
        $pack = DB::table('producto_presentacion')->where('id_producto', $id)->value('id');
        $this->put('/catalogo-presentaciones/'.$pack, [
            'nombre' => 'Caja de 24', 'unidades_por_presentacion' => 24, 'modo' => 'volumen', 'umbral' => 2, 'descuento_pct' => '5.00',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('historial_precio_catalogo', 5);
        $this->assertDatabaseHas('historial_precio_catalogo', ['id_producto' => $id, 'id_usuario' => $admin->id_persona, 'solo_costo' => true]);

        $ruta = route('catalogo-productos.historial', $id);
        $this->get(self::RUTA.'/'.$id)->assertOk()->assertSee('Historial de precios');
        $this->get($ruta)->assertOk()->assertSee('Antes Bs 6,50')->assertSee('Ahora Bs 7,00')
            ->assertSee('Ahora Bs 5,50')->assertSee('Caja de 24');
        $this->get($ruta.'?presentacion='.$pack)->assertOk()->assertSee('Antes Bs 144,00')->assertSee('Descuento por volumen')
            ->assertDontSee('Ahora Bs 7,00');

        $lector = $this->usuario('operador-sucursal');
        $this->flushSession();
        $this->actingAs($lector)->get($ruta)->assertForbidden();
        DB::table('rol_capacidad')->updateOrInsert(['id_rol' => $lector->id_rol, 'capacidad' => 'catalogo-productos'], ['alcance' => 'global']);
        DB::table('permisos')->updateOrInsert([
            'rolid' => $lector->id_rol, 'moduloid' => DB::table('modulo')->where('codigo', 'catalogo-productos')->value('idmodulo'),
        ], ['r' => true, 'w' => false, 'u' => false, 'd' => false]);
        $this->get($ruta)->assertOk()->assertSee('Ahora Bs 7,00')->assertDontSee('Bs 5,50')->assertDontSee('Caja de 24');
        $this->get(self::RUTA.'/'.$id)->assertOk()->assertDontSee('Inventario en Casa matriz');
    }

    public function test_export_selects_columns_and_filters_within_the_active_branch(): void
    {
        $this->seed();
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Exportación'], 'id_categoria');
        foreach ([
            ['00125', 'Bebida central', 'CENTRAL'],
            ['00126', 'Otro producto central', 'CENTRAL'],
            ['00127', 'Bebida norte', 'NORTE'],
        ] as [$codigo, $nombre, $sucursal]) {
            $producto = DB::table('producto')->insertGetId([
                'codigo_barras' => $codigo, 'nombre' => $nombre, 'descripcion' => '=1+1', 'id_categoria' => $categoria,
            ], 'id_producto');
            DB::table('stock_actual')->insert([
                'id_producto' => $producto, 'id_sucursal' => Sucursal::where('codigo', $sucursal)->value('id'),
            ]);
        }

        $usuario = $this->usuario('operador-sucursal');
        $rol = $usuario->id_rol;
        DB::table('rol_capacidad')->insert(['id_rol' => $rol, 'capacidad' => 'catalogo-productos', 'alcance' => 'sucursal']);
        DB::table('permisos')->insert(['rolid' => $rol, 'moduloid' => DB::table('modulo')->where('codigo', 'catalogo-productos')->value('idmodulo'), 'r' => true]);
        $this->actingAs($usuario);
        $this->get(self::RUTA)->assertOk()->assertSee('Exportar')->assertDontSee('Importar');

        $opciones = ['alcance' => 'filtrados', 'separador' => 'punto_coma', 'q' => 'Bebida',
            'columnas' => ['codigo_barras', 'nombre', 'descripcion'], 'sucursal_id' => Sucursal::where('codigo', 'NORTE')->value('id')];
        $csv = $this->get(route('catalogo-productos.exportar.descargar', $opciones))->assertOk()->streamedContent();
        $this->assertStringContainsString('codigo_barras;nombre;descripcion', $csv);
        $this->assertStringContainsString('00125;"Bebida central";\'=1+1', $csv);
        $this->assertStringNotContainsString('00126', $csv);
        $this->assertStringNotContainsString('00127', $csv);

        $csv = $this->get(route('catalogo-productos.exportar.descargar', array_replace($opciones, ['alcance' => 'todos'])))
            ->assertOk()->streamedContent();
        $this->assertStringContainsString('00126', $csv);
        $this->assertStringNotContainsString('00127', $csv);
        foreach (['precio_compra', 'vendible'] as $columna) {
            $this->getJson(route('catalogo-productos.exportar.descargar', array_replace($opciones, ['columnas' => [$columna]])))
                ->assertUnprocessable()->assertJsonValidationErrors('columnas.0');
        }
        $this->get(self::RUTA.'/importar')->assertForbidden();
        $this->post(self::RUTA.'/importar/revisar')->assertForbidden();
        $this->post(self::RUTA.'/importar/confirmar')->assertForbidden();
    }

    public function test_legacy_product_can_be_assigned_once_without_inventing_stock_or_exposing_other_branches(): void
    {
        $this->seed();
        $administrador = $this->usuario('administrador');
        $central = Sucursal::where('codigo', 'CENTRAL')->value('id');
        $norte = Sucursal::where('codigo', 'NORTE')->value('id');
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Asignaciones de prueba'], 'id_categoria');
        $producto = DB::table('producto')->insertGetId([
            'id_categoria' => $categoria, 'nombre' => 'Producto heredado para asignar', 'codigo_barras' => 'HER-003',
        ], 'id_producto');
        $this->actingAs($administrador)->withSession(['sucursal_id' => $central]);
        $this->get(self::RUTA)->assertOk()->assertDontSee('Producto heredado para asignar');
        $this->get(self::RUTA.'/asignaciones')->assertOk()->assertSee('Sin asignar');
        $guardar = route('catalogo-productos.asignaciones.store', $producto);
        $this->postJson($guardar, ['sucursal' => $norte])->assertUnprocessable();
        $this->post($guardar, ['sucursal' => $central])->assertRedirect(self::RUTA.'/asignaciones');
        $this->post($guardar, ['sucursal' => $central])->assertRedirect(self::RUTA.'/asignaciones');

        $this->assertDatabaseHas('stock_actual', ['id_producto' => $producto, 'id_sucursal' => $central, 'cantidad_disponible' => 0]);
        $this->assertDatabaseMissing('stock_actual', ['id_producto' => $producto, 'id_sucursal' => $norte]);
        $this->assertSame(1, DB::table('auditoria_operacion')->where('operacion', 'catalogo.asignar_sucursal')->count());
        $this->assertDatabaseCount('movimiento_inventario', 0);
        $this->get(self::RUTA.'/asignaciones')->assertOk()->assertSee('Asignado con saldo cero');
        $this->get(self::RUTA)->assertOk()->assertSee('Producto heredado para asignar');
        $opciones = ['alcance' => 'todos', 'separador' => 'punto_coma', 'columnas' => ['codigo_barras']];
        $csv = $this->get(route('catalogo-productos.exportar.descargar', $opciones))->assertOk()->streamedContent();
        $this->assertStringContainsString('HER-003', $csv);

        $administrador->sucursales()->syncWithoutDetaching([$norte => ['activo' => true]]);
        $this->withSession(['sucursal_id' => $norte])->get(self::RUTA)->assertOk()->assertDontSee('Producto heredado para asignar');
        $csv = $this->get(route('catalogo-productos.exportar.descargar', $opciones))->assertOk()->streamedContent();
        $this->assertStringNotContainsString('HER-003', $csv);
        $archivo = UploadedFile::fake()->createWithContent('heredado.csv', "codigo_barras,precio_venta\nHER-003,5.00\n");
        $this->post(self::RUTA.'/importar/revisar', ['modo' => 'actualizar', 'separador' => 'coma', 'archivo' => $archivo])
            ->assertOk()->assertSee('Indica el código de barras de un producto de la sucursal activa.');
        $this->flushSession();
        $this->actingAs($this->usuario('operador-sucursal'))->post($guardar, ['sucursal' => $central])->assertForbidden();
    }

    public function test_import_requires_review_and_creates_or_updates_using_catalog_rules(): void
    {
        $this->seed();
        $this->actingAs($this->usuario('administrador'));
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Importación'], 'id_categoria');
        $central = Sucursal::where('codigo', 'CENTRAL')->value('id');
        $this->get(self::RUTA.'/importar')->assertOk()->assertSee('Revisar archivo');
        $plantilla = $this->get(self::RUTA.'/importar/plantilla?modo=crear')->assertOk()->streamedContent();
        $this->assertStringContainsString('codigo_barras;nombre;id_categoria;unidad_base;precio_venta;precio_compra', $plantilla);

        $archivo = UploadedFile::fake()->createWithContent('alta.csv',
            "codigo_barras;nombre;id_categoria;unidad_base;precio_venta;precio_compra\r\n00076;Bebida importada;{$categoria};unidad;8,50;6,20\r\n");
        $preview = $this->post(self::RUTA.'/importar/revisar', ['modo' => 'crear', 'separador' => 'punto_coma', 'archivo' => $archivo])
            ->assertOk()->assertSee('Bebida importada')->assertSee('Confirmar importación')->assertSessionHas('catalogo.revision_importacion');
        $revision = $preview->viewData('revision');
        $this->assertDatabaseMissing('producto', ['codigo_barras' => '00076']);
        $this->post(self::RUTA.'/importar/confirmar', ['revision' => $revision])->assertRedirect(self::RUTA);
        $id = DB::table('producto')->where('codigo_barras', '00076')->value('id_producto');
        $this->assertDatabaseHas('producto', ['id_producto' => $id, 'precio_venta' => '8.50']);
        $this->assertDatabaseHas('stock_actual', ['id_producto' => $id, 'id_sucursal' => $central, 'cantidad_disponible' => 0]);
        $this->assertDatabaseCount('movimiento_inventario', 0);
        $this->post(self::RUTA.'/importar/confirmar', ['revision' => $revision])->assertSessionHasErrors('archivo');

        $archivo = UploadedFile::fake()->createWithContent('precio-invalido.csv', "codigo_barras,precio_venta\n00076,6.19\n");
        $this->post(self::RUTA.'/importar/revisar', ['modo' => 'actualizar', 'separador' => 'coma', 'archivo' => $archivo])
            ->assertOk()->assertSee('El precio de venta debe ser igual o mayor al costo referencial.')
            ->assertDontSee('Confirmar importación');
        $this->assertDatabaseHas('producto', ['id_producto' => $id, 'precio_venta' => '8.50']);

        $archivo = UploadedFile::fake()->createWithContent('cambios.csv', "codigo_barras,precio_venta\n00076,9.00\n");
        $revision = $this->post(self::RUTA.'/importar/revisar', ['modo' => 'actualizar', 'separador' => 'coma', 'archivo' => $archivo])
            ->assertOk()->assertSee('Confirmar importación')->viewData('revision');
        $this->post(self::RUTA.'/importar/confirmar', ['revision' => $revision])->assertRedirect(self::RUTA);
        $this->assertDatabaseHas('producto', ['id_producto' => $id, 'nombre' => 'Bebida importada', 'precio_venta' => '9.00', 'precio_compra' => '6.20']);
        $this->assertDatabaseHas('auditoria_operacion', ['operacion' => 'catalogo.importar', 'id_sucursal' => $central]);
        $this->get(route('catalogo-productos.historial', $id))->assertOk()->assertSee('Bs 9,00');

        $norte = Sucursal::where('codigo', 'NORTE')->value('id');
        $this->app['auth']->user()->sucursales()->attach($norte, ['activo' => true]);
        $archivo = UploadedFile::fake()->createWithContent('otra.csv', "codigo_barras,precio_venta\n00076,10.00\n");
        $this->withSession(['sucursal_id' => $norte])->post(self::RUTA.'/importar/revisar', ['modo' => 'actualizar', 'separador' => 'coma', 'archivo' => $archivo])
            ->assertOk()->assertSee('Indica el código de barras de un producto de la sucursal activa.')->assertDontSee('Confirmar importación');
        $this->assertDatabaseHas('producto', ['id_producto' => $id, 'precio_venta' => '9.00']);
    }

    public function test_import_rolls_back_when_a_row_conflicts_after_review(): void
    {
        $this->seed();
        $this->actingAs($this->usuario('administrador'));
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Revisión de lote'], 'id_categoria');
        $archivo = UploadedFile::fake()->createWithContent('lote.csv',
            "codigo_barras,nombre,id_categoria,unidad_base,precio_venta,precio_compra\n"
            ."00441,Primera fila,{$categoria},unidad,5,3\n00442,Segunda fila,{$categoria},unidad,6,4\n");
        $revision = $this->post(self::RUTA.'/importar/revisar', ['modo' => 'crear', 'separador' => 'coma', 'archivo' => $archivo])
            ->assertOk()->viewData('revision');
        DB::table('producto')->insert(['codigo_barras' => '00442', 'nombre' => 'Registro concurrente', 'id_categoria' => $categoria]);

        $this->post(self::RUTA.'/importar/confirmar', ['revision' => $revision])->assertSessionHasErrors('archivo');
        $this->assertDatabaseMissing('producto', ['codigo_barras' => '00441']);
        $this->assertDatabaseHas('producto', ['codigo_barras' => '00442', 'nombre' => 'Registro concurrente']);
        $this->assertDatabaseMissing('auditoria_operacion', ['operacion' => 'catalogo.importar']);
    }

    public function test_category_csv_uses_its_own_permissions_and_global_catalog(): void
    {
        $this->seed();
        $usuario = $this->usuario('operador-sucursal');
        $rol = $usuario->id_rol;
        DB::table('rol_capacidad')->insert(['id_rol' => $rol, 'capacidad' => 'catalogo-categorias', 'alcance' => 'global']);
        $permiso = ['rolid' => $rol, 'moduloid' => DB::table('modulo')->where('codigo', 'catalogo-categorias')->value('idmodulo')];
        DB::table('permisos')->updateOrInsert($permiso, ['r' => true, 'w' => true]);
        $this->actingAs($usuario);

        $this->get('/catalogo-categorias')->assertOk()->assertSee('Nueva categoría')->assertSee('Exportar')->assertDontSee('Ver productos');
        $this->get('/catalogo-productos/exportar')->assertForbidden();
        $this->get('/catalogo-productos/importar')->assertForbidden();
        $this->get('/catalogo-categorias/importar/plantilla?modo=actualizar')->assertForbidden();

        $archivo = UploadedFile::fake()->createWithContent('categorias.csv', "nombre;descripcion\r\nBebidas CSV;=1+1\r\n");
        $revision = $this->post('/catalogo-categorias/importar/revisar', ['modo' => 'crear', 'separador' => 'punto_coma', 'archivo' => $archivo])
            ->assertOk()->assertSee('Bebidas CSV')->assertSee('Confirmar importación')->viewData('revision');
        $this->assertDatabaseMissing('categoria', ['nombre' => 'Bebidas CSV']);
        $this->post('/catalogo-categorias/importar/confirmar', ['revision' => $revision])->assertRedirect('/catalogo-categorias');
        $this->assertDatabaseHas('categoria', ['nombre' => 'Bebidas CSV', 'descripcion' => '=1+1', 'activo' => true]);
        $this->assertDatabaseCount('producto', 0);
        $this->post('/catalogo-categorias/importar/confirmar', ['revision' => $revision])->assertSessionHasErrors('archivo');

        DB::table('categoria')->insert(['nombre' => 'Otra categoría']);
        $consulta = ['alcance' => 'filtrados', 'q' => 'Bebidas CSV', 'columnas' => ['nombre', 'descripcion'], 'separador' => 'punto_coma'];
        $csv = $this->get(route('catalogo-categorias.exportar.descargar', $consulta))->assertOk()->streamedContent();
        $this->assertStringContainsString('nombre;descripcion', $csv);
        $this->assertStringContainsString('"Bebidas CSV";\'=1+1', $csv);
        $this->assertStringNotContainsString('Otra categoría', $csv);

        DB::table('permisos')->where($permiso)->update(['w' => false, 'u' => true]);
        $id = DB::table('categoria')->where('nombre', 'Bebidas CSV')->value('id_categoria');
        $archivo = UploadedFile::fake()->createWithContent('categorias.csv', "id_categoria,descripcion,activo\n{$id},Bebidas frías,0\n");
        $revision = $this->post('/catalogo-categorias/importar/revisar', ['modo' => 'actualizar', 'separador' => 'coma', 'archivo' => $archivo])
            ->assertOk()->assertSee('Bebidas frías')->viewData('revision');
        $this->post('/catalogo-categorias/importar/confirmar', ['revision' => $revision])->assertRedirect('/catalogo-categorias');
        $this->assertDatabaseHas('categoria', ['id_categoria' => $id, 'nombre' => 'Bebidas CSV', 'descripcion' => 'Bebidas frías', 'activo' => true]);
    }

    public function test_category_shows_local_products_and_explains_when_it_cannot_be_deactivated(): void
    {
        $this->seed();
        $this->actingAs($this->usuario('administrador'));
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Catálogo compartido'], 'id_categoria');
        foreach (['CENTRAL', 'NORTE'] as $sucursal) {
            $producto = DB::table('producto')->insertGetId(['id_categoria' => $categoria, 'nombre' => 'Producto '.$sucursal], 'id_producto');
            DB::table('stock_actual')->insert(['id_producto' => $producto, 'id_sucursal' => Sucursal::where('codigo', $sucursal)->value('id')]);
        }

        $this->get('/catalogo-categorias')->assertOk()->assertViewHas('productosPorCategoria', fn (array $conteos) => (int) $conteos[$categoria] === 1)
            ->assertSee('Reasigna o desactiva los productos activos vinculados.')
            ->assertSee(e(route('catalogo-productos.index', ['categoria' => $categoria])), false);
        $this->get('/catalogo-categorias/nuevo')->assertOk()->assertSee('Por ejemplo, Bebidas envasadas.');
        $this->from('/catalogo-categorias/nuevo')->post('/catalogo-categorias', ['nombre' => 'Catálogo compartido'])
            ->assertRedirect('/catalogo-categorias/nuevo')->assertSessionHasErrors('nombre');
        $this->patch('/catalogo-categorias/'.$categoria.'/estado', ['activo' => 0])->assertSessionHasErrors('activo');
    }

    private function usuario(string $rol): UsuarioInterno
    {
        $sucursal = Sucursal::where('codigo', 'CENTRAL')->firstOrFail();
        $cuenta = UsuarioInterno::crearConIdentidad([
            'nombre' => 'Catálogo', 'apellido' => 'Prueba', 'usuario' => $rol, 'email' => $rol.'@example.test',
            'password' => 'Catalogo9!Prueba', 'id_rol' => Rol::where('codigo', $rol)->value('idrol'),
            'id_sucursal_default' => $sucursal->id, 'must_change_password' => false,
        ]);
        $cuenta->sucursales()->attach($sucursal->id, ['activo' => true]);

        return $cuenta;
    }
}
