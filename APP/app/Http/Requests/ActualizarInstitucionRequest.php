<?php

namespace App\Http\Requests;

use App\Models\Institucion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ActualizarInstitucionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $institution = $this->route('institucion');

        return $institution instanceof Institucion
            && $institution->getKey() === Institucion::orderBy('id_institucion')->value('id_institucion')
            && Gate::allows('update', $institution);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('codigo'))) {
            $this->merge(['codigo' => mb_strtoupper(trim($this->input('codigo')))]);
        }
    }

    public function rules(): array
    {
        $rules = array_map(fn ($field) => explode('|', $field[1]), config('recursos.institucion.fields'));
        $rules['codigo'][] = 'regex:/^[A-Z0-9][A-Z0-9_-]*$/';
        $rules['codigo'][] = Rule::unique('institucion', 'codigo')->ignore($this->route('institucion')->getKey(), 'id_institucion');
        $rules['version'] = ['required', 'integer', 'min:1'];
        $rules['logo'] = ['nullable', Rule::prohibitedIf($this->boolean('eliminar_logo')), 'file', 'image',
            'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048',
            'dimensions:min_width=32,min_height=32,max_width=2000,max_height=2000'];
        $rules['eliminar_logo'] = ['sometimes', 'boolean'];

        return $rules;
    }

    public function attributes(): array
    {
        return array_map(fn ($field) => mb_strtolower($field[0]), config('recursos.institucion.fields'))
            + ['version' => 'versión del formulario'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'max.string' => 'El campo :attribute admite como máximo :max caracteres.',
            'email' => 'Ingresa un correo electrónico válido.',
            'url' => 'El campo :attribute debe ser una dirección http:// o https:// válida.',
            'codigo.regex' => 'El código admite letras, números, guiones y guiones bajos.',
            'codigo.unique' => 'El código ya está utilizado.',
            'logo.prohibited' => 'Elige cargar un logo o retirar el actual, no ambas opciones.',
            'logo.image' => 'El logo debe ser una imagen PNG, JPG o WEBP válida.',
            'logo.mimes' => 'El logo debe ser una imagen PNG, JPG o WEBP válida.',
            'logo.extensions' => 'La extensión del logo debe ser png, jpg, jpeg o webp.',
            'logo.max' => 'El logo no puede superar los 2 MB.',
            'logo.dimensions' => 'El logo debe medir entre 32 y 2000 píxeles por lado.',
        ];
    }
}
