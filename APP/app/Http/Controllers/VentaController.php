<?php

namespace App\Http\Controllers;

use App\Models\Venta;
use App\Services\AccesoUsuario;
use App\Services\ContextoComercial;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VentaController extends Controller
{
    public function __construct(private ContextoComercial $contexto, private AccesoUsuario $acceso) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $sucursal = $this->contexto->autorizar($actor, 'r', ContextoComercial::VENTAS);
        $filtros = $request->validate(['folio' => ['nullable', 'string', 'max:30']]);
        $ventas = Venta::where('id_sucursal', $sucursal->id)->where('estado', 'pagada')
            ->when($this->acceso->alcance($actor, ContextoComercial::VENTAS) === 'propio', fn ($q) => $q->where('id_usuario', $actor->getKey()))
            ->when($filtros['folio'] ?? null, fn ($q, $folio) => $q->where('numero_ticket', $folio))
            ->latest('fecha_venta')->latest('id_venta')->paginate(20)->withQueryString();

        return view('ventas.index', compact('ventas', 'sucursal'));
    }

    public function comprobante(Request $request, int $venta): View
    {
        $actor = $request->user();
        $sucursal = $this->contexto->autorizar($actor, 'r', ContextoComercial::VENTAS);
        $registro = Venta::where('id_sucursal', $sucursal->id)->where('estado', 'pagada')->with('detalles')->findOrFail($venta);
        $this->contexto->autorizarRegistro($actor, 'r', $sucursal, (int) $registro->id_usuario, ContextoComercial::VENTAS);
        $pagos = $registro->pagos()->join('forma_pago as f', 'f.id_forma_pago', '=', 'pago_venta.id_forma_pago')
            ->orderBy('id_pago_venta')->get(['pago_venta.*', 'f.nombre as forma']);

        return view('ventas.comprobante', ['venta' => $registro, 'sucursal' => $sucursal, 'pagos' => $pagos]);
    }
}
