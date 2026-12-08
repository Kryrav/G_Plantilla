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
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        // Conserva la orientación de la cámara antes de descartar los metadatos.
        $orientation = (int) (@exif_read_data($file->getPathname())['Orientation'] ?? 1);
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        $angle = match ($orientation) {
            3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0,
        };
        if ($angle !== 0 && ($rotated = imagerotate($image, $angle, 0)) !== false) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
