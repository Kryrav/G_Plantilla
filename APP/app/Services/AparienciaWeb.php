<?php

namespace App\Services;

use App\Models\Institucion;
use App\Models\Parametro;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AparienciaWeb
{
    public const CLAVE = 'sitio_web.apariencia';

    public function publicada(Institucion $institucion): array
    {
        $registro = $this->parametro($institucion);
        $apariencia = config('sitio_web.predeterminado');
        if ($registro?->status && is_array($registro->valor)) {
            $apariencia = array_replace($apariencia, array_intersect_key($registro->valor, $apariencia));
        }

        $temas = config('sitio_web.temas');
        $formatos = config('sitio_web.formatos');
        if (! is_string($apariencia['tema']) || ! isset($temas[$apariencia['tema']])) {
            $apariencia['tema'] = config('sitio_web.predeterminado.tema');
        }
        if (! is_string($apariencia['formato']) || ! ($formatos[$apariencia['formato']]['publicable'] ?? false)) {
            $apariencia['formato'] = config('sitio_web.predeterminado.formato');
        }
        if (! is_string($apariencia['imagen_portada']) || ! isset($temas[$apariencia['imagen_portada']])) {
            $apariencia['imagen_portada'] = null;
        }
        $apariencia['mostrar_mision_vision'] = $apariencia['mostrar_mision_vision'] === true;
        $apariencia['mostrar_muestra_publica'] = $apariencia['mostrar_muestra_publica'] === true;
        $apariencia['mostrar_contacto'] = $apariencia['mostrar_contacto'] === true;

        return $apariencia + ['version' => (int) ($registro?->version ?? 0), 'publicada' => $registro?->status === true];
    }

    public function publicar(Institucion $institucion, array $apariencia, int $version, Auditoria $auditoria): void
    {
        DB::transaction(function () use ($institucion, $apariencia, $version, $auditoria) {
            // Bloquea también la primera publicación, cuando aún no existe la fila de configuración.
            $institucion = Institucion::where('status', true)->lockForUpdate()->findOrFail($institucion->getKey());
            $registro = $this->parametro($institucion);
            if ((int) ($registro?->version ?? 0) !== $version) {
                throw ValidationException::withMessages(['version' => 'La apariencia publicada cambió. Recarga el editor antes de publicar.']);
            }

            $antes = $registro?->valor;
            $apariencia = array_replace(is_array($antes) ? $antes : [], $apariencia);
            $registro ??= new Parametro([
                'id_institucion' => $institucion->getKey(), 'id_sucursal' => null, 'clave' => self::CLAVE,
                'grupo' => 'sitio_web', 'tipo_dato' => 'json',
            ]);
            $registro->fill(['valor' => $apariencia, 'version' => $version + 1, 'status' => true])->save();

            $auditoria->registrar('sitio_web.publicar_apariencia', 'institucion:'.$institucion->getKey(), [
                'antes' => $antes, 'despues' => $apariencia, 'version' => $registro->version,
            ]);
        }, 3);
    }

    private function parametro(Institucion $institucion): ?Parametro
    {
        return Parametro::where('id_institucion', $institucion->getKey())
            ->whereNull('id_sucursal')->where('clave', self::CLAVE)->first();
    }
}
