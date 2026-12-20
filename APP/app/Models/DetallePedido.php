<?php

namespace App\Models;

class DetallePedido extends Registro
{
    public $timestamps = false;

    protected $table = 'detalle_pedido';

    protected $primaryKey = 'id_detalle_pedido';
}
