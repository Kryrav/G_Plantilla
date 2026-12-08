<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;

class PersonaDatos extends Registro
{
    protected $table = 'persona';

    public function empleado(): HasOne
    {
        return $this->hasOne(Empleado::class, 'id_persona_datos');
    }

    public function cuenta(): HasOne
    {
        return $this->hasOne(UsuarioInterno::class, 'id_persona_datos');
    }

    public function getNameAttribute(): string
    {
        return trim($this->nombre.' '.$this->apellido);
    }
}
