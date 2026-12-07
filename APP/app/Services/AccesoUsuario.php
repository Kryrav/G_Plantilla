<?php

namespace App\Services;

use App\Models\Institucion;
use App\Models\Persona;
use App\Models\Sucursal;
use Illuminate\Support\Facades\DB;

class AccesoUsuario
{
    public function alcance(Persona $user, string $module, string $flag = 'r'): ?string
    {
        if (! in_array($flag, ['r', 'w', 'u', 'd'], true) || $user->status !== 1 || ! $user->rol?->status || ! Institucion::query()->where('status', true)->exists()) {
            return null;
        }

        return DB::table('permisos as p')->join('modulo as m', 'p.moduloid', '=', 'm.idmodulo')
            ->join('rol_capacidad as rc', function ($join) {
                $join->on('rc.id_rol', '=', 'p.rolid')->on('rc.capacidad', '=', 'm.capacidad_base');
            })->join('capacidad as c', 'c.codigo', '=', 'rc.capacidad')
            ->where('p.rolid', $user->id_rol)->where('m.codigo', $module)->where('p.'.$flag, true)
            ->where('m.status', true)->where('m.implemented', true)->where('c.activo', true)->value('rc.alcance');
    }

    public function permite(Persona $user, string $module, string $flag = 'r', ?int $sucursal = null, ?int $owner = null): bool
    {
        $scope = $this->alcance($user, $module, $flag);
        if (! $scope) {
            return false;
        }
        if (in_array($module, ['institucion', 'contactos', 'usuarios', 'roles', 'modulos', 'menu', 'sesiones', 'accesos'], true) && $scope !== 'global') {
            return false;
        }
        if ($sucursal !== null) {
            if (! Sucursal::query()->whereKey($sucursal)->where('activo', true)->exists()) {
                return false;
            }
            if ($scope !== 'global' && (! $this->pertenece($user, $sucursal) || $sucursal !== (int) session('sucursal_id'))) {
                return false;
            }
        }
        if ($scope === 'propio' && $owner !== null && $owner !== (int) $user->getKey()) {
            return false;
        }

        return true;
    }

    public function pertenece(Persona $user, int $sucursal): bool
    {
        return $user->sucursales()->where('sucursal.id', $sucursal)->where('sucursal.activo', true)->wherePivot('activo', true)->exists();
    }

    public function capacidad(Persona $user, string $capacidad): bool
    {
        return $user->status === 1 && $user->rol?->status && DB::table('rol_capacidad')->join('capacidad', 'capacidad.codigo', '=', 'rol_capacidad.capacidad')
            ->where('id_rol', $user->id_rol)->where('capacidad', $capacidad)->where('activo', true)->where('alcance', 'global')->exists();
    }
}
