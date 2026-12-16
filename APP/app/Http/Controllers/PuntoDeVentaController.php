<?php

namespace App\Http\Controllers;

use App\Http\Requests\CotizarVentaPosRequest;
use App\Http\Requests\RegistrarVentaPosRequest;
use App\Services\ReservasPedido;
use App\Services\TurnosComerciales;
use App\Services\VentaPos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PuntoDeVentaController extends Controller
{
    public function programarTurno(Request $request, TurnosComerciales $turnos): JsonResponse
    {
        $input = $request->validate([
            'id_usuario' => ['required', 'integer', 'min:1'],
            'codigo' => ['required', 'string', 'alpha_dash:ascii', 'max:30'],
            'nombre' => ['required', 'string', 'max:80'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i'],
            'fecha' => ['required', 'date_format:Y-m-d'],
        ]);

        return response()->json($turnos->programar($request->user(), $input));
    }

    public function buscarCodigo(Request $request, VentaPos $ventas): JsonResponse
    {
        $input = $request->validate(['codigo' => ['required', 'string', 'max:50']]);

        return response()->json($ventas->buscarCodigo($request->user(), $input['codigo']))
            ->header('Cache-Control', 'private, no-store');
    }

    public function cotizar(CotizarVentaPosRequest $request, VentaPos $ventas): JsonResponse
    {
        return response()->json($ventas->cotizar($request->user(), $request->validated()))
            ->header('Cache-Control', 'private, no-store');
    }

    public function registrarVenta(RegistrarVentaPosRequest $request, VentaPos $ventas): JsonResponse
    {
        return response()->json($ventas->registrar($request->user(), $request->validated()));
    }

    public function reservarPedido(Request $request, ReservasPedido $reservas, int $pedido): JsonResponse
    {
        $input = $request->validate(['vence_en' => ['required', 'date_format:Y-m-d H:i:s']]);

        return response()->json($reservas->confirmar($request->user(), $pedido, $input['vence_en']));
    }

    public function cancelarPedido(Request $request, ReservasPedido $reservas, int $pedido): JsonResponse
    {
        return response()->json($reservas->cancelar($request->user(), $pedido));
    }
}
