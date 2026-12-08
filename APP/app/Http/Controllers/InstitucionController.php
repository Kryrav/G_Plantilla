<?php

namespace App\Http\Controllers;

use App\Actions\ActualizarInstitucion;
use App\Http\Requests\ActualizarInstitucionRequest;
use App\Models\Institucion;
use App\Services\LogoInstitucional;
use Illuminate\Support\Facades\Gate;

class InstitucionController extends Controller
{
    public function index()
    {
        Gate::authorize('module', ['institucion']);

        return view('institucion.show', ['record' => Institucion::orderBy('id_institucion')->firstOrFail()]);
    }

    public function edit(Institucion $institucion)
    {
        Gate::authorize('update', $institucion);
        abort_unless($institucion->getKey() === Institucion::orderBy('id_institucion')->value('id_institucion'), 404);

        return view('institucion.edit', ['record' => $institucion]);
    }

    public function update(ActualizarInstitucionRequest $request, Institucion $institucion, ActualizarInstitucion $action)
    {
        $action->ejecutar($institucion, $request->safe()->except(['version', 'logo', 'eliminar_logo']),
            (int) $request->validated('version'), $request->file('logo'), $request->boolean('eliminar_logo'));

        return redirect()->route('institucion.index')->with('status', 'Los datos institucionales se guardaron correctamente.')->with('status_type', 'success');
    }

    public function logo(LogoInstitucional $logos)
    {
        // La identidad visual está disponible a todo usuario autenticado del espacio institucional.
        $institution = Institucion::orderBy('id_institucion')->firstOrFail();

        return $logos->respuesta($institution->logo_path);
    }
}
