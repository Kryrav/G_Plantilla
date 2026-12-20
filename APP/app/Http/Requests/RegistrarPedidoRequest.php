<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarPedidoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'clave' => ['required', 'string', 'alpha_dash:ascii', 'max:60'],
            'id_cliente' => ['nullable', 'integer', 'min:1', 'prohibits:documento,nombre_cliente'],
            'documento' => ['nullable', 'required_with:nombre_cliente,telefono', 'string', 'max:30'],
            'nombre_cliente' => ['nullable', 'required_with:documento', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'entrega' => ['required', 'date_format:Y-m-d\TH:i'],
            'observaciones' => ['nullable', 'string', 'max:500'],
            'lineas' => ['required', 'array', 'min:1', 'max:100'],
            'lineas.*' => ['required', 'array:id_producto,id_presentacion,cantidad'],
            'lineas.*.id_producto' => ['required', 'integer', 'min:1'],
            'lineas.*.id_presentacion' => ['nullable', 'integer', 'min:1'],
            'lineas.*.cantidad' => ['required', 'numeric', 'decimal:0,3', 'between:0.001,999999999999.999'],
        ];
    }
}
