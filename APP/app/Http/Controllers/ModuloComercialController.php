<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\CajaComercial;
use App\Services\Parametros;
use App\Services\VentaPos;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ModuloComercialController extends Controller
{
    private const GRUPOS = [
        ['titulo' => 'Caja y POS', 'descripcion' => 'Operación de mostrador', 'items' => [
            ['codigo' => 'caja', 'tab' => 'caja', 'titulo' => 'Caja', 'tipo' => 'tab'],
            ['codigo' => 'punto-venta', 'tab' => 'pos', 'titulo' => 'Punto de venta (POS)', 'tipo' => 'tab'],
        ]],
        ['titulo' => 'Ventas y pedidos', 'descripcion' => 'Flujo comercial', 'items' => [
            ['codigo' => 'ventas', 'tab' => 'ventas', 'titulo' => 'Ventas y pagos', 'tipo' => 'tab'],
            ['codigo' => 'pedidos', 'tab' => 'pedidos', 'titulo' => 'Pedidos y reservas', 'tipo' => 'tab'],
        ]],
        ['titulo' => 'Clientes y devoluciones', 'descripcion' => 'Relación y postventa', 'items' => [
            ['codigo' => 'clientes', 'tab' => 'clientes', 'titulo' => 'Clientes', 'tipo' => 'tab'],
            ['codigo' => 'devoluciones', 'tab' => 'devoluciones', 'titulo' => 'Devoluciones', 'tipo' => 'tab'],
        ]],
    ];

    private const MODULOS = [
        'caja' => ['tab' => 'caja', 'titulo' => 'Caja'],
        'punto-venta' => ['tab' => 'pos', 'titulo' => 'Punto de venta (POS)'],
        'ventas' => ['tab' => 'ventas', 'titulo' => 'Ventas y pagos'],
        'pedidos' => ['tab' => 'pedidos', 'titulo' => 'Pedidos y reservas'],
        'clientes' => ['tab' => 'clientes', 'titulo' => 'Clientes'],
        'devoluciones' => ['tab' => 'devoluciones', 'titulo' => 'Devoluciones'],
    ];

    public function show(Request $request, Parametros $parameters, AccesoUsuario $access, CajaComercial $cajas, VentaPos $ventas, string $modulo): View
    {
        abort_unless(isset(self::MODULOS[$modulo]), 404);
        Gate::authorize('module', [$modulo]);

        $actor = $request->user();
        $theme = $parameters->valor('interfaz.tema_comercial');
        $allowedThemes = config('plantilla.parameters')['interfaz.tema_comercial']['values'];
        $idSucursal = (int) $request->session()->get('sucursal_id');
        $sucursal = $idSucursal && $access->pertenece($actor, $idSucursal) ? Sucursal::find($idSucursal) : null;
        $puedeCobrar = $sucursal && $access->permite($actor, 'punto-venta', 'w', $sucursal->id, $actor->getKey());
        $sesion = $puedeCobrar ? $cajas->sesionActual($actor, $sucursal) : null;
        $cajaAbierta = $sesion?->estado === 'abierta' ? $sesion : null;
        $grupos = $this->grupoDelModulo($modulo, $actor, $access);

        return view('panel.operacion-comercial', [
            'sucursalPos' => $sucursal, 'cajaPos' => $cajaAbierta, 'puedeCobrarPos' => $puedeCobrar,
            'formasDePagoPos' => $cajaAbierta ? $ventas->formasDePago($sucursal) : collect(),
            'commercialTheme' => in_array($theme, $allowedThemes, true) ? $theme : 'original',
            'commercialPreview' => false,
            'moduloCodigo' => $modulo,
            'moduloTitulo' => self::MODULOS[$modulo]['titulo'],
            'operacionGrupos' => $grupos,
            'operacionTabActiva' => self::MODULOS[$modulo]['tab'],
        ]);
    }

    public function preview(Request $request, AccesoUsuario $access, string $module): Response
    {
        $definition = config('plantilla.modules')[$module] ?? [];
        abort_unless($definition['consulta'] ?? false, 404);
        Gate::authorize('module', ['parametros']);
        abort_unless($access->alcance($request->user(), 'parametros', 'u') === 'global', 403);
        $theme = $request->query('tema');
        abort_unless(in_array($theme, config('plantilla.parameters')['interfaz.tema_comercial']['values'], true), 422);

        if (isset(self::MODULOS[$module])) {
            Gate::authorize('module', [$module]);

            return response()->view('panel.operacion-comercial', [
                'commercialTheme' => $theme,
                'commercialPreview' => true,
                'sucursalPos' => null,
                'cajaPos' => null,
                'puedeCobrarPos' => false,
                'formasDePagoPos' => collect(),
                'moduloCodigo' => $module,
                'moduloTitulo' => self::MODULOS[$module]['titulo'],
                'operacionGrupos' => $this->grupoDelModulo($module, $request->user(), $access),
                'operacionTabActiva' => self::MODULOS[$module]['tab'],
            ])->header('Cache-Control', 'private, no-store')
                ->header('X-Frame-Options', 'SAMEORIGIN');
        }

        Gate::authorize('module', [$module]);

        return response()->view('panel.'.$module, [
            'commercialTheme' => $theme,
            'commercialPreview' => true,
        ])->header('Cache-Control', 'private, no-store')
            ->header('X-Frame-Options', 'SAMEORIGIN');
    }

    private function grupoDelModulo(string $modulo, $actor, AccesoUsuario $access): array
    {
        foreach (self::GRUPOS as $grupo) {
            $items = array_values(array_filter(
                $grupo['items'],
                fn ($item) => $item['codigo'] === $modulo && $access->permite($actor, $item['codigo']),
            ));
            if ($items !== []) {
                $grupo['items'] = $items;

                return [$grupo];
            }
        }

        return [];
    }
}
