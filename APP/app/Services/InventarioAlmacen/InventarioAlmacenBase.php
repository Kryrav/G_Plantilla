<?php

namespace App\Services\InventarioAlmacen;

use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use App\Services\Auditoria;
use App\Services\Correlativos;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

abstract class InventarioAlmacenBase
{
    public function __construct(protected Correlativos $correlativos, protected Auditoria $auditoria) {}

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
            $this->fallar('gestion', 'La gestion '.$gestion.' no esta habilitada para la sucursal.');
        }
        if ((bool) $row->cerrada) {
            $this->fallar('gestion', 'La gestion '.$gestion.' esta cerrada para la sucursal.');
        }
        if ($fecha < $row->fecha_inicio || $fecha > $row->fecha_fin) {
            $this->fallar('fecha', 'La fecha no pertenece al rango de la gestion '.$gestion.'.');
        }

        return $gestion;
    }

    protected function ahora(Sucursal $sucursal): string
    {
        return now($sucursal->zona_horaria ?? config('app.timezone'))->format('Y-m-d H:i:s');
    }

    protected function decimal(mixed $value): BigDecimal
    {
        return BigDecimal::of((string) ($value ?? '0'));
    }

    protected function dinero(mixed $value): string
    {
        return (string) $this->decimal($value)->toScale(2, RoundingMode::HalfUp);
    }

    protected function cantidad(mixed $value): string
    {
        return (string) $this->decimal($value)->toScale(3, RoundingMode::HalfUp);
    }

    protected function fallar(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }

    protected function ejecutar(callable $fn): mixed
    {
        try {
            return $fn();
        } catch (QueryException $e) {
            $msg = $e->errorInfo[2] ?? $e->getMessage();
            $campo = 'operacion';
            if (str_contains($msg, 'Stock insuficiente')) $campo = 'stock';
            elseif (str_contains($msg, 'CANTIDAD_INVALIDA') || str_contains($msg, 'CANTIDAD_ENTRADA_INVALIDA') || str_contains($msg, 'CANTIDAD_MERMA_INVALIDA') || str_contains($msg, 'CANTIDAD_INSUFICIENTE')) $campo = 'cantidad';
            elseif (str_contains($msg, 'LOTE') || str_contains($msg, 'VENCIMIENTO')) $campo = 'lote';
            throw ValidationException::withMessages([$campo => $msg]);
        }
    }

    protected function registrarAuditoria(string $operacion, string $referencia, array $datos = [], ?int $sucursal = null): void
    {
        $this->auditoria->registrar($operacion, $referencia, $datos, $sucursal);
    }

    protected function idempotente(string $operacion, int $usuarioId, int $sucursalId, ?string $clave, array $datos, callable $fn): mixed
    {
        $clave = trim((string) $clave);
        if ($clave === '') {
            return $fn();
        }

        $criterio = [
            'id_usuario' => $usuarioId,
            'id_sucursal' => $sucursalId,
            'operacion' => $operacion,
            'clave' => $clave,
        ];
        $huella = hash('sha256', json_encode(Arr::sortRecursive($datos), JSON_THROW_ON_ERROR));

        $resolver = function () use ($usuarioId, $sucursalId, $operacion, $clave, $huella) {
            $existente = DB::table('operacion_idempotente')
                ->where('id_usuario', $usuarioId)
                ->where('scope_sucursal', (int) $sucursalId)
                ->where('operacion', $operacion)
                ->where('clave', $clave)
                ->first();
            if (! $existente) return null;
            if (! hash_equals($existente->huella, $huella)) {
                $this->fallar('clave', 'Este formulario ya registro una operacion con otros datos.');
            }
            $resultado = json_decode($existente->resultado ?? 'null', true);
            return is_array($resultado) && array_key_exists('id', $resultado) ? $resultado['id'] : $resultado;
        };

        $existente = $resolver();
        if ($existente !== null) {
            return $existente;
        }

        $resultado = $fn();

        try {
            DB::table('operacion_idempotente')->insert($criterio + [
                'huella' => $huella,
                'resultado' => json_encode(['id' => $resultado], JSON_THROW_ON_ERROR),
            ]);
        } catch (QueryException $e) {
            // Carrera: otro request registro la misma clave; devolver resultado existente si huella coincide.
            $existente = $resolver();
            if ($existente !== null) {
                return $existente;
            }
            throw $e;
        }

        return $resultado;
    }
}