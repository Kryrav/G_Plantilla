<?php

namespace App\Http\Controllers;

use App\Services\CajaComercial;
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

    public function abrirCaja(Request $request, CajaComercial $cajas): JsonResponse
    {
        $input = $request->validate([
            'id_turno_asignacion' => ['required', 'integer', 'min:1'],
            'id_terminal' => ['required', 'integer', 'min:1'],
            'monto_inicial' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
        ]);

        return response()->json(['id_sesion' => $cajas->abrir(
            $request->user(), (int) $input['id_turno_asignacion'], (int) $input['id_terminal'], (string) $input['monto_inicial'],
        )]);
    }

    public function buscarCodigo(Request $request, VentaPos $ventas): JsonResponse
    {
        $input = $request->validate(['codigo' => ['required', 'string', 'max:50']]);

        return response()->json($ventas->buscarCodigo($request->user(), $input['codigo']))
            ->header('Cache-Control', 'private, no-store');
    }

    public function registrarVenta(Request $request, VentaPos $ventas): JsonResponse
    {
        $input = $request->validate([
            'clave' => ['required', 'string', 'alpha_dash:ascii', 'max:80'],
            'id_sesion' => ['required', 'integer', 'min:1'],
            'id_cliente' => ['nullable', 'integer', 'min:1'],
            'lineas' => ['required', 'list', 'min:1', 'max:100'],
            'lineas.*' => ['required', 'array:id_producto,id_presentacion,cantidad'],
            'lineas.*.id_producto' => ['required', 'integer', 'min:1'],
            'lineas.*.id_presentacion' => ['nullable', 'integer', 'min:1'],
            'lineas.*.cantidad' => ['required', 'numeric', 'decimal:0,3', 'between:0.001,999999999999.999'],
            'pagos' => ['required', 'list', 'min:1', 'max:10'],
            'pagos.*' => ['required', 'array:id_forma_pago,monto,recibido'],
            'pagos.*.id_forma_pago' => ['required', 'integer', 'min:1'],
            'pagos.*.monto' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,9999999999.99'],
            'pagos.*.recibido' => ['nullable', 'numeric', 'decimal:0,2', 'between:0.01,9999999999.99'],
        ]);

        return response()->json($ventas->registrar($request->user(), $input));
    }

    public function cerrarCaja(Request $request, CajaComercial $cajas, int $sesion): JsonResponse
    {
        $input = $request->validate([
            'monto_final_declarado' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);
        $result = $cajas->cerrar($request->user(), $sesion, (string) $input['monto_final_declarado'], $input['motivo'] ?? null);

        return response()->json([
            'id_sesion' => $result->id_sesion, 'estado' => $result->estado, 'efectivo_esperado' => $result->efectivo_esperado,
            'diferencia' => $result->diferencia,
        ]);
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
