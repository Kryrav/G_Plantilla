<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;

class LineasComerciales
{
    public function calcular(array $lineas, bool $bloquear = true): array
    {
        return collect($lineas)->sortBy('id_producto')->map(function (array $linea) use ($bloquear): array {
            $producto = DB::table('producto')->where('id_producto', $linea['id_producto'])
                ->where('activo', true)->whereNull('eliminado_en')->when($bloquear, fn ($q) => $q->lockForUpdate())->first();
            abort_unless($producto, 422, 'El producto no está activo.');
            $presentacion = isset($linea['id_presentacion']) ? DB::table('producto_presentacion')->where('id', $linea['id_presentacion'])
                ->where('id_producto', $producto->id_producto)->where('activo', true)
                ->when($bloquear, fn ($q) => $q->lockForUpdate())->first() : null;
            abort_if(isset($linea['id_presentacion']) && ! $presentacion, 422, 'La presentación no está activa para el producto.');
            $cantidad = BigDecimal::of((string) $linea['cantidad']);
            $factor = BigDecimal::of((string) ($presentacion?->unidades_por_presentacion ?? 1));
            abort_if($presentacion && ! $cantidad->isEqualTo($cantidad->toScale(0, RoundingMode::Down)), 422, 'Ingresa presentaciones completas. Para fraccionar, elige la unidad base.');
            $base = $cantidad->multipliedBy($factor)->toScale(3, RoundingMode::HalfUp);
            abort_if($producto->unidad_base === 'unidad' && ! $base->isEqualTo($base->toScale(0, RoundingMode::Down)), 422, 'Este producto se vende en unidades enteras.');
            $precio = PrecioPresentacion::paraCantidad($producto, $presentacion, $factor, $cantidad);
            $subtotal = $cantidad->multipliedBy($precio)->toScale(2, RoundingMode::HalfUp);
            abort_if($base->isLessThanOrEqualTo(0) || $base->isGreaterThan('999999999999.999')
                || $precio->isGreaterThan('9999999999.99') || $precio->isLessThan(0)
                || $subtotal->isGreaterThan('9999999999.99'), 422, 'La conversión o el importe del producto excede el rango.');

            return compact('producto', 'presentacion', 'cantidad', 'factor', 'precio', 'base', 'subtotal');
        })->values()->all();
    }

    public function total(array $lineas): BigDecimal
    {
        $total = BigDecimal::zero()->toScale(2);
        foreach ($lineas as $linea) {
            $total = $total->plus($linea['subtotal']);
        }
        abort_if($total->isLessThanOrEqualTo(0) || $total->isGreaterThan('9999999999.99'), 422, 'El total debe ser positivo y estar dentro del rango permitido.');

        return $total;
    }
}
