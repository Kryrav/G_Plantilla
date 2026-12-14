<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Proveedor extends Registro
{
    use SoftDeletes;

    public const DELETED_AT = 'eliminado_en';

    protected $table = 'proveedor';

    protected $primaryKey = 'id_proveedor';

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }
}
