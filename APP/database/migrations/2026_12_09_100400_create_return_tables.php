<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Devoluciones de ventas/pedidos.
     * Depende de: venta, pedido, detalle_venta, caja_sesion, forma_pago,
     * producto, lote_inventario y usuario_interno.
     * Solo tablas nuevas; no modifica el esquema existente.
     */
    public function up(): void
    {
        Schema::create('devolucion', function (Blueprint $t) {
            $t->id('id_devolucion');
            $t->unsignedBigInteger('id_institucion');
            $t->unsignedBigInteger('id_sucursal');
            $t->unsignedBigInteger('id_venta')->nullable();
            $t->unsignedBigInteger('id_pedido')->nullable();
            $t->unsignedBigInteger('id_detalle_venta')->nullable();
            $t->unsignedBigInteger('id_producto')->nullable();
            $t->unsignedBigInteger('id_lote')->nullable();
            $t->decimal('cantidad_base', 15, 3)->nullable();
            $t->decimal('monto', 12, 2);
            $t->unsignedBigInteger('id_forma_pago');
            $t->string('motivo', 255);
            $t->unsignedBigInteger('solicitante');
            $t->unsignedBigInteger('autorizador')->nullable();
            $t->unsignedBigInteger('ejecutor')->nullable();
            $t->unsignedBigInteger('id_sesion')->nullable();
            $t->enum('estado', ['solicitada', 'autorizada', 'ejecutada', 'rechazada'])->default('solicitada');
            $t->boolean('mercancia_recibida')->default(false);
            $t->enum('destino', ['stock', 'merma'])->nullable();
            $t->dateTime('fecha')->useCurrent();
            $t->dateTime('fecha_autorizacion')->nullable();
            $t->dateTime('fecha_ejecucion')->nullable();

            $t->index('id_venta', 'devolucion_id_venta_index');
            $t->index('id_pedido', 'devolucion_id_pedido_index');
            $t->index('id_detalle_venta', 'devolucion_id_detalle_venta_index');
            $t->index('id_producto', 'devolucion_id_producto_index');
            $t->index('id_lote', 'devolucion_id_lote_index');
            $t->index('solicitante', 'devolucion_solicitante_index');
            $t->index('autorizador', 'devolucion_autorizador_index');
            $t->index('ejecutor', 'devolucion_ejecutor_index');
            $t->index('id_forma_pago', 'devolucion_id_forma_pago_index');
            $t->index('id_sesion', 'devolucion_id_sesion_index');

            $t->foreign(['id_institucion', 'id_sucursal'], 'devolucion_id_institucion_id_sucursal_foreign')
                ->references(['id_institucion', 'id'])->on('sucursal')->restrictOnDelete();
            $t->foreign('id_sucursal', 'devolucion_id_sucursal_foreign')
                ->references('id')->on('sucursal')->restrictOnDelete();
            $t->foreign('id_venta', 'devolucion_id_venta_foreign')
                ->references('id_venta')->on('venta')->restrictOnDelete();
            $t->foreign('id_pedido', 'devolucion_id_pedido_foreign')
                ->references('id_pedido')->on('pedido')->restrictOnDelete();
            $t->foreign('id_detalle_venta', 'devolucion_id_detalle_venta_foreign')
                ->references('id_detalle_venta')->on('detalle_venta')->restrictOnDelete();
            $t->foreign('id_producto', 'devolucion_id_producto_foreign')
                ->references('id_producto')->on('producto')->restrictOnDelete();
            $t->foreign('id_lote', 'devolucion_id_lote_foreign')
                ->references('id_lote')->on('lote_inventario')->restrictOnDelete();
            $t->foreign('id_forma_pago', 'devolucion_id_forma_pago_foreign')
                ->references('id_forma_pago')->on('forma_pago')->restrictOnDelete();
            $t->foreign('solicitante', 'devolucion_solicitante_foreign')
                ->references('id_persona')->on('usuario_interno')->restrictOnDelete();
            $t->foreign('autorizador', 'devolucion_autorizador_foreign')
                ->references('id_persona')->on('usuario_interno')->restrictOnDelete();
            $t->foreign('ejecutor', 'devolucion_ejecutor_foreign')
                ->references('id_persona')->on('usuario_interno')->restrictOnDelete();
            $t->foreign(['id_sesion', 'id_sucursal'], 'devolucion_id_sesion_id_sucursal_foreign')
                ->references(['id_sesion', 'id_sucursal'])->on('caja_sesion')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devolucion');
    }
};
