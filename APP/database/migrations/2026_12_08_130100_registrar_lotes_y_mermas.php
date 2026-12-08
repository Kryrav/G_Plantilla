<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        $historial = $this->validarHistorial();

        Schema::table('producto', function (Blueprint $table) {
            $table->string('unidad_base', 24)->default('unidad');
            $table->boolean('requiere_lote')->default(false);
            $table->boolean('requiere_vencimiento')->default(false);
            $table->boolean('publicado_web')->default(false);
        });
        Schema::create('lote_inventario', function (Blueprint $table) {
            $table->id('id_lote');
            $table->foreignId('id_producto')->constrained('producto', 'id_producto')->restrictOnDelete();
            $table->foreignId('id_sucursal')->constrained('sucursal')->restrictOnDelete();
            $table->unsignedBigInteger('id_detalle_entrada')->nullable()->unique();
            $table->string('codigo_lote', 50)->nullable();
            $table->date('fecha_vencimiento')->nullable();
            $table->decimal('costo_unitario', 15, 6)->nullable();
            $table->decimal('cantidad_disponible', 15, 3)->default(0);
            $table->boolean('bloqueado')->default(false);
            $table->timestamps();
            $table->unique(['id_lote', 'id_producto', 'id_sucursal'], 'lote_producto_sucursal_unico');
            $table->unique(['id_lote', 'id_sucursal'], 'lote_sucursal_unico');
            $table->foreign(['id_detalle_entrada', 'id_producto', 'id_sucursal'], 'lote_detalle_contexto_fk')
                ->references(['id_detalle_entrada', 'id_producto', 'id_sucursal'])->on('detalle_entrada_inventario')->restrictOnDelete();
            $table->index(['id_sucursal', 'id_producto', 'bloqueado', 'fecha_vencimiento'], 'lote_consulta_fefo');
        });
        Schema::create('merma_inventario', function (Blueprint $table) {
            $table->id('id_merma');
            $table->foreignId('id_sucursal')->constrained('sucursal')->restrictOnDelete();
            $table->foreignId('solicitado_por')->constrained('usuario_interno', 'id_persona')->restrictOnDelete();
            $table->foreignId('aprobado_por')->nullable()->constrained('usuario_interno', 'id_persona')->restrictOnDelete();
            $table->enum('estado', ['pendiente', 'confirmada', 'rechazada', 'anulada'])->default('pendiente');
            $table->string('observacion', 500)->nullable();
            $table->timestamp('confirmado_en')->nullable();
            $table->timestamps();
            $table->unique(['id_merma', 'id_sucursal'], 'merma_sucursal_unica');
            $table->index(['id_sucursal', 'estado', 'created_at'], 'merma_sucursal_estado_fecha');
        });
        Schema::create('detalle_merma_inventario', function (Blueprint $table) {
            $table->id('id_detalle_merma');
            $table->unsignedBigInteger('id_merma');
            $table->unsignedBigInteger('id_sucursal');
            $table->unsignedBigInteger('id_lote');
            $table->decimal('cantidad', 15, 3);
            $table->enum('causa', ['vencimiento', 'dano', 'perdida', 'contaminacion', 'otro']);
            $table->decimal('costo_unitario', 15, 6)->nullable();
            $table->string('observacion', 500)->nullable();
            $table->foreign(['id_merma', 'id_sucursal'], 'detalle_merma_cabecera_fk')
                ->references(['id_merma', 'id_sucursal'])->on('merma_inventario')->restrictOnDelete();
            $table->foreign(['id_lote', 'id_sucursal'], 'detalle_merma_lote_fk')
                ->references(['id_lote', 'id_sucursal'])->on('lote_inventario')->restrictOnDelete();
            $table->unique(['id_detalle_merma', 'id_lote'], 'detalle_merma_lote_unico');
        });
        Schema::table('movimiento_inventario', function (Blueprint $table) {
            $table->unsignedBigInteger('id_lote')->nullable();
            $table->unsignedBigInteger('id_detalle_merma')->nullable()->unique();
            $table->unsignedBigInteger('reversa_de')->nullable()->unique();
            $table->unsignedBigInteger('id_recepcion')->nullable()
                ->virtualAs("CASE WHEN tipo = 'entrada' THEN id_detalle_entrada END")->unique();
        });
        DB::transaction(fn () => $this->asignarLotes($historial));
        Schema::table('movimiento_inventario', function (Blueprint $table) {
            $table->unsignedBigInteger('id_lote')->nullable(false)->change();
            $table->foreign(['id_lote', 'id_producto', 'id_sucursal'], 'movimiento_lote_contexto_fk')
                ->references(['id_lote', 'id_producto', 'id_sucursal'])->on('lote_inventario')->restrictOnDelete();
            $table->foreign(['id_detalle_merma', 'id_lote'], 'movimiento_merma_lote_fk')
                ->references(['id_detalle_merma', 'id_lote'])->on('detalle_merma_inventario')->restrictOnDelete();
            $table->foreign('reversa_de')->references('id_movimiento')->on('movimiento_inventario')->restrictOnDelete();
            $table->index(['id_sucursal', 'id_producto', 'fecha_movimiento', 'id_movimiento'], 'movimiento_kardex_por_fecha');
        });
    }

    private function validarHistorial(): array
    {
        if (DB::table('detalle_entrada_inventario')->whereRaw('cantidad_paquetes <= 0 OR unidades_por_paquete <= 0 OR total_unidades_base <= 0 OR costo_por_paquete < 0 OR costo_por_unidad_base < 0 OR subtotal < 0')->exists()) {
            throw new LogicException('Hay detalles de entrada con cantidades o costos inválidos.');
        }
        $conOrigen = [];
        foreach (DB::table('movimiento_inventario')->whereNotNull('id_detalle_entrada')->distinct()->get(['id_producto', 'id_sucursal']) as $grupo) {
            $conOrigen[$grupo->id_producto.':'.$grupo->id_sucursal] = true;
        }
        $historial = ['detalles' => [], 'aperturas' => [], 'saldos' => []];
        $recepciones = [];

        foreach (DB::table('movimiento_inventario')->orderBy('fecha_movimiento')->orderBy('id_movimiento')->cursor() as $movimiento) {
            $contexto = $movimiento->id_producto.':'.$movimiento->id_sucursal;
            $detalle = $movimiento->id_detalle_entrada;
            $cantidad = $this->milesimas($movimiento->cantidad);
            if ($cantidad <= 0 || ($detalle === null && ($movimiento->tipo === 'entrada' || isset($conOrigen[$contexto])))) {
                throw new LogicException("Corrige el origen o la cantidad del movimiento {$movimiento->id_movimiento} antes de asignarle un lote.");
            }
            if ($movimiento->tipo === 'entrada') {
                if (isset($recepciones[$detalle])) {
                    throw new LogicException("Hay más de una recepción para el detalle de entrada $detalle.");
                }
                $recepciones[$detalle] = true;
            }
            $delta = in_array($movimiento->tipo, ['entrada', 'ajuste_entrada'], true) ? $cantidad : -$cantidad;
            $bucket = $detalle === null ? 'aperturas' : 'detalles';
            $key = $detalle ?? $contexto;
            $historial[$bucket][$key] = ($historial[$bucket][$key] ?? 0) + $delta;
            if ($historial[$bucket][$key] < 0) {
                throw new LogicException("El movimiento {$movimiento->id_movimiento} dejaría negativo el saldo histórico del lote.");
            }
            $historial['saldos'][$contexto] = ($historial['saldos'][$contexto] ?? 0) + $delta;
        }
        foreach (DB::table('stock_actual')->cursor() as $stock) {
            $key = $stock->id_producto.':'.$stock->id_sucursal;
            if ($this->milesimas($stock->cantidad_disponible) !== ($historial['saldos'][$key] ?? 0)) {
                throw new LogicException("El stock del producto {$stock->id_producto} en la sucursal {$stock->id_sucursal} difiere del kardex.");
            }
        }

        return $historial;
    }

    private function asignarLotes(array $historial): void
    {
        DB::table('detalle_entrada_inventario')->chunkById(200, function ($detalles) use ($historial) {
            foreach ($detalles as $detalle) {
                $lote = DB::table('lote_inventario')->insertGetId([
                    'id_producto' => $detalle->id_producto, 'id_sucursal' => $detalle->id_sucursal,
                    'id_detalle_entrada' => $detalle->id_detalle_entrada, 'codigo_lote' => $detalle->lote,
                    'fecha_vencimiento' => $detalle->fecha_vencimiento, 'costo_unitario' => $detalle->costo_por_unidad_base,
                    'cantidad_disponible' => ($historial['detalles'][$detalle->id_detalle_entrada] ?? 0) / 1000,
                    'created_at' => now(), 'updated_at' => now(),
                ], 'id_lote');
                DB::table('movimiento_inventario')->where('id_detalle_entrada', $detalle->id_detalle_entrada)->update(['id_lote' => $lote]);
            }
        }, 'id_detalle_entrada');
        foreach ($historial['aperturas'] as $key => $saldo) {
            [$producto, $sucursal] = explode(':', $key);
            $lote = DB::table('lote_inventario')->insertGetId([
                'id_producto' => $producto, 'id_sucursal' => $sucursal,
                'cantidad_disponible' => $saldo / 1000, 'created_at' => now(), 'updated_at' => now(),
            ], 'id_lote');
            DB::table('movimiento_inventario')->where('id_producto', $producto)->where('id_sucursal', $sucursal)
                ->whereNull('id_detalle_entrada')->update(['id_lote' => $lote]);
        }
        foreach ($historial['saldos'] as $key => $saldo) {
            [$producto, $sucursal] = explode(':', $key);
            DB::table('stock_actual')->insertOrIgnore([
                'id_producto' => $producto, 'id_sucursal' => $sucursal, 'cantidad_disponible' => $saldo / 1000,
            ]);
        }
    }

    private function milesimas(string|int|float $cantidad): int
    {
        return (int) round((float) $cantidad * 1000);
    }

    public function down(): void
    {
        throw new LogicException('Los lotes conservan saldos e historial. Para volver a la versión anterior utiliza el respaldo previo.');
    }
};
