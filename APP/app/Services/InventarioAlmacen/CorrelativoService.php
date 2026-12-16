<?php

namespace App\Services\InventarioAlmacen;

use App\Services\Correlativos;

class CorrelativoService
{
    public function __construct(private Correlativos $correlativos) {}

    public function compra(int $sucursal, int $gestion): int { return $this->correlativos->siguienteCompra($sucursal, $gestion); }
    public function recepcion(int $sucursal, int $gestion): int { return $this->correlativos->siguienteRecepcion($sucursal, $gestion); }
}
