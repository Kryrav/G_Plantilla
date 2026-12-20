<?php

namespace App\Models;

class PedidoProgramacion extends Registro
{
    public $timestamps = false;

    protected $table = 'pedido_programacion';

    protected $primaryKey = 'id_programacion';
}
