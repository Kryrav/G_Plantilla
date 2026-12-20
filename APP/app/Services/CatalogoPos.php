<?php

namespace App\Services;

use App\Models\UsuarioInterno;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use stdClass;

class CatalogoPos
{
    public function __construct(private ContextoComercial $contexto, private ConsultaCatalogoInventario $inventario) {}

    public function buscar(UsuarioInterno $actor, string $texto): array
    {
        $sucursal = $this->contexto->autorizar($actor, 'r');
        $texto = '%'.strtr(mb_strtolower($texto), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $stock = $this->inventario->stockCatalogo($sucursal)->reorder();
        $articulos = DB::table('producto as p')->joinSub($stock, 'stock_pos', 'stock_pos.id_producto', '=', 'p.id_producto')
            ->leftJoin('producto_presentacion as pp', fn ($j) => $j->on('pp.id_producto', '=', 'p.id_producto')->where('pp.activo', true))
            ->where('p.activo', true)->whereNull('p.eliminado_en')->where('stock_pos.vendible', '>', 0)
            ->where(fn ($q) => $q->whereRaw("LOWER(p.nombre) LIKE ? ESCAPE '!'", [$texto])
                ->orWhereRaw("LOWER(pp.nombre) LIKE ? ESCAPE '!'", [$texto]))
            ->orderBy('p.nombre')->orderBy('p.id_producto')->orderBy('pp.id')
            ->limit(100)->get(['p.id_producto', 'p.nombre as producto', 'p.unidad_base', 'p.precio_venta',
                'pp.id as id_presentacion', 'pp.nombre as presentacion', 'pp.unidades_por_presentacion',
                'pp.modo', 'pp.precio', 'pp.umbral', 'pp.descuento_pct', 'stock_pos.vendible']);
        $resultado = [];
        foreach ($articulos as $articulo) {
            $base = clone $articulo;
            $base->id_presentacion = $base->presentacion = $base->unidades_por_presentacion = $base->modo = null;
            $resultado[$base->id_producto.':0'] = $this->respuesta($base);
            if ($articulo->id_presentacion && BigDecimal::of((string) $articulo->vendible)->isGreaterThanOrEqualTo((string) $articulo->unidades_por_presentacion)) {
                $resultado[$articulo->id_producto.':'.$articulo->id_presentacion] = $this->respuesta($articulo);
            }
        }

        return array_slice(array_values($resultado), 0, 30);
    }

    public function respuesta(stdClass $articulo): array
    {
        $factor = BigDecimal::of((string) ($articulo->unidades_por_presentacion ?? 1));
        $paso = $articulo->id_presentacion || $articulo->unidad_base === 'unidad' ? '1' : '0.001';

        return [
            'id_producto' => $articulo->id_producto, 'id_presentacion' => $articulo->id_presentacion,
            'producto' => $articulo->producto, 'presentacion' => $articulo->presentacion ?? 'Unidad base',
            'unidad_base' => $articulo->unidad_base, 'unidades_por_presentacion' => (string) $factor,
            'precio_regular' => (string) PrecioPresentacion::regular($articulo, $articulo, $factor),
            'umbral' => $articulo->modo === 'volumen' ? $articulo->umbral : null,
            'descuento_pct' => $articulo->modo === 'volumen' ? $articulo->descuento_pct : null,
            'paso' => $paso, 'vendible' => (string) BigDecimal::of((string) ($articulo->vendible ?? 0))
                ->dividedBy($factor, $paso === '1' ? 0 : 3, RoundingMode::Down),
        ];
    }
}
