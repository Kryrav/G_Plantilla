<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historial_precio_catalogo', function (Blueprint $table): void {
            $table->id('id_historial');
            $table->foreignId('id_producto')->constrained('producto', 'id_producto')->restrictOnDelete();
            $table->unsignedBigInteger('id_presentacion')->nullable();
            $table->foreign(['id_presentacion', 'id_producto'], 'historial_precio_presentacion_producto_fk')
                ->references(['id', 'id_producto'])->on('producto_presentacion')->restrictOnDelete();
            $table->foreignId('id_usuario')->nullable()->constrained('usuario_interno', 'id_persona')->nullOnDelete();
            $table->json('datos_anteriores')->nullable();
            $table->json('datos_nuevos');
            $table->boolean('solo_costo')->default(false);
            $table->string('origen', 24);
            $table->dateTime('registrado_en', 6);
            $table->index(['id_producto', 'registrado_en', 'id_historial'], 'historial_precio_producto_fecha_index');
        });

        $fecha = now()->format('Y-m-d H:i:s.u');
        $this->capturar('producto', 'id_producto', ['unidad_base', 'precio_compra', 'precio_venta'], $fecha);
        $this->capturar('producto_presentacion', 'id', ['modo', 'unidades_por_presentacion', 'precio', 'umbral', 'descuento_pct'], $fecha);
    }

    private function capturar(string $tabla, string $clave, array $campos, string $fecha): void
    {
        DB::table($tabla)->select(array_unique(['id_producto', $clave, ...$campos]))
            ->chunkById(200, function (Collection $registros) use ($tabla, $campos, $fecha): void {
                DB::table('historial_precio_catalogo')->insert($registros->map(function (object $registro) use ($tabla, $campos, $fecha): array {
                    $datos = [];
                    foreach ($campos as $campo) {
                        $valor = $registro->{$campo};
                        $datos[$campo] = $valor === null ? null : (string) $valor;
                    }

                    return [
                        'id_producto' => $registro->id_producto,
                        'id_presentacion' => $tabla === 'producto_presentacion' ? $registro->id : null,
                        'datos_nuevos' => json_encode($datos, JSON_THROW_ON_ERROR),
                        'origen' => 'migracion', 'registrado_en' => $fecha,
                    ];
                })->all());
            }, $clave);
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_precio_catalogo');
    }
};
