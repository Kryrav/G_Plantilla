<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FotoProducto extends ImagenPrivada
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
        return 'product_photos';
    }

    protected function campo(): string
    {
        return 'foto';
    }

    protected function preparar(GdImage $image, string $mime, UploadedFile $file): GdImage
    {
        $image = $this->orientarCamara($image, $mime, $file);
        $width = imagesx($image);
        $height = imagesy($image);
        $side = max($width, $height);
        if ($side <= 1200) {
            return $image;
        }

        $scaled = imagescale($image, max(1, (int) round($width * 1200 / $side)), max(1, (int) round($height * 1200 / $side)));
        if ($scaled === false) {
            return $image;
        }

        imagedestroy($image);

        return $scaled;
    }
}
