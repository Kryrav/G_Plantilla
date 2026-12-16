<?php

namespace App\Services\InventarioAlmacen;

use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use App\Services\Correlativos;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

abstract class InventarioAlmacenBase
{
    public function __construct(protected Correlativos $correlativos) {}

    protected function bloquearGestion(Sucursal $sucursal, string $fecha): int
    {
        $gestion = (int) date('Y', strtotime($fecha));
        $row = DB::table('gestion_sucursal as gs')
            ->join('gestion as g', 'g.gestion', '=', 'gs.gestion')
            ->where('gs.id_sucursal', $sucursal->id)
            ->where('gs.gestion', $gestion)
            ->lockForUpdate()
            ->first(['gs.cerrada', 'g.status', 'g.fecha_inicio', 'g.fecha_fin']);

        if (! $row || (int) $row->status !== 1) {
            $this->fallar('gestion', 'La gestión '.$gestion.' no está habilitada para la sucursal.');
        }
        if ((bool) $row->cerrada) {
            $this->fallar('gestion', 'La gestión '.$gestion.' está cerrada para la sucursal.');
        }
        if ($fecha < $row->fecha_inicio || $fecha > $row->fecha_fin) {
            $this->fallar('fecha', 'La fecha no pertenece a la gestión '.$gestion.'.');
        }

        return $gestion;
    }

    protected function decimal(mixed $valor): BigDecimal
    {
        return BigDecimal::of((string) $valor);
    }

    protected function dinero(mixed $valor): string
    {
        return (string) $this->decimal($valor)->toScale(2, RoundingMode::HalfUp);
    }

    protected function cantidad(mixed $valor, int $scale = 3): string
    {
        return (string) $this->decimal($valor)->toScale($scale, RoundingMode::HalfUp);
    }

    protected function ahora(Sucursal $sucursal): string
    {
        return now($sucursal->zona_horaria ?? config('app.timezone'))->format('Y-m-d H:i:s');
    }

    protected function hoy(Sucursal $sucursal): string
    {
        return now($sucursal->zona_horaria ?? config('app.timezone'))->toDateString();
    }

    protected function fallar(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }

    protected function mensajeBd(QueryException $e): string
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $msg = $e->errorInfo[2] ?? $e->getMessage();
        if ($sqlState === '45000') {
            $limpio = preg_replace('/^SQLSTATE\[45000\]:.*?:\s*\d+\s*/', '', $msg);
            return trim((string) $limpio) !== '' ? trim((string) $limpio) : 'La operación fue rechazada por una regla de integridad del inventario.';
        }
        if ($sqlState === '23000') {
            return 'No se pudo guardar por una restricción de integridad (dato duplicado o referencia inválida).';
        }
        return 'No se pudo completar la operación por un error de base de datos.';
    }

    protected function ejecutar(callable $fn): mixed
    {
        try {
            return $fn();
        } catch (QueryException $e) {
            $this->fallar('registro', $this->mensajeBd($e));
        }
    }
}
