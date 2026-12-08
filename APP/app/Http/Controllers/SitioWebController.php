<?php

namespace App\Http\Controllers;

use App\Models\Institucion;
use App\Services\AparienciaWeb;
use App\Services\LogoInstitucional;
use Illuminate\Database\SQLiteDatabaseDoesNotExistException;
use Illuminate\Support\Facades\Log;
use PDOException;
use Symfony\Component\HttpFoundation\Response;

class SitioWebController extends Controller
{
    public function index(AparienciaWeb $aparienciaWeb, LogoInstitucional $logos): Response
    {
        return $this->responder(function () use ($aparienciaWeb, $logos) {
            $institucion = Institucion::where('status', true)->orderBy('id_institucion')->first();
            $apariencia = $institucion ? $aparienciaWeb->publicada($institucion) : config('sitio_web.predeterminado');
            $logoUrl = ($apariencia['publicada'] ?? false) && $logos->existe($institucion?->logo_path)
                ? route('sitio-web.logo', ['v' => $institucion->version]) : null;

            return response()->view('sitio-web.inicio', compact('institucion', 'apariencia', 'logoUrl'));
        });
    }

    public function logo(AparienciaWeb $aparienciaWeb, LogoInstitucional $logos): Response
    {
        return $this->responder(function () use ($aparienciaWeb, $logos) {
            $institucion = Institucion::where('status', true)->orderBy('id_institucion')->firstOrFail();
            abort_unless($aparienciaWeb->publicada($institucion)['publicada'], 404);

            return $logos->respuesta($institucion->logo_path);
        });
    }

    private function responder(callable $render): Response
    {
        try {
            return $render();
        } catch (SQLiteDatabaseDoesNotExistException) {
            $estado = 'sqlite_sin_archivo';
        } catch (PDOException $error) {
            $estado = (string) ($error->errorInfo[0] ?? $error->getCode());
            $codigo = (int) ($error->errorInfo[1] ?? $error->getCode());
            $indisponible = $error->getPrevious() instanceof SQLiteDatabaseDoesNotExistException
                || str_starts_with($estado, '08')
                || in_array($estado, ['42S02', '42P01', '57P01', '57P03'], true)
                || in_array($codigo, [14, 1040, 1045, 1049, 1146, 2002, 2003, 2006, 2013], true)
                || ($codigo === 1 && str_contains($error->errorInfo[2] ?? '', 'no such table:'));
            if (! $indisponible) {
                throw $error;
            }
        }

        Log::channel('daily')->warning('El sitio web presentó la portada de respaldo por indisponibilidad de datos.', ['estado' => $estado]);

        return response()->view('sitio-web.respaldo', [], 503, ['Cache-Control' => 'no-store']);
    }
}
