<?php

namespace App\Http\Controllers\InventarioAlmacen;

use App\Http\Controllers\Controller;
use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\InventarioAlmacen\LoteService;
use App\Services\InventarioAlmacen\MermaService;
use App\Services\InventarioAlmacen\MovimientoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventarioConsultaController extends Controller
{
    public function __construct(
        private MovimientoService $movimientos,
        private LoteService $lotes,
        private MermaService $mermas,
        private AccesoUsuario $acceso,
    ) {}

    public function stock(Request $request): View
    {
        Gate::authorize('module', ['inventario']);
        $sucursal = $this->sucursal($request);
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'producto' => ['nullable', 'integer', 'min:1'],
            'categoria' => ['nullable', 'integer', 'min:1'],
            'stock' => ['nullable', 'in:bajo,con,sin,no_asignado'],
        ]);
        return view('inventario-almacen.stock.index', [
            'sucursal' => $sucursal,
            'filtros' => $filtros,
            'productos' => $this->movimientos->productos(),
            'categorias' => $this->movimientos->categorias(),
            'registros' => $sucursal ? $this->movimientos->resumenStock($sucursal, $filtros) : collect(),
            'resumen' => $sucursal ? $this->movimientos->resumenStockIndicadores($sucursal) : ['productos' => 0, 'sin_stock' => 0, 'bajo' => 0, 'no_asignado' => 0],
            'mermasPorCategoria' => $sucursal
                ? $this->mermas->resumenPorCategoria($sucursal, ['categoria' => $filtros['categoria'] ?? null])
                : collect(),
            'puedeRegistrarMerma' => $sucursal && $this->acceso->permite($request->user(), 'inventario', 'w', $sucursal->id),
            'seccion' => 'stock',
        ]);
    }

    public function kardexProducto(Request $request, int $id): View
    {
        Gate::authorize('module', ['inventario']);
        $sucursal = $this->sucursal($request);
        abort_unless($sucursal, 403, 'Selecciona una sucursal autorizada.');
        $filtros = $request->validate([
            'tipo' => ['nullable', 'in:entrada,salida,ajuste_entrada,ajuste_salida'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $producto = $this->movimientos->productoKardex($sucursal, $id);
        return view('inventario-almacen.stock.kardex_producto', [
            'sucursal' => $sucursal,
            'producto' => $producto,
            'filtros' => $filtros,
            'registros' => $this->movimientos->kardexProducto($sucursal, $id, $filtros),
            'resumen' => $this->movimientos->resumenProducto($sucursal, $id),
            'seccion' => 'kardex',
        ]);
    }

    public function alertas(Request $request): View
    {
        Gate::authorize('module', ['inventario']);
        $sucursal = $this->sucursal($request);
        $filtros = $request->validate(['dias' => ['nullable', 'integer', 'min:1', 'max:365']]);
        $dias = (int) ($filtros['dias'] ?? 30);
        $reposicion = $sucursal ? $this->movimientos->productosBajoStock($sucursal) : collect();
        $venc = $sucursal ? $this->lotes->alertasVencimiento($sucursal, $dias) : ['vencidos' => collect(), 'por_vencer' => collect(), 'hoy' => null, 'limite' => null, 'dias' => $dias];
        return view('inventario-almacen.stock.alertas', [
            'sucursal' => $sucursal,
            'seccion' => 'alertas',
            'dias' => $dias,
            'reposicion' => $reposicion,
            'vencidos' => $venc['vencidos'],
            'porVencer' => $venc['por_vencer'],
            'hoy' => $venc['hoy'],
            'limite' => $venc['limite'],
        ]);
    }

    private function sucursal(Request $request): ?Sucursal
    {
        $id = (int) $request->session()->get('sucursal_id');
        if (! $id || ! $this->acceso->pertenece($request->user(), $id)) return null;
        return Sucursal::query()->whereKey($id)->where('activo', true)->first();
    }
}
