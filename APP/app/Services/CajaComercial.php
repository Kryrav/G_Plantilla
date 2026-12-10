<?php

namespace App\Services;

use App\Models\UsuarioInterno;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use stdClass;

class CajaComercial
{
    public function __construct(private ContextoComercial $contexto, private Auditoria $auditoria) {}

    public function abrir(UsuarioInterno $actor, int $asignacion, int $terminal, string $inicial): int
    {
        $branch = $this->contexto->autorizar($actor, 'w');
        $now = now($branch->zona_horaria);

        return DB::transaction(function () use ($actor, $asignacion, $terminal, $inicial, $branch, $now): int {
            $turno = DB::table('turno_asignacion')->where('id_asignacion', $asignacion)
                ->where('id_sucursal', $branch->id)->where('id_usuario', $actor->getKey())
                ->where('fecha', $now->toDateString())->whereIn('estado', ['programado', 'en_curso'])->lockForUpdate()->first();
            abort_unless($turno, 422, 'El usuario necesita un turno vigente en la sucursal activa.');
            $device = DB::table('terminal')->where('id', $terminal)->where('id_sucursal', $branch->id)
                ->where('activo', true)->lockForUpdate()->first();
            abort_unless($device, 422, 'La terminal no está activa en la sucursal.');

            $open = DB::table('caja_sesion')->where('usuario_abierto', $actor->getKey())->lockForUpdate()->first();
            if ($open && (int) $open->id_turno_asignacion === $asignacion && (int) $open->id_terminal === $terminal
                && BigDecimal::of((string) $open->monto_inicial)->isEqualTo($inicial)) {
                return (int) $open->id_sesion;
            }
            abort_if($open || DB::table('caja_sesion')->where('terminal_abierta', $terminal)->exists(), 409, 'El usuario o la terminal ya tiene caja abierta.');
            $id = DB::table('caja_sesion')->insertGetId([
                'id_institucion' => $branch->id_institucion, 'id_sucursal' => $branch->id,
                'id_terminal' => $terminal, 'id_turno_asignacion' => $asignacion, 'id_usuario' => $actor->getKey(),
                'fecha_apertura' => $now->toDateTimeString(), 'monto_inicial' => $inicial,
                'created_at' => now(), 'updated_at' => now(),
            ], 'id_sesion');
            DB::table('turno_asignacion')->where('id_asignacion', $asignacion)->update(['estado' => 'en_curso', 'updated_at' => now()]);
            $this->auditoria->registrar('comercial.caja.abrir', 'caja:'.$id, ['terminal' => $terminal], $branch->id);

            return (int) $id;
        }, 3);
    }

    public function cerrar(UsuarioInterno $actor, int $sesion, string $declarado, ?string $motivo): stdClass
    {
        $branch = $this->contexto->autorizar($actor, 'u');

        return DB::transaction(function () use ($actor, $sesion, $declarado, $motivo, $branch): stdClass {
            $caja = $this->bloquear($actor, $sesion, $branch->id);
            if ($caja->estado === 'cerrada') {
                abort_unless(BigDecimal::of((string) $caja->monto_final_declarado)->isEqualTo($declarado), 409, 'La caja ya fue cerrada.');

                return $caja;
            }
            abort_if(DB::table('venta')->where('id_sesion', $sesion)->where('estado', 'pendiente')->exists(), 409, 'La caja tiene ventas pendientes de conciliar.');
            $esperado = BigDecimal::of((string) $caja->monto_inicial)->toScale(2);
            $ventas = $efectivo = $otros = $egresos = BigDecimal::zero();
            foreach (DB::table('caja_movimiento')->where('id_sesion', $sesion)->get() as $movement) {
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
            DB::table('caja_sesion')->where('id_sesion', $sesion)->update($closed);
            DB::table('turno_asignacion')->where('id_asignacion', $caja->id_turno_asignacion)->update(['estado' => 'cerrado', 'updated_at' => now()]);
            $this->auditoria->registrar('comercial.caja.cerrar', 'caja:'.$sesion, ['diferencia' => (string) $diferencia], $branch->id);

            return (object) array_replace((array) $caja, $closed);
        }, 3);
    }

    public function bloquear(UsuarioInterno $actor, int $sesion, int $sucursal): stdClass
    {
        $row = DB::table('caja_sesion')->where('id_sesion', $sesion)->where('id_sucursal', $sucursal)
            ->where('id_usuario', $actor->getKey())->lockForUpdate()->first();
        abort_unless($row, 403, 'La caja no pertenece al usuario y a la sucursal activa.');

        return $row;
    }
}
