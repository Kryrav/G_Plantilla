<?php

namespace App\Http\Requests\InventarioAlmacen;

use Illuminate\Foundation\Http\FormRequest;

class GuardarRecepcionRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('module', ['abastecimiento', 'w']) ?? false; }

    public function rules(): array
    {
        $vinculada = $this->filled('id_compra');
        return [
            'clave' => ['nullable', 'string', 'max:100'],
            'id_compra' => ['nullable', 'integer', 'min:1'],
            'id_proveedor' => [$vinculada ? 'nullable' : 'required', 'integer', 'min:1'],
            'fecha_entrada' => ['required', 'date_format:Y-m-d'],
            'numero_documento' => ['nullable', 'string', 'max:50'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'lineas' => ['required', 'array', 'min:1', 'max:100'],
            'lineas.*.id_detalle_compra' => [$vinculada ? 'required' : 'nullable', 'integer', 'min:1'],
            'lineas.*.id_producto_presentacion' => [$vinculada ? 'nullable' : 'required', 'integer', 'min:1'],
                        'lineas.*.cantidad_paquetes' => ['required', 'integer', 'min:1'],
            'lineas.*.costo_por_paquete' => [$vinculada ? 'nullable' : 'required', 'numeric', 'gte:0'],
            'lineas.*.lote' => ['nullable', 'string', 'max:80'],
            'lineas.*.fecha_vencimiento' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}