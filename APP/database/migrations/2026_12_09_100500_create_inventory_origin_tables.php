<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Puente 1:1 entre el kardex y su origen comercial.
     * Permite trazar movimientos FEFO multi-lote sin tocar movimiento_inventario.
     * Depende de: movimiento_inventario, detalle_venta, detalle_pedido y devolucion.
     * Solo tablas nuevas; no modifica el esquema existente.
     */
    public function up(): void
    {
        Schema::create('movimiento_origen', function (Blueprint $t) {
            $t->unsignedBigInteger('id_movimiento')->primary();
            $t->unsignedBigInteger('id_detalle_venta')->nullable();
            $t->unsignedBigInteger('id_detalle_pedido')->nullable();
            $t->unsignedBigInteger('id_devolucion')->nullable();

            $t->index('id_detalle_venta', 'movimiento_origen_detalle_venta_index');
            $t->index('id_detalle_pedido', 'movimiento_origen_detalle_pedido_index');
            $t->index('id_devolucion', 'movimiento_origen_devolucion_index');

            $t->foreign('id_movimiento', 'movimiento_origen_id_movimiento_foreign')
                ->references('id_movimiento')->on('movimiento_inventario')->cascadeOnDelete();
            $t->foreign('id_detalle_venta', 'movimiento_origen_id_detalle_venta_foreign')
                ->references('id_detalle_venta')->on('detalle_venta')->restrictOnDelete();
            $t->foreign('id_detalle_pedido', 'movimiento_origen_id_detalle_pedido_foreign')
                ->references('id_detalle_pedido')->on('detalle_pedido')->restrictOnDelete();
            $t->foreign('id_devolucion', 'movimiento_origen_id_devolucion_foreign')
                ->references('id_devolucion')->on('devolucion')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimiento_origen');
    }
};
