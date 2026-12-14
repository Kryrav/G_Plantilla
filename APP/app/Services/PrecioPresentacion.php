<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class PrecioPresentacion
{
    public static function regular(object $producto, ?object $presentacion, BigDecimal $factor): BigDecimal
    {
        if ($presentacion?->modo === 'independiente') {
            abort_if($presentacion->precio === null, 422, 'Falta el precio independiente de la presentación.');

            return BigDecimal::of((string) $presentacion->precio);
        }

        return BigDecimal::of((string) $producto->precio_venta)->multipliedBy($factor);
    }

    public static function conDescuento(BigDecimal $precio, string $porcentaje): BigDecimal
    {
        return $precio->multipliedBy(BigDecimal::of(100)->minus($porcentaje))->dividedBy(100, 2, RoundingMode::HalfUp);
    }
}
