<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Categorías
        Schema::create('categoria', function (Blueprint $t) {
            $t->id('id_categoria');
            $t->string('nombre', 100)->unique();
            $t->text('descripcion')->nullable();
            $t->boolean('activo')->default(true);
            $t->timestamps();
            $t->softDeletes('eliminado_en');
            $t->index('activo');
        });

        // Productos (Maestro)
        Schema::create('producto', function (Blueprint $t) {
            $t->id('id_producto');
            $t->string('codigo_barras', 50)->nullable()->unique();
            $t->string('nombre', 150);
            $t->text('descripcion')->nullable();
            $t->string('imagen_path')->nullable(); // Imagen del producto
            
            $t->foreignId('id_categoria')->constrained('categoria', 'id_categoria')->restrictOnDelete();
            
            // La FK real se crea en create_supply_management
            $t->unsignedBigInteger('id_proveedor_preferente')->nullable()->index();
            
            $t->decimal('precio_compra', 12, 2)->default(0);
            $t->decimal('precio_venta', 12, 2)->default(0);
            $t->boolean('activo')->default(true);
            $t->timestamps();
            $t->softDeletes('eliminado_en');
            $t->index(['activo', 'eliminado_en', 'nombre', 'id_producto'], 'producto_catalogo_index');
        });

        // Presentaciones de venta (Precios y conversión)
        Schema::create('producto_presentacion', function (Blueprint $t) {
            $t->id();
            $t->foreignId('id_producto')->constrained('producto', 'id_producto')->cascadeOnDelete();
            $t->string('nombre', 100);
            $t->decimal('unidades_por_presentacion', 15, 3); // Ej: Caja = 24
            $t->enum('modo', ['automatico', 'independiente', 'volumen'])->default('automatico');
            $t->decimal('precio', 12, 2)->nullable();
            $t->decimal('umbral', 15, 3)->nullable();
            $t->decimal('descuento_pct', 5, 2)->default(0);
            $t->boolean('activo')->default(true);
            $t->timestamps();
            $t->index(['id_producto', 'activo'], 'producto_presentacion_catalogo_index');
        });

        // Stock por sucursal (Unidad base)
        Schema::create('stock_actual', function (Blueprint $t) {
            $t->foreignId('id_producto')->constrained('producto', 'id_producto')->restrictOnDelete();
            $t->foreignId('id_sucursal')->constrained('sucursal')->restrictOnDelete();
            $t->decimal('cantidad_disponible', 15, 3)->default(0);
            $t->decimal('stock_minimo', 15, 3)->default(0);
            $t->timestamp('ultima_actualizacion')->useCurrent()->useCurrentOnUpdate();
            $t->primary(['id_producto', 'id_sucursal']);
            $t->index(['id_sucursal', 'cantidad_disponible'], 'stock_sucursal_cantidad_index');
        });

        // Restricciones de integridad
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE producto ADD CONSTRAINT producto_importes_check CHECK (precio_compra >= 0 AND precio_venta >= 0)');
            DB::statement('ALTER TABLE producto_presentacion ADD CONSTRAINT producto_presentacion_valores_check CHECK (unidades_por_presentacion > 0 AND descuento_pct >= 0 AND descuento_pct <= 100)');
            DB::statement('ALTER TABLE stock_actual ADD CONSTRAINT stock_actual_cantidad_check CHECK (cantidad_disponible >= 0 AND stock_minimo >= 0)');
        }
    }

    public function down(): void
    {
        foreach (['stock_actual', 'producto_presentacion', 'producto', 'categoria'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};