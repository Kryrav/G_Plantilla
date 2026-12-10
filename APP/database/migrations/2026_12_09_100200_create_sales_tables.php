<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ventas, detalle y pagos.
     * Depende de: gestion_sucursal, caja_sesion, cliente, forma_pago,
     * producto y producto_presentacion.
     * Solo tablas nuevas; no modifica el esquema existente.
     */
    public function up(): void
    {
        Schema::create('venta', function (Blueprint $t) {
            $t->id('id_venta');
            $t->unsignedBigInteger('id_institucion');
            $t->unsignedBigInteger('id_sucursal');
            $t->unsignedSmallInteger('gestion');
            $t->string('numero_ticket', 30);
            $t->unsignedBigInteger('id_usuario');
            $t->unsignedBigInteger('id_cliente')->nullable();
            $t->unsignedBigInteger('id_sesion');
            $t->dateTime('fecha_venta')->useCurrent();
            $t->decimal('subtotal', 12, 2)->default(0);
            $t->decimal('total', 12, 2)->default(0);
            $t->enum('estado', ['pagada', 'anulada', 'pendiente'])->default('pagada');
            $t->text('observacion')->nullable();
            $t->unsignedTinyInteger('version_operacion')->default(1);
            $t->string('snapshot_cliente', 250)->nullable();
            $t->json('snapshot_comprobante')->nullable();
            $t->timestamps();
            $t->softDeletes('eliminado_en');

            $t->unique(['id_sucursal', 'gestion', 'numero_ticket'], 'venta_sucursal_gestion_ticket_unique');
            $t->index(['id_usuario', 'fecha_venta', 'id_venta'], 'venta_id_usuario_fecha_index');
            $t->index(['fecha_venta', 'id_venta'], 'venta_fecha_index');
            $t->index(['id_institucion', 'id_cliente'], 'venta_institucion_cliente_index');
            $t->index(['id_sucursal', 'gestion'], 'venta_id_sucursal_gestion_index');
            $t->index(['id_sesion', 'fecha_venta'], 'venta_id_sesion_fecha_index');

            $t->foreign(['id_institucion', 'id_sucursal'], 'venta_id_institucion_id_sucursal_foreign')
                ->references(['id_institucion', 'id'])->on('sucursal')->restrictOnDelete();
            $t->foreign('id_sucursal', 'venta_id_sucursal_foreign')
                ->references('id')->on('sucursal')->restrictOnDelete();
            $t->foreign(['id_sucursal', 'gestion'], 'venta_id_sucursal_gestion_foreign')
                ->references(['id_sucursal', 'gestion'])->on('gestion_sucursal')->restrictOnDelete();
            $t->foreign('id_usuario', 'venta_id_usuario_foreign')
                ->references('id_persona')->on('usuario_interno')->restrictOnDelete();
            $t->foreign(['id_sesion', 'id_sucursal'], 'venta_id_sesion_id_sucursal_foreign')
                ->references(['id_sesion', 'id_sucursal'])->on('caja_sesion')->restrictOnDelete();
            $t->foreign(['id_institucion', 'id_cliente'], 'venta_cliente_foreign')
                ->references(['id_institucion', 'id_cliente'])->on('cliente')->restrictOnDelete();
        });

        Schema::create('detalle_venta', function (Blueprint $t) {
            $t->id('id_detalle_venta');
            $t->foreignId('id_venta')->constrained('venta', 'id_venta')->cascadeOnDelete();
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

            $t->index('id_venta', 'detalle_venta_id_venta_index');
            $t->index('id_producto', 'detalle_venta_id_producto_index');
            $t->index(['id_producto_presentacion', 'id_producto'], 'detalle_venta_presentacion_producto_index');

            $t->foreign(['id_producto_presentacion', 'id_producto'], 'detalle_venta_presentacion_producto_foreign')
                ->references(['id', 'id_producto'])->on('producto_presentacion')->restrictOnDelete();
        });

        Schema::create('pago_venta', function (Blueprint $t) {
            $t->id('id_pago_venta');
            $t->foreignId('id_venta')->constrained('venta', 'id_venta')->cascadeOnDelete();
            $t->foreignId('id_forma_pago')->constrained('forma_pago', 'id_forma_pago')->restrictOnDelete();
            $t->decimal('monto', 12, 2);
            $t->decimal('monto_recibido', 12, 2)->default(0);
            $t->decimal('cambio', 12, 2)->default(0);
            $t->unsignedBigInteger('id_sesion')->nullable();
            $t->dateTime('fecha_pago')->useCurrent();

            $t->index('id_venta', 'pago_venta_id_venta_index');
            $t->index('id_forma_pago', 'pago_venta_id_forma_pago_index');
            $t->index('id_sesion', 'pago_venta_id_sesion_index');

            $t->foreign('id_sesion', 'pago_venta_id_sesion_foreign')
                ->references('id_sesion')->on('caja_sesion')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pago_venta');
        Schema::dropIfExists('detalle_venta');
        Schema::dropIfExists('venta');
    }
};
