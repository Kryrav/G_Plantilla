<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CotizarVentaPosRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id_sesion' => ['required', 'integer', 'min:1'],
            'lineas' => ['required', 'list', 'min:1', 'max:100'],
            'lineas.*' => ['required', 'array:id_producto,id_presentacion,cantidad'],
            'lineas.*.id_producto' => ['required', 'integer', 'min:1'],
            'lineas.*.id_presentacion' => ['nullable', 'integer', 'min:1'],
            'lineas.*.cantidad' => ['required', 'numeric', 'decimal:0,3', 'between:0.001,999999999999.999'],
        ];
    }
}
