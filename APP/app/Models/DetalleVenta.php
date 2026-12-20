<?php

namespace App\Models;

class DetalleVenta extends Registro
{
    public $timestamps = false;

    protected $table = 'detalle_venta';

    protected $primaryKey = 'id_detalle_venta';
}
