<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institucion', function (Blueprint $t) {
            $t->id('id_institucion');
            $t->string('codigo', 30)->unique();
            $t->string('nombre', 150);
            $t->string('razon_social', 200)->nullable();
            $t->string('identificacion_tributaria', 30)->nullable();
            $t->string('direccion', 250)->nullable();
            $t->string('telefono', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('logo_path')->nullable();
            $t->boolean('status')->default(true);
            $t->timestamps();
        });
        Schema::create('institucion_contacto', function (Blueprint $t) {
            $t->id();
            $t->foreignId('id_institucion')->constrained('institucion', 'id_institucion')->restrictOnDelete();
            $t->string('tipo', 50);
            $t->string('nombre', 150);
            $t->string('telefono', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('direccion', 250)->nullable();
            $t->text('observaciones')->nullable();
            $t->boolean('activo')->default(true);
            $t->timestamps();
        });
        Schema::create('sucursal', function (Blueprint $t) {
            $t->id();
            $t->foreignId('id_institucion')->constrained('institucion', 'id_institucion')->restrictOnDelete();
            $t->string('codigo', 30);
            $t->string('nombre', 150);
            $t->string('direccion', 250)->nullable();
            $t->string('telefono', 30)->nullable();
            $t->string('zona_horaria', 80)->default('America/La_Paz');
            $t->boolean('activo')->default(true);
            $t->timestamps();
            $t->unique(['id_institucion', 'codigo']);
            $t->unique(['id_institucion', 'id']);
        });
        Schema::create('terminal', function (Blueprint $t) {
            $t->id();
            $t->foreignId('id_sucursal')->constrained('sucursal')->restrictOnDelete();
            $t->string('codigo', 30);
            $t->string('nombre', 100);
            $t->boolean('activo')->default(true);
            $t->timestamps();
            $t->unique(['id_sucursal', 'codigo']);
            $t->unique(['id_sucursal', 'nombre']);
        });
        Schema::create('rol', function (Blueprint $t) {
            $t->id('idrol');
            $t->string('codigo', 50)->unique();
            $t->string('nombrerol', 80)->unique();
            $t->text('descripcion')->nullable();
            $t->boolean('status')->default(true);
            $t->unsignedBigInteger('version_permisos')->default(1);
            $t->timestamps();
        });
        Schema::create('persona', function (Blueprint $t) {
            $t->id('id_persona');
            $t->string('ci', 30)->nullable()->unique();
            $t->string('nombre', 80);
            $t->string('apellido', 100);
            $t->string('email')->unique();
            $t->string('usuario', 50)->unique();
            $t->string('password');
            $t->string('cel', 30)->nullable();
            $t->string('cargo', 100)->nullable();
            $t->unsignedTinyInteger('status')->default(1);
            $t->foreignId('id_rol')->constrained('rol', 'idrol')->restrictOnDelete();
            $t->foreignId('id_sucursal_default')->nullable()->constrained('sucursal')->restrictOnDelete();
            $t->unsignedBigInteger('auth_version')->default(1);
            $t->boolean('must_change_password')->default(true);
            $t->timestamp('email_verified_at')->nullable();
            $t->text('two_factor_secret')->nullable();
            $t->text('two_factor_recovery_codes')->nullable();
            $t->timestamp('two_factor_confirmed_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
            $t->index(['status', 'id_rol']);
        });
        Schema::create('persona_sucursal', function (Blueprint $t) {
            $t->foreignId('id_usuario')->constrained('persona', 'id_persona')->restrictOnDelete();
            $t->foreignId('id_sucursal')->constrained('sucursal')->restrictOnDelete();
            $t->boolean('activo')->default(true);
            $t->timestamps();
            $t->primary(['id_usuario', 'id_sucursal']);
            $t->index(['id_sucursal', 'id_usuario']);
        });
        Schema::create('terminal_usuario', function (Blueprint $t) {
            $t->foreignId('id_terminal')->constrained('terminal')->restrictOnDelete();
            $t->foreignId('id_usuario')->constrained('persona', 'id_persona')->restrictOnDelete();
            $t->timestamps();
            $t->primary(['id_terminal', 'id_usuario']);
        });
        Schema::create('capacidad', function (Blueprint $t) {
            $t->string('codigo', 80)->primary();
            $t->string('descripcion', 200);
            $t->boolean('activo')->default(true);
        });
        Schema::create('modulo', function (Blueprint $t) {
            $t->id('idmodulo');
            $t->string('codigo', 60)->unique();
            $t->string('titulo', 100);
            $t->string('capacidad_base', 80);
            $t->foreign('capacidad_base')->references('codigo')->on('capacidad')->restrictOnDelete();
            $t->string('ruta_nombre', 100)->nullable();
            $t->foreignId('parent_id')->nullable()->constrained('modulo', 'idmodulo')->restrictOnDelete();
            $t->boolean('implemented')->default(true);
            $t->boolean('status')->default(true);
            $t->timestamps();
        });
        Schema::create('permisos', function (Blueprint $t) {
            $t->id('idpermiso');
            $t->foreignId('rolid')->constrained('rol', 'idrol')->restrictOnDelete();
            $t->foreignId('moduloid')->constrained('modulo', 'idmodulo')->restrictOnDelete();
            foreach (['r', 'w', 'u', 'd'] as $flag) {
                $t->boolean($flag)->default(false);
            }
            $t->unique(['rolid', 'moduloid']);
        });
        Schema::create('rol_capacidad', function (Blueprint $t) {
            $t->foreignId('id_rol')->constrained('rol', 'idrol')->restrictOnDelete();
            $t->string('capacidad', 80);
            $t->foreign('capacidad')->references('codigo')->on('capacidad')->restrictOnDelete();
            $t->enum('alcance', ['propio', 'sucursal', 'global']);
            $t->primary(['id_rol', 'capacidad']);
        });
        Schema::create('menu_item', function (Blueprint $t) {
            $t->id('idmenu_item');
            $t->foreignId('modulo_id')->nullable()->constrained('modulo', 'idmodulo')->restrictOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('menu_item', 'idmenu_item')->restrictOnDelete();
            $t->string('titulo', 100);
            $t->string('ruta_nombre', 100)->nullable();
            $t->string('icono', 30)->nullable();
            $t->unsignedInteger('orden')->default(0);
            $t->boolean('visible')->default(true);
            $t->boolean('implemented')->default(true);
            $t->boolean('status')->default(true);
            $t->timestamps();
        });
        Schema::create('configuracion', function (Blueprint $t) {
            $t->id('id_config');
            $t->foreignId('id_institucion')->constrained('institucion', 'id_institucion')->restrictOnDelete();
            $t->foreignId('id_sucursal')->nullable()->constrained('sucursal')->restrictOnDelete();
            $t->unsignedBigInteger('scope_sucursal')->storedAs('coalesce(id_sucursal, 0)');
            $t->string('clave', 100);
            $t->string('grupo', 30);
            $t->enum('tipo_dato', ['string', 'boolean', 'integer', 'decimal', 'json']);
            $t->json('valor');
            $t->boolean('permite_sobrescritura')->default(false);
            $t->boolean('protegido')->default(false);
            $t->boolean('status')->default(true);
            $t->unsignedBigInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['id_institucion', 'scope_sucursal', 'clave'], 'configuracion_ambito_clave_unique');
            $t->foreign(['id_institucion', 'id_sucursal'])->references(['id_institucion', 'id'])->on('sucursal')->restrictOnDelete();
        });
        Schema::create('gestion', function (Blueprint $t) {
            $t->unsignedSmallInteger('gestion')->primary();
            $t->date('fecha_inicio');
            $t->date('fecha_fin');
            $t->text('descripcion')->nullable();
            $t->boolean('status')->default(true);
        });
        Schema::create('gestion_sucursal', function (Blueprint $t) {
            $t->foreignId('id_sucursal')->constrained('sucursal')->restrictOnDelete();
            $t->unsignedSmallInteger('gestion');
            $t->foreign('gestion')->references('gestion')->on('gestion')->restrictOnDelete();
            $t->boolean('cerrada')->default(false);
            $t->timestamp('cerrada_en')->nullable();
            $t->foreignId('cerrada_por')->nullable()->constrained('persona', 'id_persona')->restrictOnDelete();
            $t->primary(['id_sucursal', 'gestion']);
        });
        Schema::create('correlativo', function (Blueprint $t) {
            $t->id('id_correlativo');
            $t->foreignId('id_sucursal')->constrained('sucursal')->restrictOnDelete();
            $t->unsignedSmallInteger('gestion');
            $t->string('clave', 40);
            $t->unsignedBigInteger('ultimo')->default(0);
            $t->unique(['id_sucursal', 'clave', 'gestion']);
            $t->foreign(['id_sucursal', 'gestion'])->references(['id_sucursal', 'gestion'])->on('gestion_sucursal')->restrictOnDelete();
        });
        Schema::create('auditoria_operacion', function (Blueprint $t) {
            $t->id();
            $t->foreignId('id_usuario')->nullable()->constrained('persona', 'id_persona')->restrictOnDelete();
            $t->foreignId('id_sucursal')->nullable()->constrained('sucursal')->restrictOnDelete();
            $t->string('operacion', 100);
            $t->string('referencia', 150);
            $t->json('datos');
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->uuid('request_id');
            $t->timestamp('fecha')->useCurrent();
            $t->index(['id_sucursal', 'fecha']);
            $t->index(['id_usuario', 'fecha']);
        });
        Schema::create('login_intentos', function (Blueprint $t) {
            $t->id('id_intento');
            $t->string('usuario', 100);
            $t->boolean('exitoso');
            $t->string('ip_address', 45);
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('fecha_intento')->useCurrent();
            $t->index(['usuario', 'fecha_intento']);
        });
        Schema::create('autorizacion_operacion', function (Blueprint $t) {
            $t->id();
            $t->foreignId('id_sucursal')->nullable()->constrained('sucursal')->restrictOnDelete();
            $t->foreignId('solicitante')->constrained('persona', 'id_persona')->restrictOnDelete();
            $t->foreignId('aprobador')->nullable()->constrained('persona', 'id_persona')->restrictOnDelete();
            $t->foreignId('ejecutor')->nullable()->constrained('persona', 'id_persona')->restrictOnDelete();
            $t->string('accion', 80);
            $t->string('documento', 100);
            $t->string('motivo', 255);
            $t->json('payload');
            $t->string('huella', 64);
            $t->enum('estado', ['solicitada', 'autorizada', 'rechazada', 'ejecutada'])->default('solicitada');
            $t->unsignedBigInteger('version')->default(1);
            $t->timestamp('fecha')->useCurrent();
            $t->timestamp('expira_en');
            $t->timestamp('fecha_aprobacion')->nullable();
            $t->timestamp('fecha_ejecucion')->nullable();
            $t->json('resultado')->nullable();
        });
        Schema::create('operacion_idempotente', function (Blueprint $t) {
            $t->id();
            $t->foreignId('id_usuario')->constrained('persona', 'id_persona')->restrictOnDelete();
            $t->foreignId('id_sucursal')->nullable()->constrained('sucursal')->restrictOnDelete();
            $t->unsignedBigInteger('scope_sucursal')->storedAs('coalesce(id_sucursal, 0)');
            $t->string('operacion', 60);
            $t->string('clave', 80);
            $t->string('huella', 64);
            $t->json('resultado')->nullable();
            $t->timestamp('fecha')->useCurrent();
            $t->unique(['id_usuario', 'scope_sucursal', 'operacion', 'clave'], 'idempotencia_ambito_unique');
        });
        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->constrained('persona', 'id_persona')->restrictOnDelete();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE gestion ADD CONSTRAINT gestion_fechas_check CHECK (fecha_inicio <= fecha_fin)');
            DB::statement('ALTER TABLE autorizacion_operacion ADD CONSTRAINT aprobador_distinto_check CHECK (aprobador IS NULL OR aprobador <> solicitante)');
            DB::statement('ALTER TABLE persona ADD CONSTRAINT persona_status_check CHECK (status IN (0,1,2))');
            DB::statement('ALTER TABLE permisos ADD CONSTRAINT permisos_flags_check CHECK (r IN (0,1) AND w IN (0,1) AND u IN (0,1) AND d IN (0,1))');
        }
    }

    public function down(): void
    {
        foreach (['sessions', 'password_reset_tokens', 'operacion_idempotente', 'autorizacion_operacion', 'login_intentos', 'auditoria_operacion', 'correlativo', 'gestion_sucursal', 'gestion', 'configuracion', 'menu_item', 'rol_capacidad', 'permisos', 'modulo', 'capacidad', 'terminal_usuario', 'persona_sucursal', 'persona', 'rol', 'terminal', 'sucursal', 'institucion_contacto', 'institucion'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
