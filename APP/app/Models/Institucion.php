<?php

namespace App\Models;

class Institucion extends Registro
{
    protected $table = 'institucion';

    protected $primaryKey = 'id_institucion';

    protected $attributes = ['version' => 1];

    protected function casts(): array
    {
        return ['status' => 'boolean', 'version' => 'integer'];
    }
}
