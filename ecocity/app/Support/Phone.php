<?php

namespace App\Support;

/**
 * Нормализация телефонов Казахстана/России к виду +7XXXXXXXXXX.
 * Принимает: +7 (701) 123-45-67, 87011234567, 7 701 123 45 67, +77011234567.
 */
class Phone
{
    /** Приводит телефон к виду +7XXXXXXXXXX или возвращает null. */
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $raw = trim($raw);
        if ($raw === '' || preg_match('/[^\d\s()+\-]/u', $raw)) {
            return null;
        }

        // «+» допускается только в начале
        if (substr_count($raw, '+') > 1 || (str_contains($raw, '+') && ! str_starts_with($raw, '+'))) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);

        if (strlen($digits) === 11 && ($digits[0] === '7' || $digits[0] === '8')) {
            if ($digits[0] === '8' && str_starts_with($raw, '+')) {
                return null;
            }

            return '+7'.substr($digits, 1);
        }

        if (strlen($digits) === 10 && ! str_starts_with($raw, '+')) {
            return '+7'.$digits;
        }

        return null;
    }

    /** Цифры для поиска по подстроке (без кода страны, если номер полный). */
    public static function searchDigits(string $raw): ?string
    {
        $normalized = self::normalize($raw);
        if ($normalized !== null) {
            return $normalized;
        }

        $digits = preg_replace('/\D+/', '', $raw);

        return strlen($digits) >= 3 ? $digits : null;
    }

    /** +77011234567 → +7 (701) 123-45-67 */
    public static function format(?string $normalized): string
    {
        if ($normalized === null || ! preg_match('/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/', $normalized, $m)) {
            return (string) $normalized;
        }

        return sprintf('+7 (%s) %s-%s-%s', $m[1], $m[2], $m[3], $m[4]);
    }
}
