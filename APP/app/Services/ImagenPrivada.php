<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImagenPrivada
{
    public function __construct(
        private string $disk = 'local',
        private string $campo = 'imagen',
    ) {}

    public static function deCatalogo(): self
    {
        return new self(disk: 'local', campo: 'imagen');
    }

    public static function deEmpresa(): self
    {
        return new self(disk: 'logos_empresas', campo: 'logo');
    }

    public function disco(): string
    {
        return $this->disk;
    }

    public function campo(): string
    {
        return $this->campo;
    }

    public function respuesta(?string $filename)
    {
        if (! $this->nombreValido($filename) || ! Storage::disk($this->disco())->exists($filename)) {
            abort(404);
        }

        return Storage::disk($this->disco())->response($filename);
    }

    protected function preparar(GdImage $image, string $mime, UploadedFile $file): GdImage
    {
        $image = $this->orientarCamara($image, $mime, $file);
        $width = imagesx($image);
        $height = imagesy($image);
        $max = 1600;
        if ($width > $max || $height > $max) {
            $scale = $max / max($width, $height);
            $targetWidth = max(1, (int) round($width * $scale));
            $targetHeight = max(1, (int) round($height * $scale));
            $resized = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }

        return $image;
    }

    protected function orientarCamara(GdImage $image, string $mime, UploadedFile $file): GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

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
        if (! function_exists('imagecreatefromstring')) {
            return $this->guardarSinGd($file);
        }

        $image = @imagecreatefromstring($file->getContent());
        if ($image === false) {
            throw ValidationException::withMessages([$this->campo() => 'No se pudo leer la imagen seleccionada.']);
        }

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

    protected function guardarSinGd(UploadedFile $file): string
    {
        $contents = $file->getContent();
        if ($contents === '' || @getimagesizefromstring($contents) === false) {
            throw ValidationException::withMessages([$this->campo() => 'No se pudo leer la imagen seleccionada.']);
        }

        $extension = match ($file->getMimeType() ?? '') {
            'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/png' => 'png', default => null,
        };
        if ($extension === null) {
            throw ValidationException::withMessages([$this->campo() => 'La imagen debe ser JPG, PNG o WEBP.']);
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
            Log::warning('No se pudo limpiar una imagen privada.', ['disco' => $this->disco(), 'archivo' => $filename, 'error' => $exception->getMessage()]);
        }
    }

    private function nombreValido(?string $filename): bool
    {
        return is_string($filename) && preg_match('/^[a-f0-9-]{36}\.(png|jpg|webp)$/D', $filename) === 1;
    }
}
