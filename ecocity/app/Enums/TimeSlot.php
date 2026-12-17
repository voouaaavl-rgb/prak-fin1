<?php

namespace App\Enums;

/** Удобное время участия из анкеты волонтёра (утро, день, вечер, выходные). */
enum TimeSlot: string
{
    case WeekdayMorning = 'weekday_morning';
    case WeekdayEvening = 'weekday_evening';
    case Weekend = 'weekend';

    /** Русское название промежутка времени. */
    public function label(): string
    {
        return match ($this) {
            self::WeekdayMorning => 'Будние дни утром',
            self::WeekdayEvening => 'Будние дни вечером',
            self::Weekend => 'Выходные дни',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
