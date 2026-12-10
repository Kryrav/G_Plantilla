<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedido_estado', function (Blueprint $table) {
            $table->boolean('inicial_activo')->nullable()->virtualAs('CASE WHEN activo = 1 AND es_inicial = 1 THEN 1 ELSE NULL END');
            $table->unique('inicial_activo', 'pedido_estado_unico_inicial_activo');
        });

        Schema::create('reserva_inventario', function (Blueprint $table) {
            $table->id('id_reserva');
            $table->foreignId('id_detalle_pedido')->constrained('detalle_pedido', 'id_detalle_pedido')->restrictOnDelete();
            $table->unsignedBigInteger('id_lote');
            $table->unsignedBigInteger('id_producto');
            $table->unsignedBigInteger('id_sucursal');
            $table->foreignId('id_usuario')->constrained('usuario_interno', 'id_persona')->restrictOnDelete();
            $table->decimal('cantidad', 15, 3);
            $table->enum('estado', ['activa', 'consumida', 'liberada', 'vencida'])->default('activa');
            $table->dateTime('vence_en');
            $table->dateTime('resuelta_en')->nullable();
            $table->unsignedBigInteger('lote_activo')->nullable()->virtualAs("CASE WHEN estado = 'activa' THEN id_lote ELSE NULL END");
            $table->timestamps();
            $table->unique(['id_detalle_pedido', 'lote_activo'], 'reserva_detalle_lote_activo_unico');
            $table->index(['id_lote', 'estado', 'vence_en'], 'reserva_lote_estado_vencimiento');
            $table->foreign(['id_lote', 'id_producto', 'id_sucursal'], 'reserva_lote_contexto_fk')
                ->references(['id_lote', 'id_producto', 'id_sucursal'])->on('lote_inventario')->restrictOnDelete();
        });

        Schema::table('venta', function (Blueprint $table) {
            $table->enum('estado', ['pagada', 'anulada', 'pendiente'])->default('pendiente')->change();
        });

        Schema::table('devolucion', function (Blueprint $table) {
            $table->foreignId('id_pago_venta')->nullable()->constrained('pago_venta', 'id_pago_venta')->restrictOnDelete();
            $table->foreignId('id_pago_pedido')->nullable()->constrained('pedido_pago', 'id_pago_pedido')->restrictOnDelete();
            $table->foreignId('id_autorizacion')->nullable()->unique()->constrained('autorizacion_operacion')->restrictOnDelete();
        });

        Schema::table('movimiento_origen', function (Blueprint $table) {
            $table->unique('id_devolucion', 'movimiento_origen_unico_reintegro');
        });
    }

    public function down(): void
    {
        throw new LogicException('Restaura el respaldo anterior a la integración comercial para conservar los registros y sus relaciones.');
    }
};
