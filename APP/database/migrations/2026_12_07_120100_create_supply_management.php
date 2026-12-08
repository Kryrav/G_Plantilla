<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // En instalaciones actualizadas la cuenta ya fue separada de la identidad.
        $cuentas = Schema::hasTable('usuario_interno') ? 'usuario_interno' : 'persona';

        // Proveedores
        Schema::create('proveedor', function (Blueprint $t) {
            $t->id('id_proveedor');
            $t->string('ruc', 20)->unique();
            $t->string('razon_social', 200);
            $t->string('nombre_contacto', 100)->nullable();
            $t->string('telefono', 20)->nullable();
            $t->string('correo', 100)->nullable();
            $t->text('direccion')->nullable();
            $t->boolean('activo')->default(true);
            $t->timestamps();
            $t->softDeletes('eliminado_en');
        });

        // Cabecera de Entrada de Inventario
        Schema::create('entrada_inventario', function (Blueprint $t) use ($cuentas) {
            $t->id('id_entrada');
            $t->foreignId('id_proveedor')->constrained('proveedor', 'id_proveedor')->restrictOnDelete();
            $t->foreignId('id_persona')->constrained($cuentas, 'id_persona')->restrictOnDelete();
            $t->foreignId('id_sucursal')->constrained('sucursal')->restrictOnDelete();

            $t->string('numero_documento', 50)->nullable();
            $t->dateTime('fecha_entrada')->useCurrent();
            $t->text('observaciones')->nullable();
            $t->decimal('total_compra', 12, 2)->default(0);
            $t->enum('estado', ['registrada', 'anulada'])->default('registrada');
            $t->index(['id_sucursal', 'fecha_entrada'], 'entrada_sucursal_fecha_index');
        });

        // Detalle de Entrada (Lógica de conversión)
        Schema::create('detalle_entrada_inventario', function (Blueprint $t) {
            $t->id('id_detalle_entrada');
            $t->foreignId('id_entrada')->constrained('entrada_inventario', 'id_entrada')->cascadeOnDelete();

            // Relación directa al producto base y su presentación
            $t->foreignId('id_producto')->constrained('producto', 'id_producto')->restrictOnDelete();
            $t->foreignId('id_producto_presentacion')->constrained('producto_presentacion')->restrictOnDelete();

            $t->string('tipo_empaque_llegada', 50)->nullable(); // Ej: Caja, Fardo
            $t->decimal('cantidad_paquetes', 15, 3); // Cantidad recibida
            $t->decimal('unidades_por_paquete', 15, 3); // Unidades por empaque
            $t->decimal('total_unidades_base', 15, 3); // Total para stock

            $t->decimal('costo_por_paquete', 12, 2);
            $t->decimal('costo_por_unidad_base', 15, 6);
            $t->decimal('subtotal', 12, 2);

            $t->string('lote', 50)->nullable();
            $t->date('fecha_vencimiento')->nullable();
        });

        // Kardex
        Schema::create('movimiento_inventario', function (Blueprint $t) use ($cuentas) {
            $t->id('id_movimiento');
            $t->foreignId('id_producto')->constrained('producto', 'id_producto')->restrictOnDelete();
            $t->foreignId('id_persona')->constrained($cuentas, 'id_persona')->restrictOnDelete();
            $t->foreignId('id_sucursal')->constrained('sucursal')->restrictOnDelete();

            // Nueva relación (para que en ventas futuras)
            $t->foreignId('id_detalle_entrada')->nullable()->constrained('detalle_entrada_inventario', 'id_detalle_entrada')->restrictOnDelete();

            $t->enum('tipo', ['entrada', 'salida', 'ajuste_entrada', 'ajuste_salida']);
            $t->decimal('cantidad', 15, 3);
            $t->string('referencia', 100)->nullable(); // por si es una venta o ajuste manual
            $t->text('motivo')->nullable();
            $t->dateTime('fecha_movimiento')->useCurrent();
        });

        // FK pendiente de create_inventory_catalog
        Schema::table('producto', function (Blueprint $t) {
            $t->foreign('id_proveedor_preferente')
                ->references('id_proveedor')
                ->on('proveedor')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Primero quitamos la FK agregada a la tabla producto
        Schema::table('producto', fn (Blueprint $t) => $t->dropForeign(['id_proveedor_preferente']));
        foreach (['movimiento_inventario', 'detalle_entrada_inventario', 'entrada_inventario', 'proveedor'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
