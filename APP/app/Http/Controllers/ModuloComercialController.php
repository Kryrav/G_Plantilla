<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use App\Services\AccesoUsuario;
use App\Services\CajaComercial;
use App\Services\ContextoComercial;
use App\Services\Parametros;
use App\Services\VentaPos;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ModuloComercialController extends Controller
{
    private const SECCIONES = [
        'caja' => ['caja', 'Caja y movimientos', 'Caja y POS'],
        ContextoComercial::POS => ['pos', 'Punto de venta (POS)', 'Caja y POS'],
        ContextoComercial::VENTAS => ['ventas', 'Ventas y pagos', 'Ventas y pedidos'],
        'pedidos' => ['pedidos', 'Pedidos y reservas', 'Ventas y pedidos'],
        'clientes' => ['clientes', 'Clientes', 'Clientes y devoluciones'],
        'devoluciones' => ['devoluciones', 'Devoluciones', 'Clientes y devoluciones'],
    ];

    private const EJEMPLOS = ['clientes', 'devoluciones'];

    public function show(Request $request, Parametros $parameters, AccesoUsuario $access, CajaComercial $cajas, VentaPos $ventas, string $modulo): View
    {
        abort_unless($modulo === 'operacion-comercial' || isset(self::SECCIONES[$modulo]), 404);
        Gate::authorize('module', [$modulo]);
        $tema = $parameters->valor('interfaz.tema_comercial');
        $temas = config('plantilla.parameters')['interfaz.tema_comercial']['values'];
        $demo = in_array($modulo, self::EJEMPLOS, true);
        $panel = $this->panel($request->user(), $access, $modulo, $demo);
        $sucursalId = (int) $request->session()->get('sucursal_id');
        $sucursal = ! $demo && $sucursalId && $access->pertenece($request->user(), $sucursalId) ? Sucursal::find($sucursalId) : null;
        $puedeCobrar = $sucursal && in_array('pos', $panel['operacionTabs'], true)
            && $access->permite($request->user(), ContextoComercial::POS, 'w', $sucursal->id, $request->user()->getKey());
        $sesion = $puedeCobrar ? $cajas->sesionActual($request->user(), $sucursal) : null;
        $abierta = $sesion?->estado === 'abierta' ? $sesion : null;

        return view('panel.operacion-comercial', $panel + [
            'sucursalPos' => $sucursal, 'cajaPos' => $abierta, 'puedeCobrarPos' => $puedeCobrar,
            'formasDePagoPos' => $abierta ? $ventas->formasDePago($sucursal) : collect(),
            'commercialTheme' => in_array($tema, $temas, true) ? $tema : 'original',
            'commercialPreview' => $demo,
        ]);
    }

    public function preview(Request $request, AccesoUsuario $access, string $module): Response
    {
        $definition = config('plantilla.modules')[$module] ?? [];
        abort_unless($definition['consulta'] ?? false, 404);
        Gate::authorize('module', ['parametros']);
        abort_unless($access->alcance($request->user(), 'parametros', 'u') === 'global', 403);
        Gate::authorize('module', [$module]);
        $theme = $request->query('tema');
        abort_unless(in_array($theme, config('plantilla.parameters')['interfaz.tema_comercial']['values'], true), 422);

        $data = ['commercialTheme' => $theme, 'commercialPreview' => true];
        $comercial = $module === 'operacion-comercial' || isset(self::SECCIONES[$module]);
        if ($comercial) {
            $data += $this->panel($request->user(), $access, $module, true);
        }

        return response()->view($comercial ? 'panel.operacion-comercial' : 'panel.'.$module, $data)
            ->header('Cache-Control', 'private, no-store')->header('X-Frame-Options', 'SAMEORIGIN');
    }

    private function panel(UsuarioInterno $usuario, AccesoUsuario $acceso, string $modulo, bool $demo): array
    {
        $grupos = [];
        $tabs = [];
        foreach (self::SECCIONES as $codigo => [$tab, $titulo, $grupo]) {
            if (($modulo !== 'operacion-comercial' && $codigo !== $modulo)
                || (! $demo && in_array($codigo, self::EJEMPLOS, true))
                || ! $acceso->permite($usuario, $codigo)) {
                continue;
            }
            $grupos[$grupo][] = ['tab' => $tab, 'titulo' => $titulo];
            $tabs[] = $tab;
        }

        return [
            'moduloNavegacion' => $modulo, 'moduloTitulo' => self::SECCIONES[$modulo][1] ?? 'Operación comercial',
            'operacionGrupos' => $grupos, 'operacionTabs' => $tabs, 'operacionTabActiva' => $tabs[0] ?? null,
        ];
    }
}
