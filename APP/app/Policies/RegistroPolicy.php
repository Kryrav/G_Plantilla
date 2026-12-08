<?php

namespace App\Policies;

use App\Models\Registro;
use App\Models\UsuarioInterno;
use App\Services\AccesoUsuario;

class RegistroPolicy
{
    public function update(UsuarioInterno $user, Registro $record): bool
    {
        $module = match ($record->getTable()) {
            'institucion' => 'institucion', 'sucursal' => 'sucursales', 'terminal' => 'terminales',
            'institucion_contacto' => 'contactos', 'configuracion' => 'parametros',
            default => '',
        };
        $scope = app(AccesoUsuario::class)->alcance($user, $module, 'u');
        $branch = $record->getTable() === 'sucursal' ? $record->getKey() : $record->id_sucursal;

        return $scope && $scope !== 'propio' && ($branch || $scope === 'global')
            && app(AccesoUsuario::class)->permite($user, $module, 'u', $branch);
    }
}
