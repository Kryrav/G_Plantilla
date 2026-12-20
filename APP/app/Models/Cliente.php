<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Cliente extends Registro
{
    use SoftDeletes;

    public const DELETED_AT = 'eliminado_en';

    protected $table = 'cliente';

    protected $primaryKey = 'id_cliente';

    protected $attributes = ['activo' => true];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function nombreCompleto(): string
    {
        return trim($this->nombre.' '.$this->apellido);
    }
}
