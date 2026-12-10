<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catalogos comerciales base: formas de pago, clientes y estados.
     * Solo tablas nuevas; no modifica el esquema existente.
     */
    public function up(): void
    {
        // Estados del ciclo de vida del pedido (administrables)
        Schema::create('pedido_estado', function (Blueprint $t) {
            $t->id('id_estado_pedido');
            $t->string('codigo', 30)->unique();
            $t->string('nombre', 80);
            $t->string('descripcion', 250)->nullable();
            $t->string('color', 20)->nullable();
            $t->unsignedSmallInteger('orden')->default(0);
            $t->boolean('es_inicial')->default(false);
            $t->boolean('es_final')->default(false);
            $t->boolean('permite_recojo')->default(false);
            $t->boolean('es_sistema')->default(false);
            $t->boolean('activo')->default(true);
            $t->timestamps();
        });

        // Estados del pago del pedido (controlados por el sistema)
        Schema::create('pedido_pago_estado', function (Blueprint $t) {
            $t->id('id_estado_pago');
            $t->string('codigo', 30)->unique();
            $t->string('nombre', 80);
            $t->string('descripcion', 250)->nullable();
            $t->string('color', 20)->nullable();
            $t->unsignedSmallInteger('orden')->default(0);
            $t->boolean('es_final')->default(false);
            $t->boolean('es_sistema')->default(true);
            $t->boolean('activo')->default(true);
            $t->timestamps();
        });

        // Formas de pago por institucion
        Schema::create('forma_pago', function (Blueprint $t) {
            $t->id('id_forma_pago');
            $t->foreignId('id_institucion')->constrained('institucion', 'id_institucion')->restrictOnDelete();
            $t->string('codigo', 30);
            $t->string('nombre', 50);
            $t->boolean('es_efectivo')->default(false);
            $t->boolean('requiere_cambio')->default(false);
            $t->boolean('activo')->default(true);
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();

            $t->unique(['id_institucion', 'codigo'], 'forma_pago_institucion_codigo_unique');
            $t->unique(['id_institucion', 'nombre'], 'forma_pago_institucion_nombre_unique');
            $t->unique(['id_institucion', 'id_forma_pago'], 'forma_pago_institucion_id_unique');
        });

        // Cliente comercial por institucion (no comparte identidad con persona)
        Schema::create('cliente', function (Blueprint $t) {
            $t->id('id_cliente');
            $t->foreignId('id_institucion')->constrained('institucion', 'id_institucion')->restrictOnDelete();
            $t->string('nombre', 100);
            $t->string('apellido', 100)->nullable();
            $t->string('tipo_documento', 15)->default('CI');
            $t->string('numero_documento', 30);
            $t->string('telefono', 30)->nullable();
            $t->string('email', 150)->nullable();
            $t->string('direccion', 250)->nullable();
            $t->boolean('activo')->default(true);
            $t->timestamps();
            $t->softDeletes('eliminado_en');

            $t->unique(['id_institucion', 'tipo_documento', 'numero_documento'], 'cliente_institucion_documento_unique');
            $t->unique(['id_institucion', 'id_cliente'], 'cliente_institucion_id_unique');
            $t->index(['id_institucion', 'activo', 'eliminado_en', 'nombre', 'id_cliente'], 'cliente_busqueda_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cliente');
        Schema::dropIfExists('forma_pago');
        Schema::dropIfExists('pedido_pago_estado');
        Schema::dropIfExists('pedido_estado');
    }
};
