<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CajaSesion extends Registro
{
    protected $table = 'caja_sesion';

    protected $primaryKey = 'id_sesion';

    public function terminal(): BelongsTo
    {
        return $this->belongsTo(Terminal::class, 'id_terminal');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(CajaMovimiento::class, 'id_sesion');
    }
}
