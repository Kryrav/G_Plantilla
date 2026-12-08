<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InventarioSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $database = DB::connection()->getDatabaseName();
        if (DB::getDriverName() === 'mysql' && ($database !== getenv('INVENTARIO_TEST_DB')
            || ! preg_match('/^codex_inv_[a-z]+_\d{8}_\d{6}_[a-f0-9]{6}$/D', $database))) {
            throw new \LogicException('Las pruebas destructivas de MySQL requieren una base aislada de inventario.');
        }
    }

    public function test_rejects_incoherent_references_and_quantities(): void
    {
        $data = $this->prepararRecepcion();
        $movimiento = $data['movimiento'];

        foreach (['entrada_inventario', 'movimiento_inventario'] as $table) {
            $fk = collect(Schema::getForeignKeys($table))->firstWhere('columns', ['id_persona']);
            $this->assertSame('usuario_interno', $fk['foreign_table']);
        }
        $this->rechaza(fn () => DB::table('detalle_entrada_inventario')->insert(array_replace($data['detalle'], [
            'id_producto' => $data['otroProducto'],
        ])));
        $this->rechaza(fn () => DB::table('detalle_entrada_inventario')->insert(array_replace($data['detalle'], [
            'id_sucursal' => $data['otraSucursal'],
        ])));
        $this->rechaza(fn () => DB::table('lote_inventario')->where('id_lote', $movimiento['id_lote'])
            ->update(['fecha_vencimiento' => '2026-12-30']));
        foreach ([
            ['id_producto' => $data['otroProducto']],
            ['id_sucursal' => $data['otraSucursal']],
            ['id_detalle_entrada' => null],
            ['cantidad' => -5],
            ['cantidad' => 0],
            ['cantidad' => 9],
        ] as $cambio) {
            $this->rechaza(fn () => DB::table('movimiento_inventario')->insert(array_replace($movimiento, $cambio)));
        }

        DB::table('movimiento_inventario')->insert($movimiento);
        $this->rechaza(fn () => DB::table('movimiento_inventario')->insert($movimiento));
        $this->rechaza(fn () => DB::table('movimiento_inventario')->update(['cantidad' => 20]));
        $this->rechaza(fn () => DB::table('movimiento_inventario')->delete());
        $this->rechaza(fn () => DB::table('detalle_entrada_inventario')->delete());
        $this->rechaza(fn () => DB::table('lote_inventario')->where('id_lote', $movimiento['id_lote'])
            ->update(['id_detalle_entrada' => null]));
        $this->assertDatabaseCount('movimiento_inventario', 1);
        $this->assertSaldos($movimiento, 10);
    }

    public function test_stock_and_lot_follow_the_ledger_and_receive_explicit_reversals(): void
    {
        $data = $this->prepararRecepcion();
        $movimiento = $data['movimiento'];
        $entrada = DB::table('movimiento_inventario')->insertGetId($movimiento, 'id_movimiento');
        $salida = array_replace($movimiento, ['tipo' => 'salida', 'cantidad' => 3.125]);
        $venta = DB::table('movimiento_inventario')->insertGetId($salida, 'id_movimiento');
        $this->assertSaldos($movimiento, 6.875);

        $this->rechaza(fn () => DB::table('movimiento_inventario')->insert(array_replace($salida, ['cantidad' => 7])));
        $this->rechaza(fn () => DB::table('movimiento_inventario')->insert(array_replace($salida, ['fecha_movimiento' => '2026-12-11 09:00:00'])));
        $this->rechaza(fn () => DB::table('entrada_inventario')->where('id_entrada', $data['detalle']['id_entrada'])->update(['estado' => 'anulada']));
        $this->assertSaldos($movimiento, 6.875);

        DB::table('movimiento_inventario')->insert(array_replace($salida, ['tipo' => 'ajuste_entrada', 'reversa_de' => $venta]));
        $this->assertSaldos($movimiento, 10);
        $reversaEntrada = array_replace($movimiento, ['tipo' => 'ajuste_salida', 'reversa_de' => $entrada]);
        DB::table('movimiento_inventario')->insert($reversaEntrada);
        $this->rechaza(fn () => DB::table('movimiento_inventario')->insert($reversaEntrada));
        DB::table('entrada_inventario')->where('id_entrada', $data['detalle']['id_entrada'])->update(['estado' => 'anulada']);
        $this->assertSaldos($movimiento, 0);
        $this->assertDatabaseCount('movimiento_inventario', 4);
    }

    public function test_confirmed_merma_uses_the_correct_lot_and_updates_its_stock_once(): void
    {
        $movimiento = $this->prepararRecepcion()['movimiento'];
        DB::table('movimiento_inventario')->insert($movimiento);
        $merma = DB::table('merma_inventario')->insertGetId([
            'id_sucursal' => $movimiento['id_sucursal'], 'solicitado_por' => $movimiento['id_persona'],
        ], 'id_merma');
        $detalle = DB::table('detalle_merma_inventario')->insertGetId([
            'id_merma' => $merma, 'id_sucursal' => $movimiento['id_sucursal'], 'id_lote' => $movimiento['id_lote'],
            'cantidad' => 2, 'causa' => 'vencimiento', 'costo_unitario' => 1,
        ], 'id_detalle_merma');
        $salida = array_replace($movimiento, [
            'tipo' => 'ajuste_salida', 'cantidad' => 2, 'id_detalle_merma' => $detalle, 'fecha_movimiento' => '2026-12-11 10:00:00',
        ]);
        $this->rechaza(fn () => DB::table('movimiento_inventario')->insert($salida));
        DB::table('merma_inventario')->where('id_merma', $merma)->update([
            'estado' => 'confirmada', 'aprobado_por' => $movimiento['id_persona'], 'confirmado_en' => now(),
        ]);
        DB::table('movimiento_inventario')->insert($salida);
        $this->rechaza(fn () => DB::table('movimiento_inventario')->insert($salida));
        $this->assertSaldos($movimiento, 8);
    }

    private function prepararRecepcion(): array
    {
        $this->seed();
        $sucursal = Sucursal::where('codigo', 'CENTRAL')->firstOrFail();
        $otraSucursal = Sucursal::where('codigo', 'NORTE')->value('id');
        $cuenta = UsuarioInterno::crearConIdentidad([
            'nombre' => 'Cuenta', 'apellido' => 'Simulada', 'usuario' => 'inventario',
            'email' => 'inventario@example.test', 'password' => 'ClaveSoloParaPruebas1!',
            'id_rol' => Rol::where('codigo', 'administrador')->value('idrol'),
            'id_sucursal_default' => $sucursal->id,
        ])->getKey();
        $categoria = DB::table('categoria')->insertGetId(['nombre' => 'Inventario de prueba'], 'id_categoria');
        $producto = DB::table('producto')->insertGetId([
            'id_categoria' => $categoria, 'nombre' => 'Producto con lote y vencimiento',
            'requiere_lote' => true, 'requiere_vencimiento' => true,
        ], 'id_producto');
        $otroProducto = DB::table('producto')->insertGetId(['id_categoria' => $categoria, 'nombre' => 'Otro producto'], 'id_producto');
        $presentacion = DB::table('producto_presentacion')->insertGetId([
            'id_producto' => $producto, 'nombre' => 'Caja', 'unidades_por_presentacion' => 10,
        ]);
        $proveedor = DB::table('proveedor')->insertGetId(['ruc' => 'SIMULADO', 'razon_social' => 'Proveedor simulado'], 'id_proveedor');
        $entrada = DB::table('entrada_inventario')->insertGetId([
            'id_sucursal' => $sucursal->id, 'id_proveedor' => $proveedor, 'id_persona' => $cuenta, 'total_compra' => 10,
        ], 'id_entrada');
        $detalle = ['id_entrada' => $entrada, 'id_sucursal' => $sucursal->id, 'id_producto' => $producto,
            'id_producto_presentacion' => $presentacion, 'cantidad_paquetes' => 1, 'unidades_por_paquete' => 10,
            'total_unidades_base' => 10, 'costo_por_paquete' => 10, 'costo_por_unidad_base' => 1, 'subtotal' => 10,
            'lote' => 'L-A', 'fecha_vencimiento' => '2026-12-10'];
        $idDetalle = DB::table('detalle_entrada_inventario')->insertGetId($detalle, 'id_detalle_entrada');
        $lote = DB::table('lote_inventario')->insertGetId([
            'id_producto' => $producto, 'id_sucursal' => $sucursal->id, 'id_detalle_entrada' => $idDetalle,
            'codigo_lote' => $detalle['lote'], 'fecha_vencimiento' => $detalle['fecha_vencimiento'], 'costo_unitario' => 1,
        ], 'id_lote');
        $movimiento = ['id_producto' => $producto, 'id_sucursal' => $sucursal->id, 'id_persona' => $cuenta,
            'id_detalle_entrada' => $idDetalle, 'id_lote' => $lote, 'tipo' => 'entrada', 'cantidad' => 10,
            'fecha_movimiento' => '2026-12-08 09:00:00'];

        return compact('movimiento', 'detalle', 'otroProducto', 'otraSucursal');
    }

    private function rechaza(Closure $operacion): void
    {
        try {
            $operacion();
        } catch (QueryException $error) {
            $this->assertContains($error->errorInfo[0], ['23000', '45000', 'HY000']);

            return;
        }
        $this->fail('La base permitió una escritura que debía rechazar.');
    }

    private function assertSaldos(array $movimiento, float $esperado): void
    {
        $lote = DB::table('lote_inventario')->where('id_lote', $movimiento['id_lote'])->value('cantidad_disponible');
        $stock = DB::table('stock_actual')->where('id_producto', $movimiento['id_producto'])
            ->where('id_sucursal', $movimiento['id_sucursal'])->value('cantidad_disponible');
        $this->assertSame($esperado, (float) $lote);
        $this->assertSame($esperado, (float) $stock);
    }
}
