<?php

namespace App\Http\Requests\InventarioAlmacen;

use Illuminate\Foundation\Http\FormRequest;

class AnularDocumentoRequest extends FormRequest
{
    public function authorize(): bool { return true; } // se valida por Gate en controlador según módulo

    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'min:3', 'max:250']];
    }
}
