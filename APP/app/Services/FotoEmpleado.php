<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FotoEmpleado extends ImagenPrivada
{
    public function respuesta(?string $filename): BinaryFileResponse
    {
        abort_unless($this->existe($filename), 404);
        $disk = Storage::disk($this->disco());

        return response()->file($disk->path($filename), [
            'Content-Type' => $disk->mimeType($filename),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ])->setPrivate();
    }

    protected function disco(): string
    {
        return 'employee_photos';
    }

    protected function campo(): string
    {
        return 'foto';
    }

    protected function preparar(GdImage $image, string $mime, UploadedFile $file): GdImage
    {
        return $this->orientarCamara($image, $mime, $file);
    }
}
