<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LogoInstitucional extends ImagenPrivada
{
    public function respuesta(?string $filename): BinaryFileResponse
    {
        abort_unless($this->existe($filename), 404);
        $disk = Storage::disk($this->disco());

        return response()->file($disk->path($filename), [
            'Content-Type' => $disk->mimeType($filename),
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }

    protected function disco(): string
    {
        return 'institution_logos';
    }

    protected function campo(): string
    {
        return 'logo';
    }
}
