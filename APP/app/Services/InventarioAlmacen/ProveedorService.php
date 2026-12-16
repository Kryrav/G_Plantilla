<?php

namespace App\Services\InventarioAlmacen;

use App\Models\Proveedor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProveedorService
{
    public function listar(array $filtros)
    {
        $q = DB::table('proveedor')->whereNull('eliminado_en');
        if (! empty($filtros['q'])) {
            $t = '%'.$filtros['q'].'%';
            $q->where(fn ($w) => $w->where('razon_social', 'like', $t)->orWhere('ruc', 'like', $t)->orWhere('nombre_contacto', 'like', $t));
        }
        if (($filtros['estado'] ?? null) === 'activo') $q->where('activo', 1);
        if (($filtros['estado'] ?? null) === 'inactivo') $q->where('activo', 0);
        return $q->orderBy('razon_social')->paginate(20)->withQueryString();
    }

    public function obtener(int $id): object
    {
        $r = DB::table('proveedor')->where('id_proveedor', $id)->whereNull('eliminado_en')->first();
        if (! $r) abort(404);
        return $r;
    }

    public function guardar(array $datos, ?int $id = null): int
    {
        $payload = [
            'ruc' => $datos['ruc'],
            'razon_social' => $datos['razon_social'],
            'nombre_contacto' => $datos['nombre_contacto'] ?? null,
            'telefono' => $datos['telefono'] ?? null,
            'correo' => $datos['correo'] ?? null,
            'direccion' => $datos['direccion'] ?? null,
            'activo' => isset($datos['activo']) ? (int) $datos['activo'] : 1,
            'updated_at' => now(),
        ];
        if ($id) {
            $this->obtener($id);
            DB::table('proveedor')->where('id_proveedor', $id)->update($payload);
            return $id;
        }
        $payload['created_at'] = now();
        return (int) DB::table('proveedor')->insertGetId($payload);
    }
}
