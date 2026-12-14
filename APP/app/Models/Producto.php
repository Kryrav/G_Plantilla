<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Producto extends Registro
{
    use SoftDeletes;

    public const DELETED_AT = 'eliminado_en';

    protected $table = 'producto';

    protected $primaryKey = 'id_producto';

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'requiere_lote' => 'boolean',
            'requiere_vencimiento' => 'boolean',
            'publicado_web' => 'boolean',
            'precio_compra' => 'decimal:2',
            'precio_venta' => 'decimal:2',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria');
    }

    public function unidadMedida(): BelongsTo
    {
        return $this->belongsTo(UnidadMedida::class, 'unidad_base', 'codigo');
    }

    public function presentaciones(): HasMany
    {
        return $this->hasMany(ProductoPresentacion::class, 'id_producto');
    }
}
