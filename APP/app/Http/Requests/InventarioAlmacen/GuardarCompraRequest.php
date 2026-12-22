<?php

namespace App\Http\Requests\InventarioAlmacen;

use Illuminate\Foundation\Http\FormRequest;

class GuardarCompraRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('module', ['abastecimiento', 'w']) ?? false; }

    public function rules(): array
    {
        return [
            'clave' => ['nullable', 'string', 'max:100'],
            'id_proveedor' => ['required', 'integer', 'min:1'],
            'fecha_compra' => ['required', 'date_format:Y-m-d'],
            'numero_documento' => ['nullable', 'string', 'max:50'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'lineas' => ['required', 'array', 'min:1', 'max:100'],
            'lineas.*.id_producto_presentacion' => ['required', 'integer', 'min:1', 'distinct'],
                        'lineas.*.cantidad_paquetes' => ['required', 'integer', 'min:1'],
            'lineas.*.costo_por_paquete' => ['required', 'numeric', 'gte:0'],
        ];
    }
}