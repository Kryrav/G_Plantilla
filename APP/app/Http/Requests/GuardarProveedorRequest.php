<?php

namespace App\Http\Requests;

use App\Models\Proveedor;
use App\Services\AccesoUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarProveedorRequest extends FormRequest
{
    public function authorize(AccesoUsuario $acceso): bool
    {
        return $acceso->puedeMantenerGlobal($this->user(), 'proveedores', $this->route('id') === null ? 'w' : 'u');
    }

    public function rules(): array
    {
        $id = $this->route('id');
        if ($id !== null) {
            Proveedor::findOrFail($id);
        }

        return [
            'ruc' => ['required', 'string', 'max:20', Rule::unique(Proveedor::class, 'ruc')->ignore($id, 'id_proveedor')],
            'razon_social' => ['required', 'string', 'max:200'], 'nombre_contacto' => ['nullable', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:20'], 'correo' => ['nullable', 'email', 'max:100'],
            'direccion' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
