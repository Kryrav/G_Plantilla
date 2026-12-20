<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pedido extends Registro
{
    use SoftDeletes;

    public const DELETED_AT = 'eliminado_en';

    protected $table = 'pedido';

    protected $primaryKey = 'id_pedido';

    public function estado(): BelongsTo
    {
        return $this->belongsTo(PedidoEstado::class, 'id_estado_pedido');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'id_pedido');
    }

    public function programacion(): HasOne
    {
        return $this->hasOne(PedidoProgramacion::class, 'id_pedido');
    }
}
