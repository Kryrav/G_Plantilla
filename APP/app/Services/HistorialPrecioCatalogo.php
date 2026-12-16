<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use stdClass;

class HistorialPrecioCatalogo
{
    public const CAMPOS = [
        'productos' => ['unidad_base', 'precio_compra', 'precio_venta'],
        'presentaciones' => ['modo', 'unidades_por_presentacion', 'precio', 'umbral', 'descuento_pct'],
    ];

    public function registrar(string $entidad, ?Model $anterior, Model $registro): void
    {
        $campos = self::CAMPOS[$entidad];
        $previo = $anterior ? $this->valores($anterior, $campos) : null;
        $nuevo = $this->valores($registro, $campos);
        $cambios = array_keys(array_diff_assoc($nuevo, $previo ?? []));

        if ($previo !== null && $cambios === []) {
            return;
        }

        DB::table('historial_precio_catalogo')->insert([
            'id_producto' => $registro->id_producto,
            'id_presentacion' => $entidad === 'presentaciones' ? $registro->id : null,
            'id_usuario' => auth()->id(),
            'datos_anteriores' => $previo === null ? null : json_encode($previo, JSON_THROW_ON_ERROR),
            'datos_nuevos' => json_encode($nuevo, JSON_THROW_ON_ERROR),
            'solo_costo' => $previo !== null && $cambios === ['precio_compra'],
            'origen' => $previo === null ? 'alta' : 'edicion',
            'registrado_en' => now()->format('Y-m-d H:i:s.u'),
        ]);
    }

    private function valores(Model $registro, array $campos): array
    {
        return array_map(fn ($valor) => $valor === null ? null : (string) $valor, Arr::only($registro->getAttributes(), $campos));
    }

    public function listado(int $producto, ?string $presentacion, bool $verPresentaciones, bool $verCosto): LengthAwarePaginator
    {
        $consulta = DB::table('historial_precio_catalogo as h')
            ->leftJoin('producto_presentacion as p', 'p.id', '=', 'h.id_presentacion')
            ->leftJoin('usuario_interno as u', 'u.id_persona', '=', 'h.id_usuario')
            ->where('h.id_producto', $producto)
            ->select('h.origen', 'h.registrado_en', 'h.datos_anteriores', 'h.datos_nuevos', 'p.nombre as presentacion', 'u.usuario');

        if (! $verPresentaciones || $presentacion === 'base') {
            $consulta->whereNull('h.id_presentacion');
        } elseif (filled($presentacion)) {
            $consulta->where('h.id_presentacion', $presentacion);
        }

        return $consulta->when(! $verCosto, fn ($historial) => $historial->where('h.solo_costo', false))
            ->orderByDesc('h.registrado_en')->orderByDesc('h.id_historial')
            ->paginate(15, ['*'], 'historial_pagina')->withQueryString()
            ->through(function (stdClass $fila) use ($verCosto): stdClass {
                $previo = $fila->datos_anteriores === null ? [] : json_decode($fila->datos_anteriores, true, flags: JSON_THROW_ON_ERROR);
                $nuevo = json_decode($fila->datos_nuevos, true, flags: JSON_THROW_ON_ERROR);
                $diferencias = array_diff_assoc($nuevo, $previo);
                $fila->valores = collect($verCosto ? $diferencias : Arr::except($diferencias, ['precio_compra']))
                    ->map(fn ($valor, $campo) => ['anterior' => $previo[$campo] ?? null, 'nuevo' => $valor]);
                unset($fila->datos_anteriores, $fila->datos_nuevos);

                return $fila;
            });
    }
}
