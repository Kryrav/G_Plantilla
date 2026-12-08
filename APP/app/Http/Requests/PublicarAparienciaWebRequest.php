<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicarAparienciaWebRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('module', ['sitio-web'])
            && $this->user()->can('module', ['sitio-web', 'u']);
    }

    public function rules(): array
    {
        return [
            'tema' => ['required', 'string', Rule::in(array_keys(config('sitio_web.temas')))],
            'formato' => ['required', 'string', Rule::in(array_keys(array_filter(
                config('sitio_web.formatos'), fn (array $formato) => $formato['publicable'],
            )))],
            'mostrar_muestra_publica' => ['required', 'boolean'],
            'mostrar_contacto' => ['required', 'boolean'],
            'version' => ['required', 'integer', 'min:0'],
        ] + self::reglasPortada();
    }

    public static function reglasPortada(): array
    {
        return [
            'titulo_portada' => ['nullable', 'string', 'max:120'],
            'descripcion_portada' => ['nullable', 'string', 'max:500'],
            'imagen_portada' => ['nullable', 'string', Rule::in(array_keys(config('sitio_web.temas')))],
            'mostrar_mision_vision' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['formato.in' => 'Este formato está disponible en la vista previa.'];
    }
}
