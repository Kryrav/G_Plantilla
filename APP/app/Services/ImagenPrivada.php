<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

abstract class ImagenPrivada
{
    abstract protected function disco(): string;

    abstract protected function campo(): string;

    protected function preparar(GdImage $image, string $mime, UploadedFile $file): GdImage
    {
        return $image;
    }

    protected function orientarCamara(GdImage $image, string $mime, UploadedFile $file): GdImage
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

    public function guardar(UploadedFile $file): string
    {
        $image = @imagecreatefromstring($file->getContent());
        if ($image === false) {
            throw ValidationException::withMessages([$this->campo() => 'No se pudo leer la imagen seleccionada.']);
        }
        // Volver a codificar elimina metadatos y conserva únicamente la imagen raster.
        $mime = $file->getMimeType() ?? '';
        $image = $this->preparar($image, $mime, $file);
        $extension = match ($mime) {
            'image/jpeg' => 'jpg', 'image/webp' => 'webp', default => 'png',
        };
        imagealphablending($image, false);
        imagesavealpha($image, true);
        ob_start();
        try {
            $encoded = match ($extension) {
                'jpg' => imagejpeg($image, null, 88),
                'webp' => imagewebp($image, null, 88),
                default => imagepng($image, null, 6),
            };
            $contents = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($image);
        }
        if (! $encoded || ! is_string($contents) || $contents === '') {
            throw ValidationException::withMessages([$this->campo() => 'No se pudo procesar la imagen seleccionada.']);
        }
        $filename = Str::uuid().'.'.$extension;
        try {
            Storage::disk($this->disco())->put($filename, $contents);
        } catch (\Throwable $exception) {
            $this->retirar($filename);
            throw $exception;
        }

        return $filename;
    }

    public function existe(?string $filename): bool
    {
        return $this->nombreValido($filename) && Storage::disk($this->disco())->exists($filename);
    }

    public function retirar(?string $filename): void
    {
        if (! $this->nombreValido($filename)) {
            return;
        }
        try {
            Storage::disk($this->disco())->delete($filename);
        } catch (\Throwable $exception) {
            // La base ya se confirmó: la limpieza fallida no debe presentarse como un guardado fallido.
            Log::warning('No se pudo limpiar una imagen privada.', ['disco' => $this->disco(), 'archivo' => $filename, 'error' => $exception->getMessage()]);
        }
    }

    private function nombreValido(?string $filename): bool
    {
        return is_string($filename) && preg_match('/^[a-f0-9-]{36}\.(png|jpg|webp)$/D', $filename) === 1;
    }
}
