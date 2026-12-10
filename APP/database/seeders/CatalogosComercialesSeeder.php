<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogosComercialesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $tieneInicial = DB::table('pedido_estado')->where('es_inicial', true)->where('activo', true)->exists();
            DB::table('pedido_estado')->insertOrIgnore([
                ['codigo' => 'pendiente', 'nombre' => 'Pendiente', 'descripcion' => 'Pedido registrado, aun no confirmado', 'color' => '#6B7280', 'orden' => 1, 'es_inicial' => ! $tieneInicial, 'es_final' => 0, 'permite_recojo' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'confirmado', 'nombre' => 'Confirmado', 'descripcion' => 'Pedido confirmado y con stock comprometido', 'color' => '#2563EB', 'orden' => 2, 'es_inicial' => 0, 'es_final' => 0, 'permite_recojo' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'listo', 'nombre' => 'Listo para recoger', 'descripcion' => 'Pedido preparado para entrega', 'color' => '#D97706', 'orden' => 3, 'es_inicial' => 0, 'es_final' => 0, 'permite_recojo' => 1, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'recogido', 'nombre' => 'Recogido', 'descripcion' => 'Pedido entregado al cliente', 'color' => '#16A34A', 'orden' => 4, 'es_inicial' => 0, 'es_final' => 1, 'permite_recojo' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'no_recogido', 'nombre' => 'No recogido', 'descripcion' => 'Pedido no retirado en la fecha programada', 'color' => '#DC2626', 'orden' => 5, 'es_inicial' => 0, 'es_final' => 0, 'permite_recojo' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'cancelado', 'nombre' => 'Cancelado', 'descripcion' => 'Pedido cancelado', 'color' => '#991B1B', 'orden' => 6, 'es_inicial' => 0, 'es_final' => 1, 'permite_recojo' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'entregado', 'nombre' => 'Entregado', 'descripcion' => 'Pedido entregado a domicilio', 'color' => '#059669', 'orden' => 7, 'es_inicial' => 0, 'es_final' => 1, 'permite_recojo' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
            ]);

            DB::table('pedido_pago_estado')->insertOrIgnore([
                ['codigo' => 'sin_pago', 'nombre' => 'Sin pago', 'descripcion' => 'El pedido no tiene pagos registrados', 'color' => '#6B7280', 'orden' => 1, 'es_final' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'pendiente', 'nombre' => 'Pendiente', 'descripcion' => 'Pago registrado pendiente de cobro', 'color' => '#D97706', 'orden' => 2, 'es_final' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'parcial', 'nombre' => 'Pago parcial', 'descripcion' => 'El pedido tiene un pago parcial', 'color' => '#2563EB', 'orden' => 3, 'es_final' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'pagado', 'nombre' => 'Pagado', 'descripcion' => 'El pedido esta pagado en su totalidad', 'color' => '#16A34A', 'orden' => 4, 'es_final' => 0, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'devuelto', 'nombre' => 'Devuelto', 'descripcion' => 'El pago fue devuelto al cliente', 'color' => '#DC2626', 'orden' => 5, 'es_final' => 1, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['codigo' => 'cancelado', 'nombre' => 'Cancelado', 'descripcion' => 'El pago fue cancelado', 'color' => '#991B1B', 'orden' => 6, 'es_final' => 1, 'es_sistema' => 1, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()],
            ]);

            foreach (DB::table('institucion')->pluck('id_institucion') as $institution) {
                foreach (['efectivo' => 'Efectivo', 'transferencia' => 'Transferencia', 'tarjeta' => 'Tarjeta'] as $code => $label) {
                    DB::table('forma_pago')->insertOrIgnore([
                        'id_institucion' => $institution, 'codigo' => $code, 'nombre' => $label,
                        'es_efectivo' => $code === 'efectivo', 'requiere_cambio' => $code === 'efectivo',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });
    }
}
