<?php

namespace App\Http\Requests\InventarioAlmacen;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarPrecioCostoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('module', ['inventario', 'u']) ?? false;
    }

    public function rules(): array
    {
        $importe = ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'];

        return [
            'precio_compra' => $importe,
            'precio_venta' => $importe,
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $compra = $this->input('precio_compra');
            $venta = $this->input('precio_venta');
            if (is_numeric($compra) && is_numeric($venta) && (float) $venta < (float) $compra) {
                $v->errors()->add('precio_venta', 'El precio de venta debe ser igual o mayor al costo referencial.');
            }
        });
    }
}
