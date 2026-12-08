<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Empleado extends Registro
{
    protected $table = 'empleado';

    public function datos(): BelongsTo
    {
        return $this->belongsTo(PersonaDatos::class, 'id_persona_datos');
    }

    public function sucursalLaboral(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal_laboral');
    }

    protected function casts(): array
    {
        return ['fecha_ingreso' => 'date', 'fecha_baja' => 'date', 'foto_version' => 'integer'];
    }
}
