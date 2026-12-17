<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Изображения мероприятий: средствами GD формируются превью 400×225 и
 * полноразмерная версия 1200×675 (16:9, обрезка по центру) в WebP.
 * Исходный файл не сохраняется, имена генерируются сервером.
 */
class EventImageService
{
    public const SIZES = [
        'thumb' => [400, 225],
        'full' => [1200, 675],
    ];

    private const DIR = 'events';

    public function store(UploadedFile $file): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw new RuntimeException('Не удалось прочитать изображение.');
        }

        $base = Str::lower((string) Str::ulid());
        try {
            foreach (self::SIZES as $size => [$width, $height]) {
                $this->disk()->put($this->path($base, $size), $this->render($source, $width, $height));
            }
        } finally {
            imagedestroy($source);
        }

        return $base;
    }

    public function delete(?string $base): void
    {
        if ($base === null || $base === '') {
            return;
        }
        foreach (array_keys(self::SIZES) as $size) {
            $this->disk()->delete($this->path($base, $size));
        }
    }

    public function path(string $base, string $size): string
    {
        return self::DIR.'/'.$base.'-'.$size.'.webp';
    }

    /** Обрезка по центру до 16:9 и масштабирование */
    private function render(\GdImage $source, int $width, int $height): string
    {
        $srcW = imagesx($source);
        $srcH = imagesy($source);
        $ratio = $width / $height;

        if ($srcW / $srcH > $ratio) {
            $cropH = $srcH;
            $cropW = (int) round($srcH * $ratio);
        } else {
            $cropW = $srcW;
            $cropH = (int) round($srcW / $ratio);
        }
        $srcX = (int) floor(($srcW - $cropW) / 2);
        $srcY = (int) floor(($srcH - $cropH) / 2);

        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, $srcX, $srcY, $width, $height, $cropW, $cropH);

        ob_start();
        imagewebp($target, null, 82);
        $data = (string) ob_get_clean();
        imagedestroy($target);

        return $data;
    }

    private function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk('public');
    }
}
