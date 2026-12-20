<?php

namespace App\Services;

use App\Models\CajaSesion;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CajaComercial
{
    public const MODULO = 'caja';

    public function __construct(private ContextoComercial $contexto, private Auditoria $auditoria) {}

    public function sesionActual(UsuarioInterno $actor, Sucursal $sucursal): ?CajaSesion
    {
        return CajaSesion::where('id_usuario', $actor->getKey())->where('id_sucursal', $sucursal->id)
            ->orderByRaw('CASE WHEN estado = ? THEN 0 ELSE 1 END', ['abierta'])->latest('id_sesion')->first();
    }

    public function turnosVigentes(UsuarioInterno $actor, Sucursal $sucursal): Collection
    {
        return DB::table('turno_asignacion as a')->join('turno as t', 't.id_turno', '=', 'a.id_turno')
            ->where('a.id_sucursal', $sucursal->id)->where('a.id_usuario', $actor->getKey())
            ->where('a.fecha', now($sucursal->zona_horaria)->toDateString())->whereIn('a.estado', ['programado', 'en_curso'])
            ->orderBy('t.hora_inicio')->get(['a.id_asignacion', 't.nombre', 't.hora_inicio', 't.hora_fin']);
    }

    public function abrir(UsuarioInterno $actor, int $asignacion, int $terminal, string $inicial): int
    {
        $branch = $this->contexto->autorizar($actor, 'w', self::MODULO);
        $now = now($branch->zona_horaria);

        return DB::transaction(function () use ($actor, $asignacion, $terminal, $inicial, $branch, $now): int {
            $turno = DB::table('turno_asignacion')->where('id_asignacion', $asignacion)
                ->where('id_sucursal', $branch->id)->where('id_usuario', $actor->getKey())
                ->where('fecha', $now->toDateString())->whereIn('estado', ['programado', 'en_curso'])->lockForUpdate()->first();
            abort_unless($turno, 422, 'El usuario necesita un turno vigente en la sucursal activa.');
            $device = DB::table('terminal')->where('id', $terminal)->where('id_sucursal', $branch->id)
                ->where('activo', true)->lockForUpdate()->first();
            abort_unless($device, 422, 'La terminal no está activa en la sucursal.');

            $open = CajaSesion::where('usuario_abierto', $actor->getKey())->lockForUpdate()->first();
            if ($open && (int) $open->id_turno_asignacion === $asignacion && (int) $open->id_terminal === $terminal
                && BigDecimal::of((string) $open->monto_inicial)->isEqualTo($inicial)) {
                return (int) $open->id_sesion;
            }
            abort_if($open || CajaSesion::where('terminal_abierta', $terminal)->exists(), 409, 'El usuario o la terminal ya tiene caja abierta.');
            $id = CajaSesion::create([
                'id_institucion' => $branch->id_institucion, 'id_sucursal' => $branch->id,
                'id_terminal' => $terminal, 'id_turno_asignacion' => $asignacion, 'id_usuario' => $actor->getKey(),
                'fecha_apertura' => $now->toDateTimeString(), 'monto_inicial' => $inicial,
            ])->getKey();
            DB::table('turno_asignacion')->where('id_asignacion', $asignacion)->update(['estado' => 'en_curso', 'updated_at' => now()]);
            $this->auditoria->registrar('comercial.caja.abrir', 'caja:'.$id, ['terminal' => $terminal], $branch->id);

            return (int) $id;
        }, 3);
    }

    public function efectivoEsperado(CajaSesion $caja): BigDecimal
    {
        $saldo = $caja->movimientos()->where('efectivo', true)
            ->selectRaw("COALESCE(SUM(CASE WHEN tipo IN ('retiro', 'devolucion') THEN -monto ELSE monto END), 0) as neto")
            ->first()->neto;

        return BigDecimal::of((string) $caja->monto_inicial)->plus((string) $saldo)->toScale(2, RoundingMode::HalfUp);
    }

    public function registrarMovimiento(UsuarioInterno $actor, int $sesion, array $datos): array
    {
        $sucursal = $this->contexto->autorizar($actor, 'w', self::MODULO);

        return DB::transaction(function () use ($actor, $sesion, $datos, $sucursal): array {
            $caja = $this->bloquear($actor, $sesion, $sucursal->id);
            $origen = 'manual:'.$datos['clave'];
            $monto = BigDecimal::of((string) $datos['monto'])->toScale(2);
            $previo = $caja->movimientos()->where('origen', $origen)->first();
            if ($previo) {
                abort_unless($previo->tipo === $datos['tipo'] && $monto->isEqualTo((string) $previo->monto)
                    && $previo->motivo === $datos['motivo'], 409, 'La clave ya pertenece a otro movimiento.');

                return ['id_movimiento_caja' => $previo->getKey()];
            }

            abort_unless($caja->estado === 'abierta', 409, 'La caja debe estar abierta.');
            abort_if($datos['tipo'] === 'retiro' && $monto->isGreaterThan($this->efectivoEsperado($caja)), 422, 'El egreso supera el efectivo disponible.');
            $movimiento = $caja->movimientos()->create([
                'id_usuario' => $actor->getKey(), 'tipo' => $datos['tipo'], 'monto' => (string) $monto,
                'efectivo' => true, 'origen' => $origen, 'motivo' => $datos['motivo'],
                'fecha' => now($sucursal->zona_horaria)->toDateTimeString(),
            ]);
            $this->auditoria->registrar('comercial.caja.movimiento', 'caja:'.$sesion, [
                'movimiento' => $movimiento->getKey(), 'tipo' => $datos['tipo'], 'monto' => (string) $monto, 'motivo' => $datos['motivo'],
            ], $sucursal->id);

            return ['id_movimiento_caja' => $movimiento->getKey()];
        }, 3);
    }

    public function cerrar(UsuarioInterno $actor, int $sesion, string $declarado, ?string $motivo): CajaSesion
    {
        $branch = $this->contexto->autorizar($actor, 'u', self::MODULO);

        return DB::transaction(function () use ($actor, $sesion, $declarado, $motivo, $branch): CajaSesion {
            $caja = $this->bloquear($actor, $sesion, $branch->id);
            if ($caja->estado === 'cerrada') {
                abort_unless(BigDecimal::of((string) $caja->monto_final_declarado)->isEqualTo($declarado), 409, 'La caja ya fue cerrada.');

                return $caja;
            }
            abort_if(DB::table('venta')->where('id_sesion', $sesion)->where('estado', 'pendiente')->exists(), 409, 'La caja tiene ventas pendientes de conciliar.');
            $esperado = BigDecimal::of((string) $caja->monto_inicial)->toScale(2);
            $ventas = $efectivo = $otros = $egresos = BigDecimal::zero();
            foreach ($caja->movimientos()->cursor() as $movement) {
                $out = in_array($movement->tipo, ['retiro', 'devolucion'], true);
                $monto = (string) $movement->monto;
                if ($out) {
                    $egresos = $egresos->plus($monto);
                }
                if ($movement->tipo === 'venta') {
                    $ventas = $ventas->plus($monto);
                }
                if ($movement->efectivo) {
                    $esperado = $out ? $esperado->minus($monto) : $esperado->plus($monto);
                    $efectivo = $out ? $efectivo->minus($monto) : $efectivo->plus($monto);
                } else {
                    $otros = $out ? $otros->minus($monto) : $otros->plus($monto);
                }
            }
            $diferencia = BigDecimal::of($declarado)->minus($esperado);
            abort_if(! $diferencia->isZero() && blank($motivo), 422, 'Indica el motivo de la diferencia de caja.');
            $closed = [
                'estado' => 'cerrada', 'fecha_cierre' => now($branch->zona_horaria)->toDateTimeString(),
                'monto_final_declarado' => $declarado, 'efectivo_esperado' => (string) $esperado,
                'diferencia' => (string) $diferencia, 'motivo_diferencia' => $motivo,
                'total_ventas' => (string) $ventas, 'total_efectivo' => (string) $efectivo,
                'total_otros' => (string) $otros, 'total_egresos' => (string) $egresos, 'updated_at' => now(),
            ];
            $caja->update($closed);
            DB::table('turno_asignacion')->where('id_asignacion', $caja->id_turno_asignacion)->update(['estado' => 'cerrado', 'updated_at' => now()]);
            $this->auditoria->registrar('comercial.caja.cerrar', 'caja:'.$sesion, ['diferencia' => (string) $diferencia], $branch->id);

            return $caja;
        }, 3);
    }

    public function bloquear(UsuarioInterno $actor, int $sesion, int $sucursal): CajaSesion
    {
        $row = CajaSesion::where('id_sesion', $sesion)->where('id_sucursal', $sucursal)
            ->where('id_usuario', $actor->getKey())->lockForUpdate()->first();
        abort_unless($row, 403, 'La caja no pertenece al usuario y a la sucursal activa.');

        return $row;
    }
}
