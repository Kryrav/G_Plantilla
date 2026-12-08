<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\Institucion;
use App\Services\Auditoria;
use App\Services\FotoEmpleado;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CredencialEmpleadoController extends Controller
{
    public function show(Empleado $empleado)
    {
        Gate::authorize('imprimir-credencial-empleado');
        abort_unless($empleado->estado_laboral === 'activo', 403);

        return response()->view('empleados.credential', [
            'employee' => $empleado->load('datos', 'sucursalLaboral'),
            'institution' => Institucion::firstOrFail(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function photo(Empleado $empleado, FotoEmpleado $photos)
    {
        Gate::authorize('module', ['empleados']);
        abort_unless($photos->existe($empleado->foto_path), 404);
        $disk = Storage::disk('employee_photos');

        return response()->file($disk->path($empleado->foto_path), [
            'Content-Type' => $disk->mimeType($empleado->foto_path),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ])->setPrivate();
    }

    public function updatePhoto(Request $request, Empleado $empleado, FotoEmpleado $photos)
    {
        Gate::authorize('module', ['empleados', 'u']);
        $data = $request->validate([
            'foto_version' => ['required', 'integer', 'min:0'],
            'foto' => ['bail', 'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp',
                'max:2048', 'dimensions:min_width=64,min_height=64,max_width=2400,max_height=2400'],
        ], [
            'foto.required' => 'Selecciona una foto del empleado.',
            'foto.image' => 'Selecciona una imagen JPG, PNG o WEBP válida.',
            'foto.mimes' => 'Selecciona una imagen JPG, PNG o WEBP válida.',
            'foto.extensions' => 'La extensión de la foto debe ser JPG, JPEG, PNG o WEBP.',
            'foto.max' => 'La foto no puede superar los 2 MB.',
            'foto.dimensions' => 'La foto debe medir entre 64 y 2400 píxeles por lado.',
        ]);
        $this->savePhoto($empleado, (int) $data['foto_version'], $data['foto'], $photos);

        return redirect()->route('empleados.show', $empleado)->with('status', 'Foto del empleado guardada.')->with('status_type', 'success');
    }

    public function deletePhoto(Request $request, Empleado $empleado, FotoEmpleado $photos)
    {
        Gate::authorize('module', ['empleados', 'u']);
        $data = $request->validate(['foto_version' => ['required', 'integer', 'min:0']]);
        $this->savePhoto($empleado, (int) $data['foto_version'], null, $photos);

        return redirect()->route('empleados.show', $empleado)->with('status', 'Foto del empleado retirada.')->with('status_type', 'success');
    }

    private function savePhoto(Empleado $employee, int $version, ?UploadedFile $photo, FotoEmpleado $photos): void
    {
        $newPath = $photo ? $photos->guardar($photo) : null;
        try {
            DB::transaction(function () use ($employee, $version, $newPath, $photos) {
                $current = Empleado::lockForUpdate()->findOrFail($employee->id);
                if ($current->foto_version !== $version) {
                    throw ValidationException::withMessages(['foto' => 'La foto cambió en otra sesión. Revisa la foto actual antes de volver a guardar.']);
                }
                $oldPath = $current->foto_path;
                if ($oldPath === null && $newPath === null) {
                    return;
                }

                $current->update(['foto_path' => $newPath, 'foto_version' => $version + 1]);
                $change = $newPath ? ($oldPath ? 'reemplazada' : 'cargada') : 'retirada';
                app(Auditoria::class)->registrar('empleado.foto.'.$change, 'empleado:'.$current->id, [], $current->id_sucursal_laboral);
                DB::afterCommit(fn () => $photos->retirar($oldPath));
            });
        } catch (\Throwable $exception) {
            $photos->retirar($newPath);
            throw $exception;
        }
    }
}
