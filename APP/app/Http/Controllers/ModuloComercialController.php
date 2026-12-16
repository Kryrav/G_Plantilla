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
    public function show(Request $request, Parametros $parameters, AccesoUsuario $access, CajaComercial $cajas, VentaPos $ventas): View
    {
        $module = $request->route('module');
        Gate::authorize('module', [$module]);
        $theme = $parameters->valor('interfaz.tema_comercial');
        $allowedThemes = config('plantilla.parameters')['interfaz.tema_comercial']['values'];
        $actor = $request->user();
        $idSucursal = (int) $request->session()->get('sucursal_id');
        $sucursal = $idSucursal && $access->pertenece($actor, $idSucursal) ? Sucursal::find($idSucursal) : null;
        $puedeCobrar = $sucursal && $access->permite($actor, $module, 'w', $sucursal->id, $actor->getKey());
        $sesion = $puedeCobrar ? $cajas->sesionActual($actor, $sucursal) : null;
        $cajaAbierta = $sesion?->estado === 'abierta' ? $sesion : null;

        return view('panel.'.$module, [
            'sucursalPos' => $sucursal, 'cajaPos' => $cajaAbierta, 'puedeCobrarPos' => $puedeCobrar,
            'formasDePagoPos' => $cajaAbierta ? $ventas->formasDePago($sucursal) : collect(),
            'commercialTheme' => in_array($theme, $allowedThemes, true) ? $theme : 'original',
            'commercialPreview' => false,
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

        return response()->view('panel.'.$module, [
            'commercialTheme' => $theme,
            'commercialPreview' => true,
        ])->header('Cache-Control', 'private, no-store')
            ->header('X-Frame-Options', 'SAMEORIGIN');
    }
}
