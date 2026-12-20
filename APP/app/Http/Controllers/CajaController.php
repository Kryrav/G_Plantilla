<?php

namespace App\Http\Controllers;

use App\Models\CajaSesion;
use App\Models\Terminal;
use App\Services\AccesoUsuario;
use App\Services\CajaComercial;
use App\Services\ContextoComercial;
use App\Services\Parametros;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class CajaController extends Controller
{
    public function __construct(private CajaComercial $cajas) {}

    public function index(Request $request, ContextoComercial $contexto, AccesoUsuario $acceso, Parametros $parametros): View
    {
        Gate::authorize('module', [CajaComercial::MODULO]);
        $actor = $request->user();
        $sucursal = $request->session()->get('sucursal_id') ? $contexto->autorizar($actor, 'r', CajaComercial::MODULO) : null;
        $sesion = $sucursal ? $this->cajas->sesionActual($actor, $sucursal) : null;
        $abierta = $sesion?->estado === 'abierta';
        $puedeAbrir = $sucursal && ! $abierta && $acceso->permite($actor, CajaComercial::MODULO, 'w', $sucursal->id, $actor->getKey());
        $puedeCerrar = $sucursal && $abierta && $acceso->permite($actor, CajaComercial::MODULO, 'u', $sucursal->id, $actor->getKey());

        return view('caja.index', [
            'sucursal' => $sucursal, 'sesion' => $sesion, 'abierta' => $abierta, 'puedeAbrir' => $puedeAbrir, 'puedeCerrar' => $puedeCerrar,
            'puedeMover' => $sucursal && $abierta && $acceso->permite($actor, CajaComercial::MODULO, 'w', $sucursal->id, $actor->getKey()),
            'esperadoActual' => $abierta ? (string) $this->cajas->efectivoEsperado($sesion) : null,
            'historial' => $sucursal ? CajaSesion::where('id_sucursal', $sucursal->id)->where('estado', 'cerrada')
                ->when($acceso->alcance($actor, CajaComercial::MODULO) === 'propio', fn ($q) => $q->where('id_usuario', $actor->getKey()))
                ->latest('fecha_cierre')->paginate(12, pageName: 'historial')->withQueryString() : null,
            'turnos' => $puedeAbrir ? $this->cajas->turnosVigentes($actor, $sucursal) : collect(),
            'terminales' => $puedeAbrir ? Terminal::where('id_sucursal', $sucursal->id)->where('activo', true)->orderBy('nombre')->get() : collect(),
            'movimientos' => $sesion?->movimientos()->latest('fecha')->latest('id_movimiento_caja')->paginate(20),
            'moduloNavegacion' => CajaComercial::MODULO,
            'commercialTheme' => $parametros->valor('interfaz.tema_comercial') === 'naraservices' ? 'naraservices' : 'original',
        ]);
    }

    public function abrir(Request $request): JsonResponse|RedirectResponse
    {
        $input = $request->validate([
            'id_turno_asignacion' => ['required', 'integer', 'min:1'],
            'id_terminal' => ['required', 'integer', 'min:1'],
            'monto_inicial' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
        ]);

        return $this->operar($request, fn () => ['id_sesion' => $this->cajas->abrir(
            $request->user(), (int) $input['id_turno_asignacion'], (int) $input['id_terminal'], (string) $input['monto_inicial'],
        )], 'Caja abierta.');
    }

    public function cerrar(Request $request, int $sesion): JsonResponse|RedirectResponse
    {
        $input = $request->validate([
            'monto_final_declarado' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        return $this->operar($request, function () use ($request, $sesion, $input): array {
            $resultado = $this->cajas->cerrar($request->user(), $sesion, (string) $input['monto_final_declarado'], $input['motivo'] ?? null);

            return [
                'id_sesion' => $resultado->id_sesion, 'estado' => $resultado->estado,
                'efectivo_esperado' => $resultado->efectivo_esperado, 'diferencia' => $resultado->diferencia,
            ];
        }, 'Caja cerrada.');
    }

    public function movimiento(Request $request, int $sesion): JsonResponse|RedirectResponse
    {
        $input = $request->validate([
            'clave' => ['required', 'string', 'alpha_dash:ascii', 'max:60'],
            'tipo' => ['required', 'in:ingreso,retiro'],
            'monto' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,9999999999.99'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        return $this->operar($request, fn () => $this->cajas->registrarMovimiento($request->user(), $sesion, $input), 'Movimiento registrado.');
    }

    private function operar(Request $request, Closure $operacion, string $mensaje): JsonResponse|RedirectResponse
    {
        $json = $request->routeIs('pos.cajas.*', 'pos.legado.cajas.*') || $request->expectsJson();
        try {
            $resultado = $operacion();
        } catch (HttpExceptionInterface $error) {
            if ($json || ! in_array($error->getStatusCode(), [409, 422], true)) {
                throw $error;
            }
            throw ValidationException::withMessages(['caja' => $error->getMessage()]);
        }

        return $json ? response()->json($resultado)
            : redirect()->route('caja.index')->with('status', $mensaje)->with('status_type', 'success');
    }
}
