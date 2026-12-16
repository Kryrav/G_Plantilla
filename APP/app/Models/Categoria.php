<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Categoria extends Registro
{
    use SoftDeletes;

    public const DELETED_AT = 'eliminado_en';

    protected $table = 'categoria';

    protected $primaryKey = 'id_categoria';

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'id_categoria');
    }
}
