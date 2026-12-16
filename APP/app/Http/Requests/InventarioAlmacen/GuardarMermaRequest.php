<?php

namespace App\Http\Requests\InventarioAlmacen;

use Illuminate\Foundation\Http\FormRequest;

class GuardarMermaRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('module', ['inventario', 'w']) ?? false; }

    public function rules(): array
    {
        return [
            'observacion' => ['nullable', 'string', 'max:500'],
            'lineas' => ['required', 'array', 'min:1', 'max:100'],
            'lineas.*.id_lote' => ['required', 'integer', 'min:1', 'distinct'],
            'lineas.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'lineas.*.causa' => ['required', 'in:vencimiento,dano,perdida,contaminacion,otro'],
            'lineas.*.observacion' => ['nullable', 'string', 'max:500'],
        ];
    }
}
