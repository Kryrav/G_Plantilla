<?php

namespace App\Http\Controllers;

use App\Services\ContextoComercial;
use App\Services\ReportesComerciales;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReporteComercialController extends Controller
{
    public function index(Request $request, ContextoComercial $contexto, ReportesComerciales $reportes): View
    {
        $actor = $request->user();
        $sucursal = session('sucursal_id') ? $contexto->autorizar($actor, 'r', ReportesComerciales::MODULO) : null;
        $tipos = $sucursal ? $reportes->secciones($actor, $sucursal) : [];
        $filtros = $request->validate([
            'tipo' => ['nullable', 'in:ventas,movimientos,existencias,caja'],
            'desde' => ['nullable', 'date_format:Y-m-d', 'required_with:hasta'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'required_with:desde', 'after_or_equal:desde'],
        ]);
        $tipo = $filtros['tipo'] ?? array_key_first($tipos);
        abort_if($tipo && $sucursal && ! isset($tipos[$tipo]), 403);
        $hoy = now($sucursal?->zona_horaria);
        $desde = $filtros['desde'] ?? $hoy->copy()->startOfMonth()->toDateString();
        $hasta = $filtros['hasta'] ?? $hoy->toDateString();
        $fechas = [$desde.' 00:00:00', $hasta.' 23:59:59'];
        $datos = match ($sucursal ? $tipo : null) {
            'ventas' => $reportes->ventas($actor, $sucursal, $fechas),
            'caja' => $reportes->caja($actor, $sucursal, $fechas),
            'existencias' => $reportes->existencias($sucursal),
            'movimientos' => $reportes->movimientos($sucursal, $fechas),
            default => null,
        };

        return view('reportes-comerciales.index', compact('sucursal', 'tipos', 'tipo', 'desde', 'hasta', 'datos'));
    }
}
