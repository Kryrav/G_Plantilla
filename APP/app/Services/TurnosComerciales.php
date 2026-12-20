<?php

namespace App\Services;

use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Illuminate\Support\Facades\DB;

class TurnosComerciales
{
    public function __construct(private ContextoComercial $contexto, private AccesoUsuario $acceso, private Auditoria $auditoria) {}

    public function programar(UsuarioInterno $actor, array $datos): array
    {
        $branch = $this->contexto->autorizar($actor, 'u', ContextoComercial::POS);
        abort_unless($this->acceso->alcance($actor, ContextoComercial::POS, 'u') === 'global', 403);
        abort_if($datos['hora_inicio'] === $datos['hora_fin'], 422, 'Las horas de inicio y fin deben ser distintas.');

        return DB::transaction(function () use ($branch, $datos, $actor): array {
            Sucursal::whereKey($branch->id)->lockForUpdate()->firstOrFail();
            $cajero = UsuarioInterno::find($datos['id_usuario']);
            abort_unless($cajero && $this->acceso->pertenece($cajero, $branch->id)
                && $this->acceso->permite($cajero, ContextoComercial::POS, 'w', $branch->id, $cajero->getKey()), 422, 'El cajero necesita acceso operativo en la sucursal.');
            $query = DB::table('turno')->where('id_sucursal', $branch->id);
            $turno = (clone $query)->where('codigo', $datos['codigo'])->first();
            if ($turno) {
                abort_unless($turno->activo && $turno->nombre === $datos['nombre']
                    && substr($turno->hora_inicio, 0, 5) === $datos['hora_inicio']
                    && substr($turno->hora_fin, 0, 5) === $datos['hora_fin'], 409, 'El código corresponde a otro turno o está desactivado.');
                $id = (int) $turno->id_turno;
            } else {
                $id = DB::table('turno')->insertGetId([
                    'id_institucion' => $branch->id_institucion, 'id_sucursal' => $branch->id,
                    'codigo' => $datos['codigo'], 'nombre' => $datos['nombre'],
                    'hora_inicio' => $datos['hora_inicio'].':00', 'hora_fin' => $datos['hora_fin'].':00',
                    'orden' => ((int) $query->max('orden')) + 1, 'created_at' => now(), 'updated_at' => now(),
                ], 'id_turno');
            }
            $key = ['id_turno' => $id, 'id_sucursal' => $branch->id, 'id_usuario' => $cajero->getKey(), 'fecha' => $datos['fecha']];
            $exists = DB::table('turno_asignacion')->where($key)->value('id_asignacion');
            if (! $exists) {
                $exists = DB::table('turno_asignacion')->insertGetId($key + [
                    'id_institucion' => $branch->id_institucion, 'created_by' => $actor->getKey(),
                    'created_at' => now(), 'updated_at' => now(),
                ], 'id_asignacion');
                $this->auditoria->registrar('comercial.turno.programar', 'asignacion:'.$exists, ['turno' => $id], $branch->id);
            }

            return ['id_turno' => (int) $id, 'id_turno_asignacion' => (int) $exists];
        }, 3);
    }
}
