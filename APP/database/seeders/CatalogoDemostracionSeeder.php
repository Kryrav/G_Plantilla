<?php

namespace Database\Seeders;

use App\Services\Auditoria;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class CatalogoDemostracionSeeder extends Seeder
{
    public const PREFIJO = 'DEMO-NARA-';

    // Fichas ficticias para recorrer el catálogo y probar sus reglas de precios.
    private const GRUPOS = [
        [
            'categoria' => 'Granos y cereales',
            'descripcion' => 'Granos, cereales, harinas y legumbres de despensa.',
            'proveedor' => 'Distribuidora Demo Altiplano',
            'productos' => [
                ['Arroz grano largo', 'Arroz blanco de grano largo para guarniciones y preparaciones diarias.', 'kg', '6.80', '9.50', true, true, 'Saco de 5 kg', '5.000', 'volumen', '6.00'],
                ['Quinua blanca', 'Quinua seleccionada para preparar ensaladas, sopas y guarniciones.', 'kg', '22.80', '31.00', true, true, 'Bolsa de 500 g', '0.500', 'independiente', '16.50'],
                ['Avena en hojuelas', 'Hojuelas de avena para desayunos, repostería o granola.', 'kg', '11.40', '15.80', true, true, 'Bolsa de 500 g', '0.500', 'automatico', null],
                ['Harina de trigo', 'Harina de trigo de uso general para masas y panadería doméstica.', 'kg', '6.40', '9.20', true, true, 'Bolsa de 2 kg', '2.000', 'volumen', '5.00'],
                ['Lenteja seca', 'Lentejas secas para guisos y sopas. Conservar en lugar fresco y seco.', 'kg', '13.60', '18.90', true, true, 'Bolsa de 250 g', '0.250', 'independiente', '5.10'],
            ],
        ],
        [
            'categoria' => 'Aceites y condimentos',
            'descripcion' => 'Aceites, aderezos y condimentos para cocina.',
            'proveedor' => 'Comercializadora Demo Valle',
            'productos' => [
                ['Aceite vegetal', 'Aceite vegetal refinado para cocción y frituras.', 'l', '12.90', '17.50', true, true, 'Botella de 900 ml', '0.900', 'independiente', '16.20'],
                ['Vinagre de manzana', 'Vinagre de manzana de sabor suave para aderezos y marinados.', 'l', '14.20', '19.80', true, true, 'Botella de 500 ml', '0.500', 'automatico', null],
                ['Salsa de soya', 'Salsa de soya para sazonar arroces, salteados y marinados.', 'ml', '0.03', '0.05', true, true, 'Botella de 250 ml', '250.000', 'volumen', '5.00'],
                ['Sal yodada fina', 'Sal yodada de mesa de molienda fina.', 'kg', '2.50', '4.00', true, true, 'Bolsa de 500 g', '0.500', 'automatico', null],
                ['Comino molido', 'Comino molido para el sazonado de carnes, legumbres y guisos.', 'g', '0.10', '0.16', true, true, 'Sobre de 50 g', '50.000', 'independiente', '8.00'],
            ],
        ],
        [
            'categoria' => 'Lácteos y huevos',
            'descripcion' => 'Leche, yogur, queso, mantequilla y huevos.',
            'proveedor' => 'Lácteos Demo Sierra',
            'productos' => [
                ['Leche entera UHT', 'Leche entera de larga duración. Refrigerar después de abrir.', 'l', '6.80', '9.80', true, true, 'Caja de 12 litros', '12.000', 'volumen', '7.00'],
                ['Yogur natural', 'Yogur natural refrigerado sin saborizantes añadidos.', 'l', '13.20', '18.50', true, true, 'Vaso de 200 ml', '0.200', 'independiente', '4.00'],
                ['Queso fresco', 'Queso fresco de textura suave, elaborado con leche pasteurizada.', 'kg', '32.50', '46.00', true, true, 'Porción de 250 g', '0.250', 'automatico', null],
                ['Mantequilla sin sal', 'Mantequilla refrigerada para repostería, cocina o mesa.', 'kg', '46.50', '65.00', true, true, 'Bloque de 200 g', '0.200', 'independiente', '13.90'],
                ['Huevos medianos', 'Huevos frescos de tamaño mediano en envase protector.', 'unidad', '0.85', '1.25', true, true, 'Maple de 30 unidades', '30.000', 'volumen', '8.00'],
            ],
        ],
        [
            'categoria' => 'Bebidas',
            'descripcion' => 'Agua, jugos e infusiones para consumo diario.',
            'proveedor' => 'Bebidas Demo Cordillera',
            'productos' => [
                ['Agua mineral sin gas', 'Agua mineral natural sin gas para consumo directo.', 'l', '1.90', '3.50', true, true, 'Botella de 2 litros', '2.000', 'automatico', null],
                ['Jugo de manzana', 'Bebida de manzana pasteurizada. Refrigerar al abrir.', 'l', '6.80', '10.50', true, true, 'Caja de 6 litros', '6.000', 'volumen', '6.00'],
                ['Bebida de limón con gas', 'Bebida gasificada de limón para servir fría.', 'l', '3.70', '6.20', true, true, 'Botella de 2 litros', '2.000', 'independiente', '11.90'],
                ['Té negro en saquitos', 'Té negro en saquitos individuales para infusión.', 'unidad', '0.42', '0.68', true, true, 'Caja de 25 saquitos', '25.000', 'automatico', null],
                ['Café molido tostado', 'Café tostado de molienda media para filtro o cafetera.', 'kg', '52.00', '73.50', true, true, 'Bolsa de 250 g', '0.250', 'independiente', '19.80'],
            ],
        ],
        [
            'categoria' => 'Limpieza y hogar',
            'descripcion' => 'Productos de limpieza, papel y accesorios para el hogar.',
            'proveedor' => 'Suministros Demo Hogar',
            'productos' => [
                ['Detergente líquido', 'Detergente líquido para lavado doméstico de ropa.', 'l', '13.20', '18.90', true, true, 'Bidón de 3 litros', '3.000', 'volumen', '6.00'],
                ['Lavavajillas líquido', 'Lavavajillas líquido para lavado manual de utensilios.', 'l', '8.70', '13.50', true, true, 'Botella de 750 ml', '0.750', 'independiente', '10.90'],
                ['Papel higiénico doble hoja', 'Rollo de papel higiénico de doble hoja para uso doméstico.', 'unidad', '1.95', '3.20', false, false, 'Paquete de 4 rollos', '4.000', 'volumen', '5.00'],
                ['Esponja de cocina doble cara', 'Esponja para limpieza de utensilios con una cara abrasiva.', 'unidad', '1.45', '2.70', false, false, 'Paquete de 3 esponjas', '3.000', 'automatico', null],
                ['Bolsa para residuos mediana', 'Bolsa resistente para recipientes de residuos domésticos.', 'unidad', '0.32', '0.55', false, false, 'Rollo de 20 bolsas', '20.000', 'independiente', '10.50'],
            ],
        ],
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('El catálogo de demostración requiere un entorno local o de prueba.');
        }

        DB::transaction(function (): void {
            $bases = ['unidad' => 'Una unidad', 'kg' => 'Un kilogramo', 'g' => 'Un gramo', 'l' => 'Un litro', 'ml' => 'Un mililitro'];
            $disponibles = DB::table('unidad_medida')->where('activo', true)->pluck('codigo')->all();
            if (array_diff(array_keys($bases), $disponibles)) {
                throw new LogicException('Activa las unidades base del catálogo antes de cargar la demostración.');
            }

            $nuevos = 0;
            foreach (self::GRUPOS as $index => $grupo) {
                $numero = sprintf('%02d', $index + 1);
                $categoria = $this->obtener('categoria', 'id_categoria', ['nombre' => $grupo['categoria']], [
                    'descripcion' => $grupo['descripcion'],
                ]);
                $proveedor = $this->obtener('proveedor', 'id_proveedor', ['ruc' => 'NARA-DEMO-'.$numero], [
                    'razon_social' => $grupo['proveedor'], 'nombre_contacto' => 'Atención comercial de muestra',
                    'telefono' => '0000000'.$numero, 'correo' => 'proveedor-'.$numero.'@example.test',
                    'direccion' => 'Depósito de demostración '.$numero.', La Paz',
                ]);

                foreach ($grupo['productos'] as $posicion => $item) {
                    [$nombre, $descripcion, $unidad, $costo, $precio, $lote, $vence, $empaque, $factor, $modo, $ajuste] = $item;
                    $codigo = self::PREFIJO.$numero.sprintf('%02d', $posicion + 1);
                    $existia = DB::table('producto')->where('codigo_barras', $codigo)->exists();
                    $producto = $this->obtener('producto', 'id_producto', ['codigo_barras' => $codigo], [
                        'nombre' => $nombre, 'descripcion' => $descripcion, 'id_categoria' => $categoria,
                        'id_proveedor_preferente' => $proveedor, 'unidad_base' => $unidad, 'precio_compra' => $costo,
                        'precio_venta' => $precio, 'requiere_lote' => $lote, 'requiere_vencimiento' => $vence,
                        'publicado_web' => false,
                    ]);
                    if (! $existia) {
                        $nuevos++;
                    }

                    $this->obtener('producto_presentacion', 'id', ['id_producto' => $producto, 'nombre' => $bases[$unidad]], [
                        'unidades_por_presentacion' => '1.000', 'modo' => 'automatico',
                    ]);
                    $this->obtener('producto_presentacion', 'id', ['id_producto' => $producto, 'nombre' => $empaque], [
                        'unidades_por_presentacion' => $factor, 'modo' => $modo,
                        'precio' => $modo === 'independiente' ? $ajuste : null,
                        'umbral' => $modo === 'volumen' ? '3.000' : null,
                        'descuento_pct' => $modo === 'volumen' ? $ajuste : '0.00',
                    ]);
                }
            }

            if ($nuevos > 0) {
                app(Auditoria::class)->registrar('catalogo.demostracion.cargar', 'catalogo:demostracion', ['productos_nuevos' => $nuevos]);
            }
        });
    }

    /** Reutiliza las claves del catálogo y conserva las ediciones posteriores. */
    private function obtener(string $tabla, string $pk, array $clave, array $valores): int
    {
        $existente = DB::table($tabla)->where($clave)->value($pk);
        if ($existente !== null) {
            return (int) $existente;
        }

        return (int) DB::table($tabla)->insertGetId($clave + $valores + [
            'activo' => true, 'created_at' => now(), 'updated_at' => now(),
        ], $pk);
    }
}
