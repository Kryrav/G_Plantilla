<?php

namespace App\Services;

use App\Models\Institucion;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;

class ContextoComercial
{
    public function __construct(private AccesoUsuario $access) {}

    public function autorizar(UsuarioInterno $actor, string $permiso, string $modulo = 'operacion-comercial'): Sucursal
    {
        $sucursal = (int) session('sucursal_id');
        abort_unless($sucursal && $this->access->pertenece($actor, $sucursal)
            && $this->access->permite($actor, $modulo, $permiso, $sucursal, $actor->getKey()), 403);

        $branch = Sucursal::findOrFail($sucursal);
        abort_unless(Institucion::whereKey($branch->id_institucion)->where('status', true)->exists(), 403);

        return $branch;
    }

    public function autorizarRegistro(UsuarioInterno $actor, string $permiso, Sucursal $branch, int $responsable, string $modulo = 'operacion-comercial'): void
    {
        abort_unless($this->access->permite($actor, $modulo, $permiso, $branch->id, $responsable), 403);
    }
}
