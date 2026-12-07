<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Auditoria
{
    public function registrar(string $operacion, string $referencia, array $datos = [], ?int $sucursal = null): void
    {
        DB::table('auditoria_operacion')->insert([
            'id_usuario' => auth()->id(), 'id_sucursal' => $sucursal,
            'operacion' => $operacion, 'referencia' => $referencia,
            'datos' => json_encode($this->filtrar($datos), JSON_THROW_ON_ERROR),
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
            'user_agent' => app()->runningInConsole() ? null : mb_substr(request()->userAgent() ?? '', 0, 255),
            'request_id' => (string) Str::uuid(), 'fecha' => now(),
        ]);
    }

    private function filtrar(array $datos): array
    {
        foreach ($datos as $key => $value) {
            if (preg_match('/password|token|secret|recovery|confirmation/i', (string) $key)) {
                unset($datos[$key]);
            } elseif (is_array($value)) {
                $datos[$key] = $this->filtrar($value);
            }
        }

        return $datos;
    }
}
