<?php

namespace App\Actions;

use App\Models\Institucion;
use App\Services\Auditoria;
use App\Services\LogoInstitucional;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActualizarInstitucion
{
    public function ejecutar(Institucion $institution, array $values, int $version, ?UploadedFile $logo, bool $remove): void
    {
        $logos = app(LogoInstitucional::class);
        $newPath = null;
        try {
            if ($logo) {
                $newPath = $logos->guardar($logo);
            }
            DB::transaction(function () use ($institution, $values, $version, $newPath, $remove, $logos) {
                $current = Institucion::lockForUpdate()->findOrFail($institution->getKey());
                if ($current->version !== $version) {
                    throw ValidationException::withMessages(['version' => 'Otra persona actualizó la institución. Recarga el formulario antes de guardar.']);
                }
                $before = $current->toArray();
                $oldPath = $current->logo_path;
                $current->fill($values);
                if ($newPath !== null || $remove) {
                    $current->logo_path = $newPath;
                }
                $current->version++;
                $current->save();
                app(Auditoria::class)->registrar('institucion.actualizar', 'institucion:'.$current->getKey(), [
                    'antes' => $before, 'despues' => $current->toArray(),
                    'logo_accion' => $newPath ? 'cargado' : ($remove ? 'retirado' : 'sin_cambios'),
                ]);
                if ($oldPath && $oldPath !== $current->logo_path) {
                    DB::afterCommit(fn () => $logos->retirar($oldPath));
                }
            });
        } catch (\Throwable $exception) {
            if ($newPath !== null) {
                $logos->retirar($newPath);
            }
            throw $exception;
        }
    }
}
