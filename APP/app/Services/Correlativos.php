<?php

namespace App\Services;

use App\Models\Sucursal;
use Illuminate\Support\Facades\DB;

class Correlativos
{
    public function siguientePrueba(int $sucursal, int $gestion): int
    {
        return DB::transaction(function () use ($sucursal, $gestion) {
            abort_unless(Sucursal::whereKey($sucursal)->where('activo', true)->exists(), 422);
            $period = DB::table('gestion_sucursal')->where('id_sucursal', $sucursal)->where('gestion', $gestion)->lockForUpdate()->first();
            abort_unless($period && ! $period->cerrada && DB::table('gestion')->where('gestion', $gestion)->where('status', true)->exists(), 422, 'Gestión no habilitada o cerrada.');
            $query = DB::table('correlativo')->where('id_sucursal', $sucursal)->where('gestion', $gestion)->where('clave', 'PRUEBA_ADMINISTRATIVA');
            $counter = $query->lockForUpdate()->first();
            abort_unless($counter, 422, 'Contador técnico no habilitado.');
            $next = $counter->ultimo + 1;
            $query->update(['ultimo' => $next]);

            return $next;
        }, 3);
    }
}
