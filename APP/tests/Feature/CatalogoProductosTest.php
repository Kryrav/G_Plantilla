<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
        foreach (['stock', 'lotes', 'kardex'] as $seccion) {
            $this->get(self::RUTA.'?seccion='.$seccion)->assertOk()->assertSee('Producto CENTRAL')->assertDontSee('Producto NORTE');
        }
        $this->get(self::RUTA.'?seccion=kardex&tipo=salida')->assertOk()->assertDontSee('Producto CENTRAL');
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
        $this->get(self::RUTA)->assertOk()->assertDontSee('Nuevo producto');
        $this->get(self::RUTA.'/categorias/nuevo')->assertForbidden();
        $this->post(self::RUTA.'/categorias', ['nombre' => 'No autorizada'])->assertForbidden();
        $this->assertDatabaseMissing('categoria', ['nombre' => 'No autorizada']);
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
