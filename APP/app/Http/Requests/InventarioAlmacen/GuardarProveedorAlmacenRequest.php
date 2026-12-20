<?php

namespace App\Http\Requests\InventarioAlmacen;

use App\Models\Proveedor;
use App\Services\AccesoUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarProveedorAlmacenRequest extends FormRequest
{
    public function authorize(AccesoUsuario $acceso): bool
    {
        $permiso = $this->route('id') === null ? 'w' : 'u';
        return $acceso->puedeMantenerGlobal($this->user(), 'proveedores', $permiso);
    }

    public function rules(): array
    {
        $id = $this->route('id');
        if ($id !== null) {
            Proveedor::query()->findOrFail($id);
        }
        return [
            'ruc' => ['required', 'string', 'max:20', Rule::unique('proveedor', 'ruc')->ignore($id, 'id_proveedor')],
            'razon_social' => ['required', 'string', 'max:200'],
            'nombre_contacto' => ['nullable', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'correo' => ['nullable', 'email', 'max:100'],
            'direccion' => ['nullable', 'string', 'max:2000'],
            'activo' => ['nullable', 'boolean'],
        ];
    }
}
