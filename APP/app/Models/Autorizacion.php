<?php

namespace App\Models;

class Autorizacion extends Registro
{
    protected $table = 'autorizacion_operacion';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['payload' => 'array', 'resultado' => 'array', 'expira_en' => 'datetime'];
    }
}
