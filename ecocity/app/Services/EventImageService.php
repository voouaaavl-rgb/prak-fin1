<?php

namespace App\Services;

use Illuminate\Http\UploadedFile; // UploadedFile — загруженный файл
use Illuminate\Support\Facades\Storage; // Storage — работа с файлами на дисках (storage/app/public)
use Illuminate\Support\Str; // Str — помощник для строк (случайные строки, slug, обрезка текста)
use RuntimeException; // RuntimeException — стандартное исключение PHP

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

    /** Сохраняет загруженное изображение в двух размерах WebP и возвращает базовое имя файла. */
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

    /** Удаляет оба файла изображения. */
    public function delete(?string $base): void
    {
        if ($base === null || $base === '') {
            return;
        }
        foreach (array_keys(self::SIZES) as $size) {
            $this->disk()->delete($this->path($base, $size));
        }
    }

    /** Путь к файлу нужного размера на диске public. */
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

    /** Диск хранения изображений (storage/app/public). */
    private function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk('public');
    }
}
