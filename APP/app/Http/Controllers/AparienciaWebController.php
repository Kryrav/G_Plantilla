<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicarAparienciaWebRequest;
use App\Models\Institucion;
use App\Services\AparienciaWeb;
use App\Services\Auditoria;
use App\Services\LogoInstitucional;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AparienciaWebController extends Controller
{
    public function index(AparienciaWeb $apariencia)
    {
        Gate::authorize('module', ['sitio-web']);
        $institucion = Institucion::where('status', true)->orderBy('id_institucion')->firstOrFail();

        return view('panel.apariencia-web', [
            'publicada' => $apariencia->publicada($institucion),
            'temas' => config('sitio_web.temas'),
            'formatos' => config('sitio_web.formatos'),
        ]);
    }

    public function preview(Request $request, AparienciaWeb $aparienciaWeb, LogoInstitucional $logos)
    {
        Gate::authorize('module', ['sitio-web']);
        $entrada = $request->isMethod('post') ? $request->post() : $request->query();
        $validacion = Validator::make($entrada, [
            'tema' => ['required', 'string', Rule::in(array_keys(config('sitio_web.temas')))],
            'formato' => ['required', 'string', Rule::in(array_keys(config('sitio_web.formatos')))],
            'mostrar_muestra_publica' => ['sometimes', 'boolean'],
            'mostrar_contacto' => ['sometimes', 'boolean'],
            'buscar' => ['nullable', 'string', 'max:100'],
            'categoria' => ['nullable', 'string', Rule::in(array_column(config('sitio_web.referencias'), 'categoria'))],
        ] + ($request->isMethod('post') ? PublicarAparienciaWebRequest::reglasPortada() : []));
        abort_if($validacion->fails(), 404);

        $institucion = Institucion::where('status', true)->orderBy('id_institucion')->firstOrFail();
        $entrada = $validacion->validated();
        $claves = config('sitio_web.predeterminado');
        $apariencia = array_replace(
            array_intersect_key($aparienciaWeb->publicada($institucion), $claves),
            array_intersect_key($entrada, $claves),
        );
        $logoUrl = $logos->existe($institucion->logo_path) ? route('institucion.logo', ['v' => $institucion->version]) : null;
        $buscar = $entrada['buscar'] ?? '';
        $categoria = $entrada['categoria'] ?? '';
        $referencias = collect(config('sitio_web.referencias'))->filter(fn (array $producto) => ($categoria === '' || $producto['categoria'] === $categoria)
            && str_contains(mb_strtolower($producto['nombre']), mb_strtolower($buscar)));

        return response()->view('sitio-web.inicio', [
            'institucion' => $institucion, 'apariencia' => $apariencia,
            'logoUrl' => $logoUrl, 'vistaPrevia' => true,
            'referencias' => $referencias, 'buscar' => $buscar, 'categoria' => $categoria,
        ])->withHeaders([
            'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }

    public function publish(PublicarAparienciaWebRequest $request, AparienciaWeb $apariencia, Auditoria $auditoria)
    {
        $institucion = Institucion::where('status', true)->orderBy('id_institucion')->firstOrFail();
        $apariencia->publicar($institucion, [
            ...$request->safe()->only(['tema', 'formato', 'titulo_portada', 'descripcion_portada', 'imagen_portada']),
            ...($request->has('mostrar_mision_vision') ? ['mostrar_mision_vision' => $request->boolean('mostrar_mision_vision')] : []),
            'mostrar_muestra_publica' => $request->boolean('mostrar_muestra_publica'),
            'mostrar_contacto' => $request->boolean('mostrar_contacto'),
        ], $request->integer('version'), $auditoria);

        return to_route('sitio-web.index')->with('status', 'La apariencia del sitio web se publicó correctamente.')->with('status_type', 'success');
    }
}
