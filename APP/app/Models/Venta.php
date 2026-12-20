<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Venta extends Registro
{
    use SoftDeletes;

    public const DELETED_AT = 'eliminado_en';

    protected $table = 'venta';

    protected $primaryKey = 'id_venta';

    protected function casts(): array
    {
        return ['fecha_venta' => 'datetime', 'total' => 'decimal:2'];
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'id_venta');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoVenta::class, 'id_venta');
    }
}
