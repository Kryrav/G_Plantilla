<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('producto_presentacion')->select('id_producto', 'nombre')->groupBy('id_producto', 'nombre')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new LogicException('Concilia los nombres duplicados de presentaciones del mismo producto antes de actualizar.');
        }

        Schema::create('unidad_medida', function (Blueprint $table) {
            $table->id('id_unidad');
            $table->string('codigo', 24)->unique();
            $table->string('nombre', 80);
            $table->string('simbolo', 24);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        $unidades = [
            'unidad' => ['Unidad', 'ud'], 'kg' => ['Kilogramo', 'kg'], 'g' => ['Gramo', 'g'],
            'l' => ['Litro', 'L'], 'ml' => ['Mililitro', 'mL'], 'm' => ['Metro', 'm'],
        ];
        foreach (DB::table('producto')->distinct()->pluck('unidad_base') as $codigo) {
            $unidades[$codigo] ??= [ucfirst($codigo), $codigo];
        }
        foreach ($unidades as $codigo => [$nombre, $simbolo]) {
            DB::table('unidad_medida')->insertOrIgnore([
                'codigo' => $codigo, 'nombre' => $nombre, 'simbolo' => $simbolo,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Schema::table('producto_presentacion', function (Blueprint $table) {
            $table->unique(['id_producto', 'nombre'], 'presentacion_producto_nombre_unico');
        });

        $unidad = 'NOT EXISTS (SELECT 1 FROM unidad_medida u WHERE u.codigo = NEW.unidad_base)';
        $this->trigger('catalogo_unidad_producto_alta', 'INSERT', 'producto', $unidad, 'El producto requiere una unidad de medida registrada.');
        $this->trigger('catalogo_unidad_producto_cambio', 'UPDATE', 'producto', $unidad.' OR (
            NEW.unidad_base <> OLD.unidad_base AND (
                EXISTS (SELECT 1 FROM lote_inventario l WHERE l.id_producto = OLD.id_producto)
                OR EXISTS (SELECT 1 FROM detalle_entrada_inventario d WHERE d.id_producto = OLD.id_producto)
                OR EXISTS (SELECT 1 FROM detalle_venta d WHERE d.id_producto = OLD.id_producto)
                OR EXISTS (SELECT 1 FROM detalle_pedido d WHERE d.id_producto = OLD.id_producto)
            ))', 'La unidad debe existir y se conserva cuando el producto tiene historial operativo.');
        $this->trigger('catalogo_unidad_codigo_estable', 'UPDATE', 'unidad_medida', 'NEW.codigo <> OLD.codigo', 'El código de la unidad es permanente.');
        $this->trigger('catalogo_unidad_conservar', 'DELETE', 'unidad_medida',
            'EXISTS (SELECT 1 FROM producto p WHERE p.unidad_base = OLD.codigo)', 'La unidad está referenciada por productos.');

        $admin = DB::table('rol')->where('codigo', 'administrador')->value('idrol');
        $modulo = DB::table('modulo')->where('codigo', 'catalogo-productos')->value('idmodulo');
        if ($admin && $modulo && DB::table('rol_capacidad')->where([
            'id_rol' => $admin, 'capacidad' => 'catalogo-productos', 'alcance' => 'global',
        ])->exists()) {
            DB::table('permisos')->where([
                'rolid' => $admin, 'moduloid' => $modulo, 'r' => true, 'w' => false, 'u' => false, 'd' => false,
            ])->update(['w' => true, 'u' => true, 'd' => true]);
        }
    }

    private function trigger(string $name, string $event, string $table, string $condition, string $message): void
    {
        $body = DB::getDriverName() === 'sqlite'
            ? "SELECT RAISE(ABORT, '$message') WHERE $condition;"
            : "IF $condition THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '$message'; END IF;";
        DB::unprepared("CREATE TRIGGER $name BEFORE $event ON $table FOR EACH ROW BEGIN $body END");
    }

    public function down(): void
    {
        throw new LogicException('Restaura el respaldo previo para revertir el catálogo y sus referencias.');
    }
};
