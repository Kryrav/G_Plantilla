<?php

namespace App\Models;

class PagoVenta extends Registro
{
    public $timestamps = false;

    protected $table = 'pago_venta';

    protected $primaryKey = 'id_pago_venta';
}
