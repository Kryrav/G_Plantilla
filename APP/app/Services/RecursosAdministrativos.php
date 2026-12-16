<?php

namespace App\Services;

use App\Models\Institucion;
use App\Models\UsuarioInterno;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class RecursosAdministrativos
{
    public function __construct(private Auditoria $auditoria) {}

    public function guardar(Model $registro, string $modulo, array $datos, UsuarioInterno $actor): void
    {
        DB::transaction(function () use ($registro, $modulo, $datos, $actor): void {
            $nuevo = ! $registro->exists;
            $antes = $registro->toArray();
            $registro->fill($datos);
            if ($nuevo && in_array($modulo, ['sucursales', 'contactos'], true)) {
                $registro->id_institucion = Institucion::firstOrFail()->getKey();
            }
            $registro->save();

            if ($nuevo && $modulo === 'sucursales') {
                $actor->sucursales()->syncWithoutDetaching([$registro->getKey() => ['activo' => true]]);
                $actor->increment('auth_version');
            }
            $this->auditoria->registrar($modulo.($nuevo ? '.crear' : '.actualizar'), $registro->getTable().':'.$registro->getKey(),
                ['antes' => $antes, 'despues' => $registro->toArray()], $modulo === 'sucursales' ? $registro->getKey() : $registro->id_sucursal);
        });
    }
}
