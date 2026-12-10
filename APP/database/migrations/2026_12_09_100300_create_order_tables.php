<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pedidos, detalle, pagos y programacion.
     * Los estados del pedido y del pago son catalogos administrables
     * (pedido_estado y pedido_pago_estado), no enums fijos.
     * Depende de: venta, cliente, caja_sesion, forma_pago, producto,
     * producto_presentacion y gestion_sucursal.
     * Solo tablas nuevas; no modifica el esquema existente.
     */
    public function up(): void
    {
        Schema::create('pedido', function (Blueprint $t) {
            $t->id('id_pedido');
            $t->unsignedBigInteger('id_institucion');
            $t->unsignedBigInteger('id_sucursal');
            $t->unsignedSmallInteger('gestion');
            $t->string('numero_pedido', 30);
            $t->unsignedBigInteger('id_cliente');
            $t->unsignedBigInteger('id_usuario');
            $t->dateTime('fecha_pedido')->useCurrent();
            $t->decimal('subtotal', 12, 2)->default(0);
            $t->decimal('total', 12, 2)->default(0);
            $t->foreignId('id_estado_pedido')->constrained('pedido_estado', 'id_estado_pedido')->restrictOnDelete();
            $t->foreignId('id_estado_pago')->constrained('pedido_pago_estado', 'id_estado_pago')->restrictOnDelete();
            $t->text('observaciones')->nullable();
            $t->unsignedTinyInteger('version_operacion')->default(1);
            $t->string('snapshot_cliente', 250)->nullable();
            $t->unsignedBigInteger('id_venta')->nullable();
            $t->unsignedBigInteger('id_usuario_entrega')->nullable();
            $t->dateTime('fecha_entrega')->nullable();
            $t->timestamps();
            $t->softDeletes('eliminado_en');

            $t->unique(['id_sucursal', 'gestion', 'numero_pedido'], 'pedido_sucursal_gestion_numero_unique');
            $t->unique('id_venta', 'pedido_venta_unique');
            $t->index(['id_institucion', 'id_cliente'], 'pedido_id_cliente_index');
            $t->index(['id_usuario', 'fecha_pedido', 'id_pedido'], 'pedido_id_usuario_fecha_index');
            $t->index(['id_estado_pedido', 'fecha_pedido', 'id_pedido'], 'pedido_estado_pedido_fecha_index');
            $t->index(['id_estado_pago', 'fecha_pedido', 'id_pedido'], 'pedido_estado_pago_fecha_index');
            $t->index(['id_sucursal', 'gestion'], 'pedido_id_sucursal_gestion_index');
            $t->index('id_usuario_entrega', 'pedido_id_usuario_entrega_index');

            $t->foreign(['id_institucion', 'id_sucursal'], 'pedido_id_institucion_id_sucursal_foreign')
                ->references(['id_institucion', 'id'])->on('sucursal')->restrictOnDelete();
            $t->foreign('id_sucursal', 'pedido_id_sucursal_foreign')
                ->references('id')->on('sucursal')->restrictOnDelete();
            $t->foreign(['id_sucursal', 'gestion'], 'pedido_id_sucursal_gestion_foreign')
                ->references(['id_sucursal', 'gestion'])->on('gestion_sucursal')->restrictOnDelete();
            $t->foreign(['id_institucion', 'id_cliente'], 'pedido_cliente_foreign')
                ->references(['id_institucion', 'id_cliente'])->on('cliente')->restrictOnDelete();
            $t->foreign('id_usuario', 'pedido_id_usuario_foreign')
                ->references('id_persona')->on('usuario_interno')->restrictOnDelete();
            $t->foreign('id_venta', 'pedido_id_venta_foreign')
                ->references('id_venta')->on('venta')->restrictOnDelete();
            $t->foreign('id_usuario_entrega', 'pedido_id_usuario_entrega_foreign')
                ->references('id_persona')->on('usuario_interno')->restrictOnDelete();
        });

        Schema::create('detalle_pedido', function (Blueprint $t) {
            $t->id('id_detalle_pedido');
            $t->foreignId('id_pedido')->constrained('pedido', 'id_pedido')->cascadeOnDelete();
            $t->foreignId('id_producto')->constrained('producto', 'id_producto')->restrictOnDelete();
            $t->unsignedBigInteger('id_producto_presentacion')->nullable();
            $t->decimal('cantidad', 15, 3);
            $t->decimal('cantidad_base', 15, 3);
            $t->decimal('factor', 15, 3);
            $t->string('presentacion', 100)->nullable();
            $t->string('descripcion', 250)->nullable();
            $t->string('unidad_base', 24)->nullable();
            $t->decimal('precio_unitario', 12, 2);
            $t->decimal('descuento', 12, 2)->default(0);
            $t->decimal('costo_unitario', 15, 6)->default(0);
            $t->decimal('costo_total', 15, 2)->default(0);
            $t->decimal('subtotal', 12, 2);

            $t->index('id_pedido', 'detalle_pedido_id_pedido_index');
            $t->index('id_producto', 'detalle_pedido_id_producto_index');
            $t->index(['id_producto_presentacion', 'id_producto'], 'detalle_pedido_presentacion_producto_index');

            $t->foreign(['id_producto_presentacion', 'id_producto'], 'detalle_pedido_presentacion_producto_foreign')
                ->references(['id', 'id_producto'])->on('producto_presentacion')->restrictOnDelete();
        });

        Schema::create('pedido_pago', function (Blueprint $t) {
            $t->id('id_pago_pedido');
            $t->foreignId('id_pedido')->constrained('pedido', 'id_pedido')->cascadeOnDelete();
            $t->foreignId('id_forma_pago')->constrained('forma_pago', 'id_forma_pago')->restrictOnDelete();
            $t->decimal('monto', 12, 2)->default(0);
            $t->decimal('monto_recibido', 12, 2)->default(0);
            $t->decimal('cambio', 12, 2)->default(0);
            $t->foreignId('id_estado_pago')->constrained('pedido_pago_estado', 'id_estado_pago')->restrictOnDelete();
            $t->unsignedBigInteger('usuario_registra')->nullable();
            $t->unsignedBigInteger('id_sesion')->nullable();
            $t->dateTime('fecha')->useCurrent();

            $t->index('id_pedido', 'pedido_pago_id_pedido_index');
            $t->index('id_forma_pago', 'pedido_pago_id_forma_pago_index');
            $t->index('usuario_registra', 'pedido_pago_usuario_registra_index');
            $t->index('id_sesion', 'pedido_pago_id_sesion_index');
            $t->index('id_estado_pago', 'pedido_pago_id_estado_pago_index');
            $t->index(['id_pedido', 'id_estado_pago', 'monto'], 'pedido_pago_estado_saldo_index');

            $t->foreign('usuario_registra', 'pedido_pago_usuario_registra_foreign')
                ->references('id_persona')->on('usuario_interno')->restrictOnDelete();
            $t->foreign('id_sesion', 'pedido_pago_id_sesion_foreign')
                ->references('id_sesion')->on('caja_sesion')->restrictOnDelete();
        });

        Schema::create('pedido_programacion', function (Blueprint $t) {
            $t->id('id_programacion');
            $t->foreignId('id_pedido')->constrained('pedido', 'id_pedido')->cascadeOnDelete();
            $t->date('fecha_programada')->nullable();
            $t->time('hora_programada')->nullable();
            $t->date('fecha_inicio')->nullable();
            $t->date('fecha_entrega')->nullable();
            $t->enum('estado', ['programado', 'en_proceso', 'entregado', 'cancelado'])->default('programado');
            $t->text('observaciones')->nullable();

            $t->unique('id_pedido', 'pedido_programacion_pedido_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedido_programacion');
        Schema::dropIfExists('pedido_pago');
        Schema::dropIfExists('detalle_pedido');
        Schema::dropIfExists('pedido');
    }
};
