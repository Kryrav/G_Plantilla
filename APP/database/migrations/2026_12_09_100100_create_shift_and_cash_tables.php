<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Turnos operativos y caja (apertura/cierre por sesion).
     * Depende de: sucursal, terminal, usuario_interno y forma_pago.
     * Solo tablas nuevas; no modifica el esquema existente.
     */
    public function up(): void
    {
        // Catalogo de turnos por sucursal
        Schema::create('turno', function (Blueprint $t) {
            $t->id('id_turno');
            $t->unsignedBigInteger('id_institucion');
            $t->unsignedBigInteger('id_sucursal');
            $t->string('codigo', 30);
            $t->string('nombre', 80);
            $t->time('hora_inicio');
            $t->time('hora_fin');
            $t->unsignedSmallInteger('orden');
            $t->boolean('activo')->default(true);
            $t->timestamps();

            $t->unique(['id_sucursal', 'codigo'], 'turno_sucursal_codigo_unique');
            $t->unique(['id_sucursal', 'orden'], 'turno_sucursal_orden_unique');
            $t->index(['id_institucion', 'id_sucursal'], 'turno_institucion_sucursal_index');

            $t->foreign(['id_institucion', 'id_sucursal'], 'turno_id_institucion_id_sucursal_foreign')
                ->references(['id_institucion', 'id'])->on('sucursal')->restrictOnDelete();
            $t->foreign('id_sucursal', 'turno_id_sucursal_foreign')
                ->references('id')->on('sucursal')->restrictOnDelete();
        });

        // Asignacion de un turno a un vendedor en una fecha/sucursal
        Schema::create('turno_asignacion', function (Blueprint $t) {
            $t->id('id_asignacion');
            $t->unsignedBigInteger('id_institucion');
            $t->unsignedBigInteger('id_sucursal');
            $t->unsignedBigInteger('id_turno');
            $t->unsignedBigInteger('id_usuario');
            $t->date('fecha');
            $t->enum('estado', ['programado', 'en_curso', 'cerrado', 'anulado'])->default('programado');
            $t->string('observaciones', 255)->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();

            $t->unique(['id_sucursal', 'id_usuario', 'fecha', 'id_turno'], 'turno_asignacion_unica');
            $t->unique(['id_asignacion', 'id_usuario'], 'turno_asignacion_usuario_unique');
            $t->unique(['id_asignacion', 'id_sucursal'], 'turno_asignacion_sucursal_unique');
            $t->index(['id_sucursal', 'fecha', 'id_turno'], 'turno_asignacion_fecha_index');
            $t->index(['id_usuario', 'fecha'], 'turno_asignacion_usuario_index');
            $t->index('id_turno', 'turno_asignacion_turno_index');
            $t->index('created_by', 'turno_asignacion_created_by_index');

            $t->foreign(['id_institucion', 'id_sucursal'], 'turno_asignacion_id_institucion_id_sucursal_foreign')
                ->references(['id_institucion', 'id'])->on('sucursal')->restrictOnDelete();
            $t->foreign('id_sucursal', 'turno_asignacion_id_sucursal_foreign')
                ->references('id')->on('sucursal')->restrictOnDelete();
            $t->foreign('id_turno', 'turno_asignacion_id_turno_foreign')
                ->references('id_turno')->on('turno')->restrictOnDelete();
            $t->foreign('id_usuario', 'turno_asignacion_id_usuario_foreign')
                ->references('id_persona')->on('usuario_interno')->restrictOnDelete();
            $t->foreign('created_by', 'turno_asignacion_created_by_foreign')
                ->references('id_persona')->on('usuario_interno')->restrictOnDelete();
        });

        // Sesion de caja: una por turno asignado; guarda totales y ganancia
        Schema::create('caja_sesion', function (Blueprint $t) {
            $t->id('id_sesion');
            $t->unsignedBigInteger('id_institucion');
            $t->unsignedBigInteger('id_sucursal');
            $t->unsignedBigInteger('id_terminal')->nullable();
            $t->unsignedBigInteger('id_turno_asignacion');
            $t->unsignedBigInteger('id_usuario');
            $t->dateTime('fecha_apertura')->useCurrent();
            $t->dateTime('fecha_cierre')->nullable();
            $t->decimal('monto_inicial', 12, 2)->default(0);
            $t->decimal('monto_final_declarado', 12, 2)->nullable();
            $t->decimal('total_ventas', 12, 2)->default(0);
            $t->decimal('total_efectivo', 12, 2)->default(0);
            $t->decimal('total_otros', 12, 2)->default(0);
            $t->decimal('total_egresos', 12, 2)->default(0);
            $t->decimal('ganancia_estimada', 12, 2)->default(0);
            $t->decimal('efectivo_esperado', 12, 2)->nullable();
            $t->decimal('diferencia', 12, 2)->nullable();
            $t->enum('estado', ['abierta', 'cerrada'])->default('abierta');
            $t->text('observaciones')->nullable();
            $t->string('motivo_diferencia', 255)->nullable();
            $t->unsignedTinyInteger('version_operacion')->default(1);
            $t->unsignedBigInteger('usuario_abierto')->nullable()
                ->storedAs("CASE WHEN estado = 'abierta' THEN id_usuario ELSE NULL END");
            $t->unsignedBigInteger('terminal_abierta')->nullable()
                ->storedAs("CASE WHEN estado = 'abierta' THEN id_terminal ELSE NULL END");
            $t->timestamps();

            $t->unique('usuario_abierto', 'caja_sesion_usuario_abierto_unique');
            $t->unique('terminal_abierta', 'caja_sesion_terminal_abierta_unique');
            $t->unique(['id_sesion', 'id_sucursal'], 'caja_sesion_sucursal_unique');
            $t->index(['id_usuario', 'estado'], 'caja_sesion_usuario_estado_index');
            $t->index(['id_usuario', 'fecha_apertura', 'id_sesion'], 'caja_sesion_usuario_fecha_index');
            $t->index(['id_sucursal', 'fecha_apertura'], 'caja_sesion_sucursal_fecha_index');
            $t->index(['id_turno_asignacion', 'estado'], 'caja_sesion_turno_estado_index');
            $t->index('id_terminal', 'caja_sesion_id_terminal_foreign');

            $t->foreign(['id_institucion', 'id_sucursal'], 'caja_sesion_id_institucion_id_sucursal_foreign')
                ->references(['id_institucion', 'id'])->on('sucursal')->restrictOnDelete();
            $t->foreign('id_sucursal', 'caja_sesion_id_sucursal_foreign')
                ->references('id')->on('sucursal')->restrictOnDelete();
            $t->foreign('id_terminal', 'caja_sesion_id_terminal_foreign')
                ->references('id')->on('terminal')->restrictOnDelete();
            $t->foreign(['id_turno_asignacion', 'id_usuario'], 'caja_sesion_turno_usuario_foreign')
                ->references(['id_asignacion', 'id_usuario'])->on('turno_asignacion')->restrictOnDelete();
            $t->foreign(['id_turno_asignacion', 'id_sucursal'], 'caja_sesion_turno_sucursal_foreign')
                ->references(['id_asignacion', 'id_sucursal'])->on('turno_asignacion')->restrictOnDelete();
            $t->foreign('id_usuario', 'caja_sesion_id_usuario_foreign')
                ->references('id_persona')->on('usuario_interno')->restrictOnDelete();
        });

        // Movimientos de dinero dentro de una sesion (no toca stock)
        Schema::create('caja_movimiento', function (Blueprint $t) {
            $t->id('id_movimiento_caja');
            $t->foreignId('id_sesion')->constrained('caja_sesion', 'id_sesion')->restrictOnDelete();
            $t->foreignId('id_usuario')->constrained('usuario_interno', 'id_persona')->restrictOnDelete();
            $t->foreignId('id_forma_pago')->nullable()->constrained('forma_pago', 'id_forma_pago')->restrictOnDelete();
            $t->enum('tipo', ['venta', 'abono', 'ingreso', 'retiro', 'devolucion']);
            $t->decimal('monto', 12, 2);
            $t->boolean('efectivo')->default(false);
            $t->string('origen', 80);
            $t->string('motivo', 255)->nullable();
            $t->dateTime('fecha')->useCurrent();

            $t->unique(['id_sesion', 'origen'], 'caja_movimiento_sesion_origen_unique');
            $t->index('id_sesion', 'caja_movimiento_id_sesion_index');
            $t->index('id_usuario', 'caja_movimiento_id_usuario_index');
            $t->index('id_forma_pago', 'caja_movimiento_id_forma_pago_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caja_movimiento');
        Schema::dropIfExists('caja_sesion');
        Schema::dropIfExists('turno_asignacion');
        Schema::dropIfExists('turno');
    }
};
