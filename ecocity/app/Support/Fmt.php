<?php

namespace App\Support;

use Carbon\CarbonImmutable; // CarbonImmutable — неизменяемая дата/время
use DateTimeInterface; // DateTimeInterface — любая дата/время PHP
use Illuminate\Support\Carbon; // Carbon — дата и время
use Illuminate\Support\Str; // Str — помощник для строк (случайные строки, slug, обрезка текста)

/**
 * Форматирование для шаблонов: даты в Asia/Almaty, телефоны, обрезка текста.
 */
class Fmt
{
    /** Часовой пояс отображения (Asia/Almaty). */
    public static function tz(): string
    {
        return config('ecocity.display_timezone');
    }

    /** UTC → «ДД.ММ.ГГГГ ЧЧ:ММ» в часовом поясе отображения */
    public static function dt(?DateTimeInterface $value): string
    {
        if ($value === null) {
            return '—';
        }

        return Carbon::instance($value)->copy()->setTimezone(self::tz())->format('d.m.Y H:i');
    }

    /** Дата в формате ДД.ММ.ГГГГ в часовом поясе отображения. */
    public static function date(?DateTimeInterface $value): string
    {
        if ($value === null) {
            return '—';
        }

        return Carbon::instance($value)->copy()->setTimezone(self::tz())->format('d.m.Y');
    }

    /** Время ЧЧ:ММ в часовом поясе отображения. */
    public static function time(?DateTimeInterface $value): string
    {
        return $value === null ? '' : Carbon::instance($value)->copy()->setTimezone(self::tz())->format('H:i');
    }

    /** Значение для input type="datetime-local" */
    public static function input(?DateTimeInterface $value): string
    {
        return $value === null ? '' : Carbon::instance($value)->copy()->setTimezone(self::tz())->format('Y-m-d\TH:i');
    }

    /** Строка из формы (Asia/Almaty) → UTC */
    public static function parseLocal(?string $value): ?CarbonImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return CarbonImmutable::parse($value, self::tz())->utc();
    }

    /** Телефон в виде +7 (XXX) XXX-XX-XX. */
    public static function phone(?string $phone): string
    {
        return Phone::format($phone);
    }

    /** Текст без тегов, не длиннее $limit, обрезка по границе слова с «…» */
    public static function excerpt(?string $text, int $limit = 160): string
    {
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));
        if (mb_strlen($plain) <= $limit) {
            return $plain;
        }

        $cut = mb_substr($plain, 0, $limit - 1);
        $space = mb_strrpos($cut, ' ');
        if ($space !== false && $space > $limit / 2) {
            $cut = mb_substr($cut, 0, $space);
        }

        // rtrim() работает с байтами и портил последнюю кириллическую букву,
        // поэтому знаки в конце удаляются многобайтовым регулярным выражением
        return preg_replace('/[\s,.;:\-—]+$/u', '', $cut).'…';
    }

    /** Продолжительность «4 ч 30 мин» */
    public static function duration(DateTimeInterface $from, DateTimeInterface $to): string
    {
        $minutes = intdiv(abs($to->getTimestamp() - $from->getTimestamp()), 60);
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return trim(($h ? $h.' ч ' : '').($m ? $m.' мин' : ''));
    }

    /** Склонение: plural(5, 'место', 'места', 'мест') */
    public static function plural(int $n, string $one, string $few, string $many): string
    {
        $n10 = $n % 10;
        $n100 = $n % 100;
        if ($n10 === 1 && $n100 !== 11) {
            return $one;
        }
        if ($n10 >= 2 && $n10 <= 4 && ($n100 < 10 || $n100 >= 20)) {
            return $few;
        }

        return $many;
    }

    /** Инициалы для аватара (первые буквы имени и фамилии). */
    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name));

        return Str::upper(mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }
}
