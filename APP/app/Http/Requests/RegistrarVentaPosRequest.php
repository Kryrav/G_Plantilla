<?php

namespace App\Http\Requests;

class RegistrarVentaPosRequest extends CotizarVentaPosRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'clave' => ['required', 'string', 'alpha_dash:ascii', 'max:80'],
            'id_cliente' => ['nullable', 'integer', 'min:1'],
            'pagos' => ['required', 'list', 'min:1', 'max:10'],
            'pagos.*' => ['required', 'array:id_forma_pago,monto,recibido'],
            'pagos.*.id_forma_pago' => ['required', 'integer', 'min:1'],
            'pagos.*.monto' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,9999999999.99'],
            'pagos.*.recibido' => ['nullable', 'numeric', 'decimal:0,2', 'between:0.01,9999999999.99'],
        ];
    }
}
