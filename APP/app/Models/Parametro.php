<?php

namespace App\Models;

class Parametro extends Registro
{
    protected $table = 'configuracion';

    protected $primaryKey = 'id_config';

    protected function casts(): array
    {
        return ['valor' => 'json', 'status' => 'boolean', 'protegido' => 'boolean', 'permite_sobrescritura' => 'boolean'];
    }
}
