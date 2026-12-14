<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class UnidadMedida extends Registro
{
    protected $table = 'unidad_medida';

    protected $primaryKey = 'id_unidad';

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'unidad_base', 'codigo');
    }
}
