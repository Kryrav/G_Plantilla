<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::table('usuario_interno')->whereNull('id_persona_datos')->exists()) {
            throw new LogicException('Hay cuentas internas sin ficha personal.');
        }

        Schema::withoutForeignKeyConstraints(function () {
            $legacy = array_values(array_intersect(
                ['ci', 'nombre', 'apellido', 'cel', 'cargo'],
                Schema::getColumnListing('usuario_interno'),
            ));
            $ciIndex = collect(Schema::getIndexes('usuario_interno'))
                ->first(fn ($index) => $index['unique'] && $index['columns'] === ['ci']);
            if ($ciIndex) {
                Schema::table('usuario_interno', fn (Blueprint $table) => $table->dropUnique($ciIndex['name']));
            }
            if ($legacy !== []) {
                Schema::table('usuario_interno', fn (Blueprint $table) => $table->dropColumn($legacy));
            }
            Schema::table('usuario_interno', fn (Blueprint $table) => $table->unsignedBigInteger('id_persona_datos')->nullable(false)->change());
        });
        if (Schema::hasTable('persona_datos') && ! Schema::hasTable('persona')) {
            Schema::rename('persona_datos', 'persona');
        }
    }

    public function down(): void
    {
        throw new LogicException('Para regresar al esquema anterior, restaura el respaldo previo a la migración de personal.');
    }
};
