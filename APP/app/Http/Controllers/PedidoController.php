<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrarPedidoRequest;
use App\Models\Cliente;
use App\Models\PedidoEstado;
use App\Models\Producto;
use App\Models\ProductoPresentacion;
use App\Services\AccesoUsuario;
use App\Services\CajaComercial;
use App\Services\ContextoComercial;
use App\Services\PedidosComerciales;
use App\Services\ReservasPedido;
use App\Services\VentaPos;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PedidoController extends Controller
{
    public function __construct(private PedidosComerciales $pedidos, private ContextoComercial $contexto) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $filtros = $request->validate(['estado' => ['nullable', 'string', 'max:30']]);
        $sucursal = session('sucursal_id') ? $this->contexto->autorizar($actor, 'r', PedidosComerciales::MODULO) : null;
        $listado = $sucursal ? $this->pedidos->consulta($actor, $sucursal)->with(['estado', 'programacion'])
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->whereHas('estado', fn ($e) => $e->where('codigo', $estado)))
            ->latest('fecha_pedido')->latest('id_pedido')->paginate(20)->withQueryString() : null;

        return view('pedidos.index', [
            'sucursal' => $sucursal, 'pedidos' => $listado, 'estados' => PedidoEstado::orderBy('orden')->get(),
        ]);
    }

    public function crear(Request $request): View
    {
        $sucursal = $this->contexto->autorizar($request->user(), 'w', PedidosComerciales::MODULO);
        $productos = Producto::query()->where('activo', true)->whereNull('eliminado_en')
            ->whereIn('id_producto', fn ($q) => $q->select('id_producto')->from('stock_actual')->where('id_sucursal', $sucursal->id))
            ->orderBy('nombre')->get(['id_producto', 'nombre', 'unidad_base']);

        return view('pedidos.crear', [
            'sucursal' => $sucursal, 'productos' => $productos,
            'presentaciones' => ProductoPresentacion::where('activo', true)->whereIn('id_producto', $productos->modelKeys())->orderBy('nombre')->get(),
            'clientes' => Cliente::where('id_institucion', $sucursal->id_institucion)->where('activo', true)->orderBy('nombre')->get(),
            'fechaMinima' => now($sucursal->zona_horaria)->addMinute()->format('Y-m-d\TH:i'),
        ]);
    }

    public function guardar(RegistrarPedidoRequest $request): JsonResponse|RedirectResponse
    {
        return $this->operar($request, fn () => [
            'id_pedido' => $this->pedidos->crear($request->user(), $request->validated())->getKey(),
        ], 'Pedido registrado.');
    }

    public function ver(Request $request, int $pedido, CajaComercial $cajas, VentaPos $ventas, AccesoUsuario $acceso): View
    {
        $actor = $request->user();
        $sucursal = $this->contexto->autorizar($actor, 'r', PedidosComerciales::MODULO);
        $registro = $this->pedidos->consulta($actor, $sucursal)->with(['detalles', 'estado', 'programacion'])->findOrFail($pedido);
        $puedeCobrar = $acceso->permite($actor, ContextoComercial::POS, 'w', $sucursal->id, $actor->getKey());
        $caja = $puedeCobrar ? $cajas->sesionActual($actor, $sucursal) : null;

        return view('pedidos.ver', [
            'pedido' => $registro, 'sucursal' => $sucursal, 'caja' => $caja?->estado === 'abierta' ? $caja : null,
            'formas' => $puedeCobrar ? $ventas->formasDePago($sucursal) : collect(),
            'puedePreparar' => $acceso->permite($actor, 'pedidos', 'u', $sucursal->id, (int) $registro->id_usuario),
            'puedeReservar' => $acceso->permite($actor, 'pedidos', 'w', $sucursal->id, (int) $registro->id_usuario),
        ]);
    }

    public function reservar(Request $request, ReservasPedido $reservas, int $pedido): JsonResponse|RedirectResponse
    {
        $legado = $request->routeIs('pedidos.reservar');
        $input = $request->validate(['vence_en' => ['required', 'date_format:'.($legado ? 'Y-m-d H:i:s' : 'Y-m-d\TH:i')]]);
        $vence = $legado ? $input['vence_en'] : str_replace('T', ' ', $input['vence_en']).':00';

        return $this->operar($request, fn () => $reservas->confirmar($request->user(), $pedido, $vence, PedidosComerciales::MODULO), 'Reserva confirmada.');
    }

    public function cancelar(Request $request, ReservasPedido $reservas, int $pedido): JsonResponse|RedirectResponse
    {

        return $this->operar($request, fn () => $reservas->cancelar($request->user(), $pedido, PedidosComerciales::MODULO), 'Pedido cancelado.');
    }

    public function listo(Request $request, int $pedido): JsonResponse|RedirectResponse
    {
        return $this->operar($request, function () use ($request, $pedido): array {
            $this->pedidos->listo($request->user(), $pedido);

            return ['id_pedido' => $pedido];
        }, 'Pedido listo para recoger.');
    }

    public function entregar(Request $request, int $pedido): JsonResponse|RedirectResponse
    {
        $input = $request->validate([
            'id_sesion' => ['required', 'integer', 'min:1'],
            'id_forma_pago' => ['required', 'integer', 'min:1'],
            'recibido' => ['nullable', 'numeric', 'decimal:0,2', 'between:0.01,9999999999.99'],
        ]);

        return $this->operar($request, fn () => [
            'id_pedido' => $pedido, 'id_venta' => $this->pedidos->entregar($request->user(), $pedido, $input),
        ], 'Pedido entregado y cobrado.');
    }

    private function operar(Request $request, Closure $operacion, string $mensaje): JsonResponse|RedirectResponse
    {
        $json = $request->routeIs('pedidos.reservar', 'pedidos.cancelar') || $request->expectsJson();
        try {
            $resultado = $operacion();
        } catch (HttpExceptionInterface $error) {
            if ($json || ! in_array($error->getStatusCode(), [409, 422], true)) {
                throw $error;
            }
            throw ValidationException::withMessages(['pedido' => $error->getMessage()]);
        }

        return $json ? response()->json($resultado)
            : redirect()->route('pedidos.ver', $resultado['id_pedido'])->with('status', $mensaje);
    }
}
