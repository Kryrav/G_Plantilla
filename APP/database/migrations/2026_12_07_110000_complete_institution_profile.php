<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institucion', function (Blueprint $table) {
            $table->string('sigla', 30)->nullable();
            $table->string('eslogan', 200)->nullable();
            $table->text('descripcion')->nullable();
            $table->text('mision')->nullable();
            $table->text('vision')->nullable();
            $table->string('sitio_web', 500)->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->string('horario_atencion', 200)->nullable();
            $table->unsignedBigInteger('version')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('institucion', fn (Blueprint $table) => $table->dropColumn([
            'sigla', 'eslogan', 'descripcion', 'mision', 'vision',
            'sitio_web', 'maps_url', 'horario_atencion', 'version',
        ]));
    }
};
