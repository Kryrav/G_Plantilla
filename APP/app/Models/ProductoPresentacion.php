<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoPresentacion extends Registro
{
    protected $table = 'producto_presentacion';

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'unidades_por_presentacion' => 'decimal:3',
            'precio' => 'decimal:2',
            'umbral' => 'decimal:3',
            'descuento_pct' => 'decimal:2',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto');
    }
}
