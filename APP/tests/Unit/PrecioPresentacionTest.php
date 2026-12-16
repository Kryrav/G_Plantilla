<?php

namespace Tests\Unit;

use App\Services\PrecioPresentacion;
use Brick\Math\BigDecimal;
use PHPUnit\Framework\TestCase;

class PrecioPresentacionTest extends TestCase
{
    public function test_calcula_conversion_fraccionaria_con_redondeo_a_centavos(): void
    {
        $producto = (object) ['precio_venta' => '3.35'];
        $precio = PrecioPresentacion::paraCantidad($producto, null, BigDecimal::of('0.500'), BigDecimal::one());

        $this->assertSame('1.68', (string) $precio);
    }

    public function test_conserva_el_precio_independiente_del_empaque(): void
    {
        $producto = (object) ['precio_venta' => '3.35'];
        $paquete = (object) ['modo' => 'independiente', 'precio' => '18.00'];

        $this->assertSame('18.00', (string) PrecioPresentacion::paraCantidad($producto, $paquete, BigDecimal::of(6), BigDecimal::one()));
    }

    public function test_aplica_descuento_al_alcanzar_el_umbral(): void
    {
        $producto = (object) ['precio_venta' => '3.35'];
        $paquete = (object) ['modo' => 'volumen', 'umbral' => '3', 'descuento_pct' => '10'];
        $factor = BigDecimal::of(6);

        $this->assertSame('20.10', (string) PrecioPresentacion::paraCantidad($producto, $paquete, $factor, BigDecimal::of('2.999')));
        $this->assertSame('18.09', (string) PrecioPresentacion::paraCantidad($producto, $paquete, $factor, BigDecimal::of('3.000')));
    }
}
