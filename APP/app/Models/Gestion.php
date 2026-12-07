<?php

namespace App\Models;

class Gestion extends Registro
{
    protected $table = 'gestion';

    protected $primaryKey = 'gestion';

    public $incrementing = false;

    public $timestamps = false;
}
