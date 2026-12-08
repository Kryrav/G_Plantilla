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
        $conDetalle = Schema::hasColumn('movimiento_inventario', 'id_detalle_entrada');
        $this->verificarDatos($conDetalle);

        foreach (['entrada_inventario', 'movimiento_inventario'] as $nombre) {
            $referencia = collect(Schema::getForeignKeys($nombre))->firstWhere('columns', ['id_persona']);
            if ($referencia && $referencia['foreign_table'] === 'usuario_interno') {
                continue;
            }
            Schema::table($nombre, function (Blueprint $table) use ($referencia) {
                if ($referencia) {
                    $table->dropForeign(['id_persona']);
                }
                $table->foreign('id_persona')->references('id_persona')->on('usuario_interno')->restrictOnDelete();
            });
        }

        Schema::table('producto_presentacion', fn (Blueprint $table) => $table->unique(['id', 'id_producto'], 'presentacion_producto_unico'));
        Schema::table('entrada_inventario', fn (Blueprint $table) => $table->unique(['id_entrada', 'id_sucursal'], 'entrada_sucursal_unica'));
        Schema::table('detalle_entrada_inventario', fn (Blueprint $table) => $table->unsignedBigInteger('id_sucursal')->nullable());
        DB::table('detalle_entrada_inventario')->update([
            'id_sucursal' => DB::raw('(SELECT id_sucursal FROM entrada_inventario WHERE entrada_inventario.id_entrada = detalle_entrada_inventario.id_entrada)'),
        ]);
        Schema::table('detalle_entrada_inventario', function (Blueprint $table) {
            $table->unsignedBigInteger('id_sucursal')->nullable(false)->change();
            $table->dropForeign(['id_entrada']);
            $table->foreign(['id_entrada', 'id_sucursal'], 'detalle_entrada_sucursal_fk')
                ->references(['id_entrada', 'id_sucursal'])->on('entrada_inventario')->restrictOnDelete();
            $table->foreign(['id_producto_presentacion', 'id_producto'], 'detalle_presentacion_producto_fk')
                ->references(['id', 'id_producto'])->on('producto_presentacion')->restrictOnDelete();
            $table->unique(['id_detalle_entrada', 'id_producto', 'id_sucursal'], 'detalle_producto_sucursal_unico');
        });
        Schema::table('movimiento_inventario', function (Blueprint $table) use ($conDetalle) {
            if (! $conDetalle) {
                $table->unsignedBigInteger('id_detalle_entrada')->nullable();
            }
            $table->foreign(['id_detalle_entrada', 'id_producto', 'id_sucursal'], 'movimiento_detalle_contexto_fk')
                ->references(['id_detalle_entrada', 'id_producto', 'id_sucursal'])->on('detalle_entrada_inventario')->restrictOnDelete();
        });
    }

    private function verificarDatos(bool $conDetalle): void
    {
        foreach (['entrada_inventario', 'movimiento_inventario'] as $nombre) {
            if (DB::table("$nombre as registro")->leftJoin('usuario_interno as cuenta', 'cuenta.id_persona', '=', 'registro.id_persona')
                ->whereNull('cuenta.id_persona')->exists()) {
                throw new LogicException("Revisa la cuenta responsable de los registros en $nombre antes de migrar.");
            }
        }
        if (DB::table('detalle_entrada_inventario as detalle')->join('producto_presentacion as presentacion', 'presentacion.id', '=', 'detalle.id_producto_presentacion')
            ->whereColumn('detalle.id_producto', '!=', 'presentacion.id_producto')->exists()) {
            throw new LogicException('Hay detalles de entrada cuya presentación corresponde a otro producto.');
        }
        if ($conDetalle && DB::table('movimiento_inventario as movimiento')
            ->leftJoin('detalle_entrada_inventario as detalle', 'detalle.id_detalle_entrada', '=', 'movimiento.id_detalle_entrada')
            ->leftJoin('entrada_inventario as entrada', 'entrada.id_entrada', '=', 'detalle.id_entrada')
            ->whereNotNull('movimiento.id_detalle_entrada')
            ->where(fn ($query) => $query->whereNull('detalle.id_detalle_entrada')
                ->orWhereColumn('movimiento.id_producto', '!=', 'detalle.id_producto')
                ->orWhereColumn('movimiento.id_sucursal', '!=', 'entrada.id_sucursal'))->exists()) {
            throw new LogicException('Hay movimientos cuyo detalle de entrada pertenece a otro producto o sucursal, o ya no existe.');
        }
    }

    public function down(): void
    {
        throw new LogicException('Para restaurar la estructura anterior de inventario, utiliza el respaldo previo a la migración.');
    }
};
