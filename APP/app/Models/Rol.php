<?php

namespace App\Models;

class Rol extends Registro
{
    protected $table = 'rol';

    protected $primaryKey = 'idrol';

    protected function casts(): array
    {
        return ['status' => 'boolean', 'version_permisos' => 'integer'];
    }
}
