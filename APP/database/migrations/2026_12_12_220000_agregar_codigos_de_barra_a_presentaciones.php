<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('producto_presentacion', fn (Blueprint $table) => $table->string('codigo_barras', 50)->nullable());

        Schema::create('codigo_barra_catalogo', function (Blueprint $table): void {
            $table->string('codigo', 50)->primary();
            $table->foreignId('id_producto')->nullable()->unique()->constrained('producto', 'id_producto')->cascadeOnDelete();
            $table->foreignId('id_presentacion')->nullable()->unique()->constrained('producto_presentacion')->cascadeOnDelete();
        });

        DB::table('codigo_barra_catalogo')->insertUsing(
            ['codigo', 'id_producto'],
            DB::table('producto')->select('codigo_barras', 'id_producto')->whereNotNull('codigo_barras')->where('codigo_barras', '<>', ''),
        );

        // Mantiene un único índice de búsqueda para códigos de unidad y de presentación, incluso en importaciones.
        $this->sincronizar('producto', 'id_producto', 'id_producto');
        $this->sincronizar('producto_presentacion', 'id', 'id_presentacion');
    }

    private function sincronizar(string $tabla, string $clave, string $referencia): void
    {
        $registrar = "INSERT INTO codigo_barra_catalogo (codigo, {$referencia})
            SELECT NEW.codigo_barras, NEW.{$clave} WHERE NEW.codigo_barras IS NOT NULL AND NEW.codigo_barras <> '';";
        $reemplazar = "DELETE FROM codigo_barra_catalogo WHERE {$referencia} = OLD.{$clave}; {$registrar}";

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER {$tabla}_codigo_alta AFTER INSERT ON {$tabla} BEGIN {$registrar} END");
            DB::unprepared("CREATE TRIGGER {$tabla}_codigo_cambio AFTER UPDATE OF codigo_barras ON {$tabla}
                WHEN OLD.codigo_barras IS NOT NEW.codigo_barras BEGIN {$reemplazar} END");

            return;
        }

        DB::unprepared("CREATE TRIGGER {$tabla}_codigo_alta AFTER INSERT ON {$tabla} FOR EACH ROW BEGIN {$registrar} END");
        DB::unprepared("CREATE TRIGGER {$tabla}_codigo_cambio AFTER UPDATE ON {$tabla} FOR EACH ROW
            BEGIN IF NOT (BINARY OLD.codigo_barras <=> BINARY NEW.codigo_barras) THEN {$reemplazar} END IF; END");
    }

    public function down(): void
    {
        foreach (['producto', 'producto_presentacion'] as $tabla) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$tabla}_codigo_alta");
            DB::unprepared("DROP TRIGGER IF EXISTS {$tabla}_codigo_cambio");
        }
        Schema::dropIfExists('codigo_barra_catalogo');
        Schema::table('producto_presentacion', fn (Blueprint $table) => $table->dropColumn('codigo_barras'));
    }
};
