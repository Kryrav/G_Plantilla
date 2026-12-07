<?php

namespace App\Services;

use App\Models\Parametro;
use Illuminate\Validation\ValidationException;

class Parametros
{
    public function valor(string $clave, ?int $sucursal = null): mixed
    {
        // Las claves contienen puntos: acceder al catálogo completo evita interpretarlas como rutas.
        $def = config('plantilla.parameters')[$clave] ?? null;
        abort_unless($def, 404);
        if ($sucursal && $def['override']) {
            $local = Parametro::where('clave', $clave)->where('id_sucursal', $sucursal)->where('status', true)->first();
            if ($local) {
                return $local->valor;
            }
        }

        return Parametro::where('clave', $clave)->whereNull('id_sucursal')->where('status', true)->first()?->valor ?? $def['default'];
    }

    public function validar(string $clave, string $valor): mixed
    {
        $def = config('plantilla.parameters')[$clave] ?? null;
        abort_unless($def, 422);
        $parsed = match ($def['tipo']) {
            'boolean' => match ($valor) {
                'true', '1' => true, 'false', '0' => false, default => null
            },
            'integer' => filter_var($valor, FILTER_VALIDATE_INT),
            default => trim($valor),
        };
        $invalid = $parsed === null || ($def['tipo'] === 'integer' && $parsed === false)
            || (isset($def['min']) && $parsed < $def['min']) || (isset($def['max']) && $parsed > $def['max'])
            || (isset($def['values']) && ! in_array($parsed, $def['values'], true))
            || ($clave === 'sistema.zona_horaria' && ! in_array($parsed, timezone_identifiers_list(), true))
            || (is_string($parsed) && (mb_strlen($parsed) > 150 || $parsed === ''));
        if ($invalid) {
            throw ValidationException::withMessages(['valor' => 'El valor no cumple el tipo o los límites de este parámetro.']);
        }

        return $parsed;
    }
}
