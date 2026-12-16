<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CodigoBarraCatalogo
{
    public const DUPLICADO = 'Este código ya está asignado a un producto o presentación.';

    public static function reglas(string $referencia, ?int $id): array
    {
        return ['nullable', 'string', 'max:50',
            Rule::unique('codigo_barra_catalogo', 'codigo')->where(fn (Builder $codigos) => $codigos->when(
                $id !== null, fn (Builder $asignados) => $asignados->where(
                    fn (Builder $otros) => $otros->whereNull($referencia)->orWhere($referencia, '<>', $id),
                ),
            )),
        ];
    }

    public static function verificarConflicto(string $referencia, ?int $id, ?string $codigo): void
    {
        if (filled($codigo)) {
            $asignado = DB::table('codigo_barra_catalogo')->where('codigo', $codigo)->first();
            if ($asignado && ($id === null || (int) $asignado->{$referencia} !== $id)) {
                throw ValidationException::withMessages(['codigo_barras' => self::DUPLICADO]);
            }
        }
    }
}
