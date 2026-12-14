<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CajaMovimiento extends Registro
{
    public $timestamps = false;

    protected $table = 'caja_movimiento';

    protected $primaryKey = 'id_movimiento_caja';

    protected function casts(): array
    {
        return ['efectivo' => 'boolean', 'monto' => 'decimal:2'];
    }

    public function sesion(): BelongsTo
    {
        return $this->belongsTo(CajaSesion::class, 'id_sesion');
    }
}
